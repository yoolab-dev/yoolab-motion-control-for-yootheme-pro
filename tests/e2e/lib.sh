# shellcheck shell=bash disable=SC2034,SC2016
# Shared by run.sh, faults.sh and upgrade.sh. Start the lab first: tests/e2e/lab/setup.sh
here="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
root="$(cd "$here/../.." && pwd)"
slug=yoolab-motion-control-for-yootheme-pro
declare -A base=([wordpress]=http://localhost:8900 [joomla]=http://localhost:8901 [joomla54]=http://localhost:8902)
declare -A database=([wordpress]=wordpress [joomla]=joomla6 [joomla54]=joomla54)
declare -A folder=([wordpress]="wp-content/plugins/$slug" [joomla]=plugins/system/motioncontrol [joomla54]=plugins/system/motioncontrol)
failed=0
passed=0

compose() { "$here/lab/compose.sh" "$@"; }
wp() { compose run --rm -T wp-cli wp "$@" 2>/dev/null; }
prefix() { if [[ "$1" == wordpress ]]; then echo wp_; else compose exec -T "$1" php -r 'include "configuration.php"; echo (new JConfig)->dbprefix;'; fi; }
sql() { # <site> [statement]: the statement, or stdin; #__ is the site's prefix
    local statement="${2-}"
    [[ $# -gt 1 ]] || statement="$(cat)"
    compose exec -T db mariadb -uroot -plab-local "${database[$1]}" -N <<<"${statement//#__/$(prefix "$1")}"
}
check() { # <name> <command...>: one line per check
    local name="$1"
    shift
    if "$@"; then passed=$((passed + 1)); else echo "FAIL $name"; failed=1; fi
}
has() { [[ "$1" == *"$2"* ]]; }
lacks() { [[ "$1" != *"$2"* ]]; }
finish() { echo "checks: $passed passed, $([[ $failed == 0 ]] && echo "none failed" || echo "with failures")"; exit "$failed"; }

page_url() { [[ "$1" == wordpress ]] && echo "${base[$1]}/motion/" || echo "${base[$1]}/index.php?option=com_content&view=article&id=$(sql "$1" "SELECT id FROM #__content WHERE alias = 'motion'")"; }
get() { curl -sL -g --max-time 60 -w '\nstatus=%{http_code}' "$@"; }
count() { { grep -oE "$1" <<<"$2" || true; } | wc -l; }
# What of ours the page has: the script, the stylesheet, the two buttons of the layout, the two of the header (mode "header").
parts() { echo "script:$(count 'id="yoolab-motion"' "$1") style:$(count 'motioncontrol/assets/motion.css' "$1") element:$(count 'id="m-(text|icon)"' "$1") header:$(count 'data-pause="Pausar' "$1")"; }
healthy='script:1 style:1 element:2 header:2'
none='script:0 style:0 element:0 header:0'
shows() { # <html> <parts>: a whole page with exactly these parts, no fault visible
    has "$1" status=200 && has "$1" '</html>' && has "$1" 'Entrance one' && [ "$(parts "$1")" = "$2" ] && lacks "$1" 'Fatal error' && lacks "$1" 'injected fault'
}
fixtures() { # <site> <mode>: the test pages and the settings of a mode (settings.php); prints "<page> <path>" lines
    if [[ "$1" == wordpress ]]; then
        compose exec -T wordpress sh -c 'mkdir -p wp-content/uploads/motion && chown -R www-data: wp-content/uploads'
        compose cp "$here/media/." wordpress:/var/www/html/wp-content/uploads/motion/ >/dev/null 2>&1
        wp rewrite structure '/%postname%/' >/dev/null
        wp eval-file /e2e/wordpress-fixtures.php "$2"
    else
        compose exec -T "$1" mkdir -p images/motion /tmp/e2e
        compose cp "$here/media/." "$1:/var/www/html/images/motion/" >/dev/null 2>&1
        compose cp "$here/." "$1:/tmp/e2e/" >/dev/null 2>&1
        compose exec -T "$1" chown -R www-data: images/motion
        compose exec -T -u www-data "$1" php /tmp/e2e/joomla-fixtures.php "$2"
        # The fixture writes to the database; with caching on, Joomla would keep the old template style.
        compose exec -T -u www-data "$1" php cli/joomla.php cache:clean >/dev/null
    fi
}
install_zip() { # <site> <zip on this machine>, through the CMS's own installer
    if [[ "$1" == wordpress ]]; then
        compose cp "$2" wordpress:/var/www/html/plugin-test.zip >/dev/null 2>&1
        wp plugin install /var/www/html/plugin-test.zip --force --activate >/dev/null
        compose exec -T wordpress rm -f plugin-test.zip
    else
        compose cp "$2" "$1:/var/www/html/tmp/plugin.zip" >/dev/null 2>&1
        compose exec -T "$1" chown -R www-data: tmp
        compose exec -T -u www-data "$1" php cli/joomla.php extension:install --path=tmp/plugin.zip -n >/dev/null
    fi
}
switch() { # <site> <on|off>; Joomla in the database, because 5.4 has no extension:enable command
    if [[ "$1" == wordpress ]]; then
        wp plugin "$([[ $2 == on ]] && echo activate || echo deactivate)" "$slug" >/dev/null || true
    else
        sql "$1" "UPDATE #__extensions SET enabled = $([[ $2 == on ]] && echo 1 || echo 0) WHERE element = 'motioncontrol' AND folder = 'system'"
    fi
}
log_since() { compose logs --since "$2" "$1" 2>&1; } # <site> <time>: the web server's and PHP's log
now() { date -u +%FT%TZ; }
