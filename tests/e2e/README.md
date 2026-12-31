# End-to-end checks

Run against real WordPress and Joomla sites with YOOtheme Pro, so they run locally only (YOOtheme Pro is
commercial and never enters this repository or CI).

```bash
tests/e2e/lab/setup.sh                # WordPress :8900, Joomla 6 :8901, Joomla 5.4 :8902
tests/e2e/run.sh                      # builds the zips, installs them, every mode; the three sites at the same time
tests/e2e/run.sh wordpress limited    # one site, one mode
tests/e2e/run.sh all embeds           # YouTube and Vimeo; needs the internet
VERSION=0.1.0 tests/e2e/run.sh        # the zips already in dist/, instead of a development build
VERSION=0.2.0 tests/e2e/upgrade.sh    # over the last release, then an update offered and installed by the CMS
BROWSER=webkit tests/e2e/run.sh       # Safari's engine (or firefox), in Playwright's container image
tests/e2e/lab/compose.sh down -v   # remove the lab
```

`setup.sh` needs `yootheme/yootheme_{wp,j}_<version>.zip` in a folder above the repository (default 5.0.60), and
`run.sh` needs `playwright-cli` with Chrome. One run at a time: the modes change the sites' settings.

A mode in which Chrome lost a file of the lab to a change in this machine's network (`net::ERR_NETWORK_CHANGED`: a Docker
container started or stopped) is void: `run.sh` says so and runs it again. No other failure is repeated.

| Mode | What it proves |
|---|---|
| `default` | everything stops by default; also without the plugin's script (the baseline must move), with UIkit deferred, with our script delayed, without JavaScript, with the keyboard |
| `header` | the button in the desktop and mobile header, with escaped labels |
| `limited` | kinds the owner switched off keep moving |
| `builder` | element, settings panel and header field in the customizer, saved and read back from the public page |
| `faults` | runs with `header` in Chrome (`faults.sh`): files missing or cut short, functions that throw; the page stays whole |
| `embeds` | real players start still, pause and play |

`media/` holds test patterns generated with ffmpeg.

With a real optimiser active on the lab's WordPress, two results are not defects: `UIkit deferred: nothing
rewritten` (the optimiser already deferred it) and `script held back` under Flying Scripts (it empties the tag that
check copies). On Joomla with caching on, `builder` fails on the public page until the cache is cleared: YOOtheme
saves without clearing it.

Gaps: no real Safari or touch device, no screen reader, no WP Rocket, no CDN.
