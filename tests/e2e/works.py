#!/usr/bin/env python3
"""The pages for a load test: those on which the plugin does its work. It uses what the other suites use, lib.sh.

Usage: [LANE=<n>] python3 tests/e2e/works.py <a site of lib.sh> <prepare|address>
  prepare: writes the page with every kind of motion and both buttons, puts a third button into the header of every page, and
    looks whether all of it shows. The plugin must be installed and on; to run it again changes nothing.
  address: that page and the start page, one full address per line, whether the plugin is on or off
Exit: 0 = done, 1 = not possible, the reason is on stderr, 2 = usage.
"""

import subprocess
import sys
from pathlib import Path

LIB = Path(__file__).resolve().with_name("lib.sh")
MODES = {
    # A file that changed a moment ago: PHP looks at it again after 2 s.
    "prepare": """
        fixtures "$site" header >/dev/null
        for _ in $(seq 10); do
            page="$(get "$(page_url "$site")")" start="$(get "${base[$site]}/")"
            if shows "$page" "$healthy" && has "$start" status=200 && [[ "$(parts "$start")" == "$everywhere" ]]; then exit 0; fi
            sleep 1
        done
        echo "works: $site does not show the plugin's work: $(parts "$page") on the page, $(parts "$start") on the start page. Is it installed and on?" >&2
        exit 1""",
    "address": """
        page="$(page_url "$site")"
        has "$(get "$page")" 'Entrance one' || { echo "works: no page on $site yet, run tests/e2e/works.py $site prepare first" >&2; exit 1; }
        printf '%s\\n' "$page" "${base[$site]}/" """,
}
if len(sys.argv) != 3 or sys.argv[2] not in MODES:
    print(__doc__, file=sys.stderr)
    sys.exit(2)
SCRIPT = """
source "$1"; site="$2" everywhere='script:1 style:1 element:0 header:2'
[[ " $all_sites " == *" $site "* ]] || { echo "works: unknown site '$site', the lab has $all_sites" >&2; exit 2; }
"""
command = ["bash", "-euo", "pipefail", "-c", SCRIPT + MODES[sys.argv[2]], "works", str(LIB), sys.argv[1]]
sys.exit(subprocess.run(command, stdin=subprocess.DEVNULL, check=False).returncode)
