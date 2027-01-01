#!/usr/bin/env bash
# Starts the e2e lab and installs YOOtheme Pro on its five sites. Safe to run again.
# Needs yootheme_{wp,j}_<version>.zip, see compose.sh.
#
# Usage: [YOOTHEME_VERSION=5.0.60] [LANE=<n>] tests/e2e/lab/setup.sh   (LANE: a copy, see compose.sh)
set -euo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")"

export YOOTHEME_VERSION="${YOOTHEME_VERSION:-5.0.60}"
packages="$(./compose.sh zips)"
host="$([[ -n "${LANE:-}" ]] && echo "127.0.0.$((LANE + 1))" || echo localhost)"
for cms in wp j; do
    if [[ ! -f "$packages/yootheme_${cms}_$YOOTHEME_VERSION.zip" ]]; then
        echo "lab: missing $packages/yootheme_${cms}_$YOOTHEME_VERSION.zip" >&2
        exit 2
    fi
done

wait_for() { # <url>
    for _ in $(seq 60); do
        [[ "$(curl -sL -o /dev/null -w '%{http_code}' "$1")" == 200 ]] && return
        sleep 2
    done
    echo "lab: $1 does not answer" >&2
    exit 2
}

# YOOtheme opens "What's new" over the customizer the first time anybody looks at it on a site, and never again. The suites
# need the customizer as it is every other day, so the administrator signs in and looks at it once here.
open_once() { # <login page> <what its form sends> <address of the customizer>
    local jar token code
    jar="$(mktemp)"
    token="$(curl -s -c "$jar" "$1" | { grep -oE 'name="[0-9a-f]{32}"' || true; } | head -1 | cut -d'"' -f2)" # Joomla's form has one
    curl -s -L -o /dev/null -b "$jar" -c "$jar" -d "$2${token:+&$token=1}" "$1"
    code="$(curl -s -o /dev/null -w '%{http_code}' -b "$jar" "$3")"
    rm -f "$jar"
    [[ "$code" == 200 ]] || { echo "lab: the customizer answers $code at $3" >&2; return 1; }
}

wordpress() { # <service> <port> <its wp-cli>
    wp() { ./compose.sh exec -T "$cli" wp "$@" 2>/dev/null; }
    local cli="$3"
    wait_for "http://$host:$2/wp-login.php"
    wp core is-installed || wp core install --url="http://$host:$2" --title="Motion Control Lab" \
        --admin_user=admin --admin_password=yootheme-local-123 --admin_email=admin@example.test --skip-email
    wp theme install /pkg/yootheme_wp.zip --force --activate >/dev/null
    open_once "http://$host:$2/wp-login.php" 'log=admin&pwd=yootheme-local-123' "http://$host:$2/wp-admin/admin-ajax.php?action=yootheme&yootheme=customizer"
    echo "lab: $1 WordPress $(wp core version), YOOtheme $(wp theme get yootheme --field=version), PHP $(./compose.sh exec -T "$1" php -r 'echo PHP_VERSION;')"
}

joomla() { # <service> <port> <database>
    local prefix style admin="http://$host:$2/administrator/index.php"
    sql() { ./compose.sh exec -T db mariadb -uroot -plab-local "$1" -N -e "$2"; }
    wait_for "$admin"
    prefix="$(./compose.sh exec -T "$1" php -r 'include "configuration.php"; echo (new JConfig)->dbprefix;')"
    # The Joomla 6 CLI refuses packages outside the site root.
    ./compose.sh cp "$packages/yootheme_j_$YOOTHEME_VERSION.zip" "$1:/var/www/html/tmp/yootheme_j.zip" 2>/dev/null
    ./compose.sh exec -T "$1" chown www-data:www-data tmp/yootheme_j.zip
    ./compose.sh exec -T -u www-data "$1" php cli/joomla.php extension:install --path=tmp/yootheme_j.zip -n >/dev/null
    ./compose.sh exec -T "$1" rm -f tmp/yootheme_j.zip
    sql "$3" "UPDATE ${prefix}template_styles SET home = IF(template = 'yootheme', '1', '0') WHERE client_id = 0"
    style="$(sql "$3" "SELECT id FROM ${prefix}template_styles WHERE template = 'yootheme' AND home = '1'")"
    open_once "$admin" 'username=admin&passwd=yootheme-local-123&option=com_login&task=login' "$admin?option=com_ajax&p=customizer&templateStyle=$style&format=html"
    echo "lab: $1 $(./compose.sh exec -T -u www-data "$1" php cli/joomla.php --version -n | tr -d '\n'), YOOtheme style $style, PHP $(./compose.sh exec -T "$1" php -r 'echo PHP_VERSION;')"
}

mkdir -p ../../../dist # or Docker creates it for the mount, owned by root
taskset -c 0-7 ./compose.sh up -d --build --wait db >/dev/null 2>&1
./compose.sh exec -T db mariadb -uroot -plab-local -e 'CREATE DATABASE IF NOT EXISTS wordpress86' # Joomla's image makes its own
taskset -c 0-7 ./compose.sh up -d --build --wait wordpress wp-cli joomla joomla54 wordpress-php86 wp-cli-php86 joomla-php85 >/dev/null 2>&1
pids=()
wordpress wordpress 8900 wp-cli & pids+=($!)
wordpress wordpress-php86 8903 wp-cli-php86 & pids+=($!)
joomla joomla 8901 joomla6 & pids+=($!)
joomla joomla54 8902 joomla54 & pids+=($!)
joomla joomla-php85 8904 joomla85 & pids+=($!)
failed=0
for pid in "${pids[@]}"; do wait "$pid" || failed=1; done
exit "$failed"
