# Changelog

All notable changes to this project are documented here. Versions follow [Semantic Versioning](https://semver.org/).

## [Unreleased]

### Added

- **Brazilian Portuguese, Spanish and German.** On a site whose administrator uses one of them, *Settings → Motion
  Control*, the header fields and the element's settings in the customizer, the plugin's notices (WordPress) and the
  installer's messages (Joomla) are now in that language. Other regions, such as European Portuguese, Mexican Spanish,
  Austrian or formal German, get the same texts; only Joomla's own list of plugins and its installer need the exact
  language. Other languages stay in English, and so does the log. The element keeps its name, *Motion Toggle*, in the
  library.

### Changed

- **The pause button speaks the language of the page.** Its default labels, *Pause animations* and *Play animations*, appear
  in Brazilian Portuguese, Spanish or German on a page in that language, also in the header and also when the default was
  saved. A label of your own stays as you wrote it, on every page.
- **Customizer:** the group *Toggle* in the element's settings is now called *Button*, a word YOOtheme Pro translates itself.

## [0.2.1] - 2027-01-01

### Changed

- **WordPress 7.2 or newer is required** (it was 6.7): only the newest WordPress version is supported from now on. A site
  below it keeps the version it has and gets no more updates of this plugin, security fixes included, until WordPress is
  updated. Joomla (5.4.12 on Joomla 5, 6.2.2 on Joomla 6) and PHP 8.4 stay.
- **Joomla:** the update is no longer offered to a site on Joomla 6.0 or 6.1, lines Joomla no longer maintains; such a site
  was offered it and then refused by the installer.
- The code is now checked against WordPress's and Joomla's own code, on both Joomla lines, and for functions they have
  deprecated; it was checked against signatures written by hand. Nothing changes on your site.
- Development: a deprecation or a notice now fails the unit tests on every PHP. The test lab has two more sites, WordPress on
  PHP 8.6 and Joomla 6 on PHP 8.5; the checks run on all five and fail when PHP reports anything about the plugin.
- Development: the browser checks now compare the page without the plugin with the page with it, with the keyboard and
  axe-core, for visitors with and without the wish for less motion, in Chrome, Firefox and WebKit. The button is used with
  the keyboard alone.
- Development: the unit tests are now tested themselves. `composer mutate` puts some 440 small faults into the core and the
  update notice, one at a time, and fails when the tests notice fewer than 89 % of them.
- Development: the upgrade test proves the refusal of each CMS one patch below its minimum (WordPress 7.1.9, Joomla 5.4.11 and
  6.2.1). A browser run in which Chrome dropped a request, because a Docker network came or went on the machine, counts as
  void and is repeated, three times at most.
- Development: the browsers and the upgrade test can run at the same time, each on its own copy of the lab (`LANE=<n>`).

### Fixed

- **Customizer:** the lists "Motion Toggle" (Layout → Header, Layout → Mobile) and "Style" (Motion Toggle element) have a name
  for screen readers now; they said "combo box" and not which one. The two label fields in Settings → Motion Control have a
  label each, "Header button: pause label" and "Header button: play label"; the second had none.

## [0.2.0] - 2026-12-30

**This version needs PHP 8.4 or newer.** On Joomla, look under *System → System Information*; on WordPress, under
*Tools → Site Health → Info → Server*. With PHP 8.3, ask your host to switch the site to 8.4 first. Until then your site
stays on 0.1.0, which keeps working but gets no more updates, security fixes included.

### Changed

- **WordPress 6.7 or newer is required** (it was 6.4).
- **PHP 8.4 or newer is required** (it was 8.3). Neither CMS installs this version on an older PHP.
- **Author:** Yoolab (https://yoolab.dev, hello@yoolab.dev) in the plugin headers and the licence. Nothing changes on your site.

### Added

- **Notice of new versions on WordPress.** The plugins screen shows new releases, with WordPress's own "update now" and
  automatic updates (off until you turn them on). The downloaded file must match the checksum of the release, or nothing
  is installed. Version 0.1.0 does not look for updates on WordPress: install this one by hand, once. Joomla already
  shows new releases under *System → Update → Extensions*.
- Each release comes with a list of what is inside it (SBOM, CycloneDX format).

### Fixed

- **A fault in the plugin no longer takes the page down.** After an interrupted update, for example, the page moves as it
  does without the plugin, and the PHP error log names the reason. Administrators of WordPress see a notice when the plugin
  could not start. Running out of memory or time cannot be caught this way.
- **Joomla shows when an update fixes a vulnerability**, also to a site that skipped the release with the fix.

## [0.1.0] - 2026-12-28

First release, for WordPress and Joomla. Tested with YOOtheme Pro 5.0.60 on WordPress 7.2, Joomla 6.2.2 and
Joomla 5.4.12.

### Added

- Visitors whose system asks for less motion get a still page from the first paint: slideshow and slider
  autoplay, slow zoom, background and autoplay videos (file, YouTube, Vimeo), parallax, entrance animations and
  smooth scrolling.
- A button that pauses and resumes motion for everyone: a header option (Layout → Header, Layout → Mobile) and
  the Motion Toggle element. The choice is remembered in the browser and wins over the system setting.
- Settings panel (Settings → Motion Control): which kinds of motion stop, and the header button's labels.
- `data-motion-keep` keeps one element moving.
- `window.yoolabMotion`, the `yoolab:motion` event and `html[data-motion]` for developers.
- The script takes over a page whose UIkit is already running, for optimisers that delay scripts.
