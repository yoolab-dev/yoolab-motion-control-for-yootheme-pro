# End-to-end checks

Run against real WordPress and Joomla sites with YOOtheme Pro, so they run locally only (YOOtheme Pro is
commercial and never enters this repository or CI).

```bash
tests/e2e/lab/setup.sh                # WordPress :8710, Joomla 6 :8720, Joomla 5.4 / PHP 8.3 :8721
tests/e2e/run.sh                      # builds the zips, installs them, every mode on every site
tests/e2e/run.sh wordpress limited    # one site, one mode
tests/e2e/run.sh all embeds           # YouTube and Vimeo; needs the internet
docker compose -f tests/e2e/lab/docker-compose.yml down -v   # remove the lab
```

`setup.sh` needs `../yootheme/yootheme_{wp,j}_<version>.zip` next to the repository (default 5.0.60), and
`run.sh` needs `playwright-cli` with Chrome. One run at a time: the modes change the sites' settings.

| Mode | What it proves |
|---|---|
| `default` | everything stops by default; also without the plugin's script (the baseline must move), with UIkit deferred, with our script delayed, without JavaScript, with the keyboard |
| `header` | the button in the desktop and mobile header, with escaped labels |
| `limited` | kinds the owner switched off keep moving |
| `builder` | element, settings panel and header field in the customizer, saved and read back from the public page |
| `embeds` | real players start still, pause and play |

`media/` holds test patterns generated with ffmpeg.

Gaps: Chrome only (no Firefox, Safari or touch device), no screen reader, no real optimiser plugin or CDN
(their effect is simulated by rewriting the page).
