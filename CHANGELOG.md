# Changelog

All notable changes to this project are documented here. Versions follow [Semantic Versioning](https://semver.org/).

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
