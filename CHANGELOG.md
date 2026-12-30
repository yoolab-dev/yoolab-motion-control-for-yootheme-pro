# Changelog

All notable changes to this project are documented here. Versions follow [Semantic Versioning](https://semver.org/).

## [Unreleased]

### Changed

- **Author:** Yoolab (https://yoolab.dev, hello@yoolab.dev) in the plugin headers and the licence. Nothing changes on your site.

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
