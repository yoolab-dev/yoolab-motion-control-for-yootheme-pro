#!/usr/bin/env bash
# What a visitor sees when the plugin breaks: the page without the part that broke, and a log line for the owner. Each
# fault is thrown at the start of one of the plugin's own functions, or a file is missing or cut short, in the lab's copy.
# All of it is undone again, also when the script stops.
#
# Usage: tests/e2e/faults.sh <wordpress|joomla|joomla54>   (after run.sh, which installs the plugin)
set -euo pipefail
# shellcheck source=tests/e2e/lib.sh
source "$(dirname "${BASH_SOURCE[0]}")/lib.sh"
site="$1"
plugin="${folder[$site]}"
core=modules/motioncontrol
adapter="$core-$([[ $site == wordpress ]] && echo wordpress || echo joomla)"
fixtures "$site" header >/dev/null
url="$(page_url "$site")"

repair() { # puts every changed or hidden file back
    compose exec -T "$site" sh -c "find $plugin -depth -name '*.fault' | while read -r f; do rm -rf \"\${f%.fault}\"; mv \"\$f\" \"\${f%.fault}\"; done"
}
trap 'repair || true; look_at_files "$site" usual' EXIT
inject() { # <file> <function>
    # shellcheck disable=SC2016 # PHP code
    compose exec -T "$site" php -r '
        [, $file, $function] = $argv;
        $code = preg_replace("/(function {$function}\([^{;]*\{)/", "$1 throw new \\Error(\"injected fault\");", $old = file_get_contents($file), 1, $n);
        $n === 1 || exit(1);
        rename($file, "$file.fault"); file_put_contents($file, $code);' "$plugin/$1" "$2"
}
hide() { compose exec -T "$site" mv "$plugin/$1" "$plugin/$1.fault"; }
cut_short() { compose exec -T "$site" sh -c "mv '$plugin/$1' '$plugin/$1.fault' && head -c \$((\$(wc -c <'$plugin/$1.fault') / 2)) '$plugin/$1.fault' >'$plugin/$1'"; }
expect() { # <name> <parts> [text in the log]: one page view, what of ours it has, and the log
    local out log since
    since="$(log_mark "$site")"
    out="$(get "$url")"
    check "$site $1: $(parts "$out"), ${out##*status=}" shows "$out" "$2"
    log="$(log_since "$site" "$since")"
    check "$site $1: no fatal error" lacks "$log" 'PHP Fatal'
    if [[ -n "${3:-}" ]]; then check "$site $1: the log names it" has "$log" "$3"; else check "$site $1: nothing logged" lacks "$log" '"event":"failed"'; fi
}
customizer() { # the panel, as the administrator gets it (WordPress only)
    # shellcheck disable=SC2016 # PHP code
    wp eval 'YOOtheme\Event::emit("customizer.init"); $c = YOOtheme\app(YOOtheme\Config::class); echo implode(",", array_keys($c->get("customizer.sections.settings.fields.settings.items") ?: []));'
}

look_at_files "$site" always
expect healthy "$healthy"
while read -r file function script style element header; do
    [[ "$file" != adapter/* ]] || file="$adapter/src/${file#adapter/}"
    [[ "$file" == modules/* ]] || file="$core/src/$file"
    [[ "$file" != */HeadScript || "$site" == wordpress ]] || continue
    [[ "$file" != */HeaderItem || "$site" == wordpress ]] || continue
    [[ "$file" != */HeaderModules || "$site" != wordpress ]] || continue
    inject "$file.php" "$function" || { check "$site $file::$function exists" false; continue; }
    expect "fault in $file::$function" "script:$script style:$style element:$element header:$header" '"event":"failed"'
    repair
done <<'FAULTS'
Listener/LoadHead load 0 0 2 2
Runtime version 0 0 2 2
Runtime script 0 1 2 2
Settings fromArray 0 1 2 0
Toggle button 1 1 0 0
Header placements 1 1 2 0
Header insert 1 1 2 0
Header markup 1 1 2 0
adapter/HeadScript output 0 1 2 2
adapter/HeaderItem edges 1 1 2 0
adapter/HeaderModules add 1 1 2 0
FAULTS
if [[ "$site" == wordpress ]]; then
    check "$site healthy: the panel is there" has "$(customizer)" yoolab-motion
    inject "$core/src/Listener/CustomizerPanel.php" add
    out="$(customizer)"
    check "$site fault in the panel: the others stay" has "$out" ,
    check "$site fault in the panel: ours is left out" lacks "$out" yoolab-motion
    repair
fi

mapfile -t files < <(cd "$root" && find "$core" "$adapter" -name '*.php' ! -name Updates.php | sort)
[[ "$site" == wordpress ]] || files+=(src/Extension/MotionControl.php)
for file in "${files[@]}" "$core/assets/motion.js" "$core/assets/motion.css" modules; do # an update that stopped halfway
    hide "$file"
    expect "without $file" "$none" '"where":"boot"'
    [[ "$site" != wordpress ]] || check "$site without $file: the owner is told" has "$(wp --user=admin eval 'do_action("admin_notices");')" 'could not start'
    repair
done
for file in "${files[@]}"; do
    cut_short "$file"
    expect "with half of $file" "$none" '"event":"failed"'
    repair
done
expect repaired "$healthy"
finish "$site faults"
