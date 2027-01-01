<?php

/**
 * @var array<string, mixed> $props
 * @var array<string, mixed> $attrs
 * @var YOOtheme\View        $this
 */

use MotionControl\Guard;
use MotionControl\Locale;
use MotionControl\Settings;
use MotionControl\Texts;
use MotionControl\Toggle;

use function YOOtheme\app;

// Loaded by YOOtheme inside WordPress or Joomla only.
if (!defined('ABSPATH')) {
    defined('_JEXEC') || exit;
}

// After a fault the page goes on without the button.
// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- YOOtheme's element builder escapes attributes; Toggle::button() escapes every value.
echo Guard::run('toggle', function () use ($props, $attrs): string {
    // Hidden until motion.js runs: without JavaScript the button could not work. The builder always shows it.
    $el = $this->el('div', [
        'data-motion-toggle' => true,
        'hidden' => !app(YOOtheme\Config::class)->get('app.isCustomizer'),
    ]);

    $texts = new Texts(app(Locale::class)->code());

    return (string) $el($props, $attrs, Toggle::button(
        $texts->label($props['label_pause'] ?? null, Settings::LABEL_PAUSE),
        $texts->label($props['label_play'] ?? null, Settings::LABEL_PLAY),
        ($props['variant'] ?? 'button') !== 'icon',
    ));
}, '');

// end
