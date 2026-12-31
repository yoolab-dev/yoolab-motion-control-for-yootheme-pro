# shellcheck shell=bash disable=SC2034,SC2016
# Shared by run.sh, faults.sh and upgrade.sh. Start the lab first: tests/e2e/lab/setup.sh
here="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
root="$(cd "$here/../.." && pwd)"
slug=yoolab-motion-control-for-yootheme-pro
lab=motioncontrol-hardening-lab
declare -A base=([wordpress]=http://localhost:8900 [joomla]=http://localhost:8901 [joomla54]=http://localhost:8902)
declare -A database=([wordpress]=wordpress [joomla]=joomla6 [joomla54]=joomla54)
declare -A folder=([wordpress]="wp-content/plugins/$slug" [joomla]=plugins/system/motioncontrol [joomla54]=plugins/system/motioncontrol)
failed=0
passed=0

compose() { "$here/lab/compose.sh" "$@"; }
wp() { docker exec -i "$lab-wp-cli-1" wp "$@" 2>/dev/null; } # stays on: a new container per command takes a second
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
finish() { echo "$1: $passed passed, $([[ $failed == 0 ]] && echo "none failed" || echo "with failures")"; exit "$failed"; }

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
log_mark() { # <site>: writes a line of its own into the site's log, and prints it
    local line="e2e-$EPOCHSECONDS-$RANDOM$RANDOM$RANDOM"
    # shellcheck disable=SC2016 # sh expands it
    docker exec "$lab-$1-1" sh -c 'echo "$1" >/proc/1/fd/2' sh "$line"
    echo "$line"
}
log_since() { # <site> <that line>: what the web server and PHP logged after it. Docker collects the output with a delay: a second line, written now, shows that nothing is missing
    local end from="${2#e2e-}" text
    end="$(log_mark "$1")"
    for _ in $(seq 200); do
        if text="$(docker logs --since "${from%%-*}" "$lab-$1-1" 2>&1 | awk -v from="$2" -v to="$end" \
            'index($0, to) { end = 1 } start && !end { print } index($0, from) { start = 1 } END { exit !(start && end) }')"; then
            echo "$text"
            return
        fi
        sleep 0.05
    done
    echo "FAIL $1: the log does not show the lines written into it" >&2
    return 1
}
look_at_files() { # <site> <always|usual>: PHP looks at changed files every 2 s; a script that changes them all the time lets it look at every request.
    # Everything else runs with that default, as real sites do: it counts in the load test and in an update.
    # shellcheck disable=SC2016 # sh expands it
    docker exec "$lab-$1-1" sh -c '
        old="$(cat /proc/1/task/1/children)" ini=/usr/local/etc/php/conf.d/zz-e2e.ini
        if [ "$1" = always ]; then echo opcache.revalidate_freq=0 >"$ini"; else rm -f "$ini"; fi
        apache2ctl graceful 2>/dev/null
        for process in $old; do # done when the last process with the old setting is gone
            n=0
            while [ -d "/proc/$process" ] && [ "$n" -lt 200 ]; do n=$((n + 1)); sleep 0.05; done
        done' sh "$2"
}
side_by_side() { # <script> <sites...>: one job per site, each with its own container, database and browser; the output comes site by site
    local script="$1" out site status=0
    local -A jobs=()
    shift
    out="$(mktemp -d)"
    # Cut off: stops every process of each job, then waits until the site is cleaned up.
    trap 'kill -- "${jobs[@]/#/-}" 2>/dev/null; while kill -0 -- "${jobs[@]/#/-}" 2>/dev/null; do sleep 0.2; done; exit 1' INT TERM
    for site in "$@"; do
        setsid "$script" "$site" </dev/null >"$out/$site" 2>&1 &
        jobs[$site]=$!
    done
    for site in "$@"; do
        wait "${jobs[$site]}" || status=1
        cat "$out/$site"
    done
    rm -rf "${out:?}"
    return "$status"
}
