# End-to-end checks

Run against real WordPress and Joomla sites with YOOtheme Pro, so they run locally only (YOOtheme Pro is
commercial and never enters this repository or CI).

```bash
npm ci                                # axe-core, for the mode a11y
tests/e2e/lab/setup.sh                # WordPress :8900, Joomla 6 :8901, Joomla 5.4 :8902 on PHP 8.4; WordPress :8903 on 8.6, Joomla 6 :8904 on 8.5
tests/e2e/run.sh                      # builds the zips, installs them, every mode; the five sites at the same time
tests/e2e/run.sh wordpress limited    # one site, one mode
tests/e2e/run.sh all embeds           # YouTube and Vimeo; needs the internet
VERSION=0.2.0 tests/e2e/run.sh        # the zips already in dist/, instead of a development build
VERSION=0.2.1 tests/e2e/upgrade.sh    # refused below the minimum, over the last release, then an update by the CMS
BROWSER=webkit tests/e2e/run.sh       # Safari's engine (or firefox), in Playwright's container image
python3 tests/e2e/works.py wordpress prepare     # the pages for a load test; "address" prints them
LANE=2 BUILT=1 BROWSER=webkit tests/e2e/run.sh   # on copy 2 of the lab, with the build already in dist/
tests/e2e/lab/compose.sh down -v      # remove the lab
```

`setup.sh` needs `yootheme/yootheme_{wp,j}_<version>.zip` in a folder above the repository (default 5.0.60), and
`run.sh` needs `playwright-cli` with Chrome. One run at a time on each lab: the modes change the sites' settings.

To run several at the same time, give each its own copy of the lab: `LANE=1` to `LANE=9` before `lab/setup.sh`, `run.sh` and
`upgrade.sh`. A copy has its own containers, databases and address (127.0.0.2 for `LANE=1`, and so on, with the same ports), and takes
about 3 GB of memory. They share `dist/`: build once, then `BUILT=1`. `LANE=<n> tests/e2e/lab/compose.sh stop` (or `down -v`) ends it.

A mode in which Chrome lost a file of the lab to a change in this machine's network (`net::ERR_NETWORK_CHANGED`: a Docker
container started or stopped) is void: `run.sh` says so and runs it again, three times at most. No other failure is repeated.

While all this runs, PHP must log nothing about the plugin. The two sites on the newest PHP report everything, deprecations and
notices too; what PHP says about other code is printed as a note.

| Mode | What it proves |
|---|---|
| `default` | everything stops by default; also without the plugin's script (the baseline must move, and the script must have been there and be gone), with UIkit deferred, with our script delayed, without JavaScript, with the keyboard |
| `header` | the button in the desktop and mobile header, with escaped labels |
| `limited` | kinds the owner switched off keep moving |
| `a11y` | the page with the plugin off against on, for visitors with and without the wish for less motion, desktop and mobile: axe-core finds nothing more, Tab reaches the same elements in the same order plus the three buttons, a link that scrolls leaves the focus in the same place. The button with the keyboard alone: its name changes, the focus stays, the page stops and moves again |
| `builder` | element, settings panel and header field in the customizer, saved and read back from the public page; each field has a name for a screen reader |
| `faults` | runs with `header` in Chrome (`faults.sh`): files missing or cut short, functions that throw; the page stays whole |
| `embeds` | real players start still, pause and play |

`media/` holds test patterns generated with ffmpeg.

With a real optimiser active on the lab's WordPress, two results are not defects: `UIkit deferred: nothing
rewritten` (the optimiser already deferred it) and `script held back` under Flying Scripts (it empties the tag that
check copies). On Joomla with caching on, `builder` fails on the public page until the cache is cleared: YOOtheme
saves without clearing it.

Gaps: no real Safari or touch device, no screen reader, no WP Rocket, no CDN.
