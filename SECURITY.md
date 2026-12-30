# Security policy

Please report vulnerabilities **privately**, never in a public issue.

- Use the repository's private vulnerability reporting: "Security" tab, then "Report a vulnerability".
- No GitHub account? Write to security@yoolab.dev.
- Include the affected version, the CMS (WordPress / Joomla), the YOOtheme Pro version, and the
  steps to reproduce.

You will get an acknowledgement within 7 days. Fixes are released as patch versions and credited
unless you ask otherwise.

## Supported versions

Only the latest release gets security fixes.

## Scope notes

- **What the plugin does:** it prints one inline script and one stylesheet, and a button in the header or in a
  layout. It adds no route, no endpoint, no database table and no upload.
- **In scope:** a setting, label or element field that reaches the page unescaped or changes the script, and
  any way for a visitor to change something outside their own browser.
- **Content Security Policy:** on WordPress the script goes through `wp_print_inline_script_tag()`, on Joomla
  through YOOtheme, which adds Joomla's nonce. A policy without a nonce or `unsafe-inline` blocks the script,
  and the page then moves as it does without the plugin.
- **Data:** one `localStorage` entry (`yoolab-motion`: `reduced` or `full`) in the visitor's browser. No cookies, no
  logs with user data. The visitor's browser asks nobody but the site. The one request to another server is the update check:
  the site asks GitHub for new versions (WordPress twice a day at most, Joomla through its own updater), and the downloaded
  file must match the checksum of the release.
