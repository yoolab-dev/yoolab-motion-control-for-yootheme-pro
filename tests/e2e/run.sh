#!/usr/bin/env bash
# Browser suite on the lab's three sites, from the built zips. Start the lab first: tests/e2e/lab/setup.sh
# One run at a time: the modes change the sites' settings. "all" tests the three sites at the same time.
#
# Usage: tests/e2e/run.sh [wordpress|joomla|joomla54|all] [default|header|limited|builder|all|embeds]
#   default, header, limited: the public page with those settings (front.e2e.js)
#   builder: the element, the settings panel and the header fields in the customizer (builder.e2e.js)
#   in Chrome also the plugin's own faults, unless one mode without "header" is asked for (faults.sh)
#   embeds: real YouTube and Vimeo background players; needs the internet, so not part of "all" (embeds.e2e.js)
#
# VERSION=0.1.0 tests the zips of that version already in dist/ instead of building 0.0.0-dev.
# BROWSER=firefox or webkit (Safari's engine) runs Playwright's container image instead of Chrome.
set -euo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")"
# shellcheck source=tests/e2e/lib.sh
source ./lib.sh
sites="${1:-all}"
modes="${2:-${MODES:-all}}" # MODES: from the call for several sites below
[[ "$sites" == all ]] && sites="wordpress joomla joomla54"
[[ -n "${VERSION:-}" ]] || "$root/bin/build.sh" all 0.0.0-dev >/dev/null
export VERSION="${VERSION:-0.0.0-dev}"
if [[ "$sites" == *" "* ]]; then
    # shellcheck disable=SC2086 # one word per site
    MODES="$modes" side_by_side "$here/run.sh" $sites
    exit
fi
site="$sites"
[[ "$modes" == all ]] && modes="default header limited builder"
browser="${BROWSER:-chrome}"
# Playwright's image and the playwright-core of the same release.
playwright_image="${PLAYWRIGHT_IMAGE:-mcr.microsoft.com/playwright@sha256:6e51ecafc37cbc4a35e851b5610767561f89e7f0de7d2e91032b74a24f854199}"
playwright_core="${PLAYWRIGHT_CORE:-/usr/lib/node_modules/playwright-core}"
cli="${PLAYWRIGHT_CLI:-$HOME/.claude/node_modules/.bin/playwright-cli}"
session="motioncontrol-$$"

work="$(mktemp -d)"
mkdir "$work/.playwright" # own playwright-cli workspace: other projects' browsers are not touched
# shellcheck disable=SC2329 # called by the trap
cleanup() { (cd "$work" && "$cli" -s="$session" close >/dev/null 2>&1) || true; rm -rf "$work"; }
trap cleanup EXIT

[[ "$browser" != chrome ]] || (cd "$work" && "$cli" -s="$session" open about:blank >/dev/null)

# Chrome gives up every request that still waits for a connection (net::ERR_NETWORK_CHANGED) when a network address appears or
# disappears on this machine, and one does whenever any Docker container starts or stops. A page that lost a file of the lab this
# way proves nothing, pass or fail: that run is void and is repeated. No other failure is repeated.
watched() { # <code>: prints it wrapped, so that a void run ends in "NETWORK CHANGED"
    cat <<'JS'
async page => {
  const dropped = [], browser = page.context().browser();
  const watch = context => {
    context.on('requestfailed', request => {
      if (request.failure()?.errorText === 'net::ERR_NETWORK_CHANGED' && request.url().startsWith('http://localhost:')) dropped.push(request.url());
    });
    return context;
  };
  watch(page.context());
  browser.newContext = async options => watch(await Object.getPrototypeOf(browser).newContext.call(browser, options)); // the scenarios' own contexts
  const test =
JS
    printf '%s\n' "$1"
    cat <<'JS'
  ;
  let result, error;
  try { result = await test(page); } catch (thrown) { error = thrown; } finally { delete browser.newContext; }
  if (dropped.length) throw new Error(`NETWORK CHANGED: Chrome dropped ${dropped.length} requests, the first ${dropped[0]}`);
  if (error) throw error;
  return result;
}
JS
}
run_code() { # <code>: prints the browser's answer
    if [[ "$browser" == chrome ]]; then
        (cd "$work" && "$cli" -s="$session" run-code "$1")
    else
        printf '%s' "$1" >"$work/code.js"
        docker run --rm --network host --cap-drop ALL --security-opt no-new-privileges --shm-size 1g \
            --user "$(id -u):$(id -g)" -e HOME=/tmp -v "$playwright_core:/pw:ro" -v "$here/browser.cjs:/browser.cjs:ro" \
            -v "$work/code.js:/code.js:ro" "$playwright_image" node /browser.cjs "$browser" /code.js
    fi
}
total=0
install_zip "$site" "$root/dist/$slug-$([[ $site == wordpress ]] && echo wordpress || echo joomla)-$VERSION.zip"
for mode in $modes; do
    case "$mode" in
        builder) file=builder.e2e.js slug_wanted=motion ;;
        embeds) file=embeds.e2e.js slug_wanted=motion-embeds ;;
        *) file=front.e2e.js slug_wanted=motion ;;
    esac
    for try in 1 2 3; do
        fixtures "$site" "$mode" >"$work/fixtures.txt"
        page="$(awk -v slug="$slug_wanted" '$1 == slug { print $2 }' "$work/fixtures.txt")"
        style="$(awk '$1 == "style" { print $2 }' "$work/fixtures.txt")"
        code="$(cat "$file")"
        code="${code//STYLE_ID/"$style"}"
        code="${code//SITE/$site}"
        code="${code//BASE_URL/"${base[$site]}"}"
        code="${code//PAGE/"$page"}"
        code="${code//MODE/$mode}"
        # One request before the scenarios, which start five at a time: after "cache:clean" Joomla 6 writes its language cache
        # again, and a request that reads a half-written file of it gets Joomla's error page (HTTP 500), with or without the plugin.
        get "${base[$site]}$page" >/dev/null
        run_code "$(watched "$code")" >"$work/out.txt" 2>&1 || true
        void="$(grep -m1 -oE 'NETWORK CHANGED: Chrome dropped [0-9]+ [^"]*' "$work/out.txt" | cut -c18-200 || true)" # with the number: the output repeats the code too
        [[ -n "$void" ]] || break
        echo "$site $mode: void$([[ $try == 3 ]] || echo ", run again"). $void"
    done
    if [[ -n "$void" ]]; then
        echo "FAIL $site $mode: void three times, too many containers start and stop on this machine"; failed=1
        continue
    fi
    if ! json="$(grep -m1 -E '^"\[' "$work/out.txt" | jq -r fromjson)" || [[ -z "$json" ]]; then
        echo "FAIL $site $mode: no result"; head -c 1500 "$work/out.txt"; failed=1
        continue
    fi
    jq -r '.[] | select(.pass | not) | "FAIL \(.name) \(.detail)"' <<<"$json"
    echo "$site $mode: $(jq '[.[] | select(.pass)] | length' <<<"$json") of $(jq length <<<"$json")"
    total=$((total + $(jq length <<<"$json")))
    [[ "$(jq 'all(.pass)' <<<"$json")" == true ]] || failed=1
done
if [[ "$browser" == chrome && "$modes" == *header* ]]; then ./faults.sh "$site" || failed=1; fi # it does not depend on the browser
echo "$site: $total checks, $([[ $failed == 0 ]] && echo "all passed" || echo "with failures")"
exit "$failed"
