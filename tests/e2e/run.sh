#!/usr/bin/env bash
# Browser suite on the lab's three sites, from the built zips. Start the lab first: tests/e2e/lab/setup.sh
# One run at a time: the modes change the sites' settings.
#
# Usage: tests/e2e/run.sh [wordpress|joomla|joomla54|all] [default|header|limited|builder|all|embeds]
#   default, header, limited: the public page with those settings (front.e2e.js)
#   builder: the element, the settings panel and the header fields in the customizer (builder.e2e.js)
#   embeds: real YouTube and Vimeo background players; needs the internet, so not part of "all" (embeds.e2e.js)
#
# VERSION=0.1.0 tests the zips of that version already in dist/ instead of building 0.0.0-dev.
# BROWSER=firefox or webkit (Safari's engine) runs Playwright's container image instead of Chrome.
set -euo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")"
here="$PWD"
root="$(cd ../.. && pwd)"
sites="${1:-all}"
modes="${2:-all}"
[[ "$sites" == all ]] && sites="wordpress joomla joomla54"
[[ "$modes" == all ]] && modes="default header limited builder"
slug=yoolab-motion-control-for-yootheme-pro
version="${VERSION:-0.0.0-dev}"
browser="${BROWSER:-chrome}"
# Playwright's image and the playwright-core of the same release.
playwright_image="${PLAYWRIGHT_IMAGE:-mcr.microsoft.com/playwright@sha256:6e51ecafc37cbc4a35e851b5610767561f89e7f0de7d2e91032b74a24f854199}"
playwright_core="${PLAYWRIGHT_CORE:-/usr/lib/node_modules/playwright-core}"
cli="${PLAYWRIGHT_CLI:-$HOME/.claude/node_modules/.bin/playwright-cli}"
session="motioncontrol-$$"

compose() { docker compose -f "$here/lab/docker-compose.yml" "$@"; }
work="$(mktemp -d)"
mkdir "$work/.playwright" # own playwright-cli workspace: other projects' browsers are not touched
# shellcheck disable=SC2329 # called by the trap
cleanup() { (cd "$work" && "$cli" -s="$session" close >/dev/null 2>&1) || true; rm -rf "$work"; }
trap cleanup EXIT

[[ -n "${VERSION:-}" ]] || "$root/bin/build.sh" all "$version" >/dev/null

install_plugin() { # <site>
    if [[ "$1" == wordpress ]]; then
        compose exec -T wordpress mkdir -p wp-content/uploads/motion
        compose cp "$here/media/." wordpress:/var/www/html/wp-content/uploads/motion/ 2>/dev/null
        compose exec -T wordpress chown -R www-data: wp-content/uploads
        compose --profile tools run --rm -T wp-cli wp plugin install "/dist/$slug-wordpress-$version.zip" --force --activate >/dev/null 2>&1
        compose --profile tools run --rm -T wp-cli wp rewrite structure '/%postname%/' >/dev/null 2>&1
    else
        compose exec -T "$1" mkdir -p images/motion /tmp/e2e
        compose cp "$here/media/." "$1:/var/www/html/images/motion/" 2>/dev/null
        compose cp "$here/." "$1:/tmp/e2e/" 2>/dev/null
        compose cp "$root/dist/$slug-joomla-$version.zip" "$1:/var/www/html/tmp/plugin.zip" 2>/dev/null
        compose exec -T "$1" chown -R www-data: tmp images/motion
        compose exec -T -u www-data "$1" php cli/joomla.php extension:install --path=tmp/plugin.zip -n >/dev/null
    fi
}

fixtures() { # <site> <mode>: prints "<slug> <path>" lines
    if [[ "$1" == wordpress ]]; then
        compose --profile tools run --rm -T wp-cli wp eval-file /e2e/wordpress-fixtures.php "$2" 2>/dev/null
    else
        compose exec -T -u www-data "$1" php /tmp/e2e/joomla-fixtures.php "$2"
        # The fixture writes to the database; with caching on, Joomla would keep the old template style.
        compose exec -T -u www-data "$1" php cli/joomla.php cache:clean >/dev/null
    fi
}

declare -A base=([wordpress]=http://localhost:8710 [joomla]=http://localhost:8720 [joomla54]=http://localhost:8721)
[[ "$browser" != chrome ]] || (cd "$work" && "$cli" -s="$session" open about:blank >/dev/null)

run_code() { # <code>: prints the browser's answer
    if [[ "$browser" == chrome ]]; then
        (cd "$work" && taskset -c 0-7 "$cli" -s="$session" run-code "$1")
    else
        printf '%s' "$1" >"$work/code.js"
        docker run --rm --network host --cpuset-cpus 0-7 --cap-drop ALL --security-opt no-new-privileges --shm-size 1g \
            --user "$(id -u):$(id -g)" -e HOME=/tmp -v "$playwright_core:/pw:ro" -v "$here/browser.cjs:/browser.cjs:ro" \
            -v "$work/code.js:/code.js:ro" "$playwright_image" node /browser.cjs "$browser" /code.js
    fi
}
failed=0
total=0
for site in $sites; do
    install_plugin "$site"
    for mode in $modes; do
        case "$mode" in
            builder) file=builder.e2e.js slug_wanted=motion ;;
            embeds) file=embeds.e2e.js slug_wanted=motion-embeds ;;
            *) file=front.e2e.js slug_wanted=motion ;;
        esac
        fixtures "$site" "$mode" >"$work/fixtures.txt"
        page="$(awk -v slug="$slug_wanted" '$1 == slug { print $2 }' "$work/fixtures.txt")"
        style="$(awk '$1 == "style" { print $2 }' "$work/fixtures.txt")"
        code="$(cat "$file")"
        code="${code//STYLE_ID/"$style"}"
        code="${code//SITE/$site}"
        code="${code//BASE_URL/"${base[$site]}"}"
        code="${code//PAGE/"$page"}"
        code="${code//MODE/$mode}"
        run_code "$code" >"$work/out.txt" 2>&1 || true
        if ! json="$(grep -m1 -E '^"\[' "$work/out.txt" | jq -r fromjson)" || [[ -z "$json" ]]; then
            echo "FAIL $site $mode: no result"; head -c 1500 "$work/out.txt"; failed=1
            continue
        fi
        jq -r '.[] | select(.pass | not) | "FAIL \(.name) \(.detail)"' <<<"$json"
        echo "$site $mode: $(jq '[.[] | select(.pass)] | length' <<<"$json") of $(jq length <<<"$json")"
        total=$((total + $(jq length <<<"$json")))
        [[ "$(jq 'all(.pass)' <<<"$json")" == true ]] || failed=1
    done
done
echo "checks: $total, $([[ $failed == 0 ]] && echo "all passed" || echo "with failures")"
exit "$failed"
