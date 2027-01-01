# Yoolab Motion Control for YOOtheme Pro

Lets visitors stop the motion on a YOOtheme Pro site, on WordPress and Joomla. People whose system asks for
less motion get a still page from the first paint, and everyone gets a button that pauses and resumes
animations. Open source (MIT).

**Website:** [yoolab.dev/plugins/motion-control](https://yoolab.dev/plugins/motion-control/) · **Guide:** [yoolab.dev/docs/motion-control](https://yoolab.dev/docs/motion-control/)

**Status:** early (0.x), tested on real sites. Install the zip for your CMS from the
[latest release](https://github.com/yoolab-dev/yoolab-motion-control-for-yootheme-pro/releases/latest).

YOOtheme and YOOtheme Pro are trademarks of YOOtheme GmbH. This project is not affiliated with them;
it only uses the public extension points of YOOtheme Pro and UIkit and ships no YOOtheme code.

Changes: [`CHANGELOG.md`](CHANGELOG.md).

## Requirements

| | Minimum |
|---|---|
| YOOtheme Pro | 5.0.60 (older 5.0.x have critical security flaws) |
| WordPress | 7.2 |
| Joomla | 5.4.12 on Joomla 5, 6.2.2 on Joomla 6 |
| PHP | 8.4 |

Without YOOtheme Pro active, the plugin does nothing.

## Updates

- **Joomla** shows new versions under *System → Update → Extensions*.
- **WordPress** shows them on the plugins screen from 0.2.0 on, with "update now" and automatic updates (off until you turn
  them on). Coming from 0.1.0, install the new zip by hand, once.
- Neither CMS installs a file that does not match the checksum of the release. Check a download yourself: `SHA256SUMS`, or
  `gh attestation verify <file> --repo yoolab-dev/yoolab-motion-control-for-yootheme-pro` (from 0.2.0).

If a file of the plugin is missing or a part of it fails, the page moves as it does without the plugin, and the PHP error log
gets one line that names the reason.

## What stops

| Motion | When the page is still |
|---|---|
| Slideshow and slider autoplay | stops; arrows, dots and swipe keep working |
| Slow zoom (Ken Burns) | frozen where it is |
| Background and autoplay videos (file, YouTube, Vimeo) | paused, first frame shown |
| Parallax, also in grids | elements rest in their normal place |
| Slides driven by the scroll position | change whole, without sliding in |
| Entrance animations | content visible at once |
| Smooth scrolling (links, back to top) | jumps to the target |

Menus, modals and tabs keep their short transitions: they answer something the visitor did.

The visitor's choice is kept in the browser (`localStorage`) and wins over the system setting. The plugin
sets no cookies and sends nothing to any server.

## Setting it up

**Languages:** English, Brazilian Portuguese, Spanish and German, in the language of the signed-in user.

1. **Place the button.** Either in the header (customizer: **Layout → Header** and **Layout → Mobile**, field
   *Motion Toggle*), or anywhere in a layout with the **Motion Toggle** element (group *Yoolab*), with text or
   as an icon.
2. **Optional: choose what stops** in **Settings → Motion Control**. Everything is on by default. The labels of
   the header button are there too.
3. **Optional: keep one element moving.** Add `data-motion-keep="1"` to its *Attributes* field. It covers
   everything inside the element.

On Joomla with caching on, clear the cache after saving (**System → Clear Cache**), as for every YOOtheme setting:
YOOtheme saves without clearing it, so visitors get the old settings until the cache expires.

The builder preview always shows the animations, so editors see what they are editing.

## Accessibility

WCAG 2.2.2 (Pause, Stop, Hide) asks for a way to pause content that starts moving by itself, lasts more
than five seconds and is shown together with other content. The button gives visitors that control for the
motion listed above, if you place it where they can find it. **The plugin does not make a site compliant**
with WCAG or any law; that depends on the whole site.

## Limits

- Not stopped: GIFs and other animated images, Lottie, custom CSS or JavaScript animations, and animations of
  other plugins.
- YouTube and Vimeo links in a normal Video element that carry `autoplay=1` play on their own: the
  player starts them, not UIkit. Remove `autoplay=1` from the link.
- Videos that play on hover stay still while motion is reduced.
- The slide change after pressing an arrow is still animated.
- The default labels of the button follow the language of the page in Brazilian Portuguese, Spanish and German, and are
  English in every other. Labels of your own in the header button are one pair for all languages: on a multilingual site,
  use the element in each language's layout.

## Script optimisers

The script is small and printed inside `<head>`, because it has to run before UIkit starts. It is marked so that
LiteSpeed Cache, Cloudflare Rocket Loader and WP Rocket leave it alone. If another tool delays it anyway, it
takes over the page when it arrives; until then the page may move.

Tested with Autoptimize, LiteSpeed Cache (delayed JavaScript), Flying Scripts, WP-Optimize and WP Super Cache, and
with Joomla's conservative and progressive caching. WP Rocket was not tested.

## Removing it

The page goes back to how YOOtheme shows it. The settings stay in YOOtheme's own theme configuration (key
`yoolab_motion` and the two header fields), where they have no effect. Motion Toggle elements placed in
layouts must be deleted by hand.

## For developers

```js
yoolabMotion.reduced();       // true while motion is reduced
yoolabMotion.set('reduced');  // or 'full'; null follows the system again
document.addEventListener('yoolab:motion', e => e.detail.reduced);
```

In CSS, `<html>` carries `data-motion="reduced"` or `data-motion="full"`, so your own animations can follow:

```css
html[data-motion="reduced"] .my-animation { animation: none; }
```

## Development

```bash
composer install
composer check               # pint, PHPStan (PHP 8.4 floor), Pest, node --test
composer mutate              # do the unit tests notice when the code is wrong? (needs Docker or pcov)
bin/build.sh all 0.0.0-dev   # zips in dist/
npm ci                       # axe-core, for the browser suite
tests/e2e/run.sh             # browser suite, the keyboard and axe-core, local only: see tests/e2e/README.md
```

`modules/motioncontrol` is shared by both CMSs; `modules/motioncontrol-wordpress` and
`modules/motioncontrol-joomla` only place the script and the header button. The runtime
(`modules/motioncontrol/assets/motion.js`) extends UIkit's components with `UIkit.mixin()` and relies on some of
their internal methods, so run the browser suite on every YOOtheme Pro update.

PHPStan reads WordPress's and Joomla's own code: `composer check` downloads Joomla's `libraries/` of both supported lines on
its first run (`bin/joomla-source.sh`, pinned by checksum). A deprecation or a notice fails the unit tests on every PHP. The
unit tests are tested too: `composer mutate` puts small faults into the code, one at a time, and fails when the tests notice
too few of them ([`tests/mutation/README.md`](tests/mutation/README.md)).

## Licence

MIT, see [`LICENSE`](LICENSE) and [`NOTICE`](NOTICE).
