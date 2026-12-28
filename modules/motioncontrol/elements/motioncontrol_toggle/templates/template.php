<?php

/**
 * @var array<string, mixed> $props
 * @var array<string, mixed> $attrs
 * @var YOOtheme\View        $this
 */

use MotionControl\Settings;
use MotionControl\Toggle;

use function YOOtheme\app;

// Loaded by YOOtheme inside WordPress or Joomla only.
if (!defined('ABSPATH')) {
    defined('_JEXEC') || exit;
}

// Variables below are local to YOOtheme's View::render() scope, not globals.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

// Hidden until motion.js runs: without JavaScript the button could not work. The builder always shows it.
$el = $this->el('div', [
    'data-motion-toggle' => true,
    'hidden' => !app(YOOtheme\Config::class)->get('app.isCustomizer'),
]);

$button = Toggle::button(
    Toggle::text($props['label_pause'] ?? null, Settings::LABEL_PAUSE),
    Toggle::text($props['label_play'] ?? null, Settings::LABEL_PLAY),
    ($props['variant'] ?? 'button') !== 'icon',
);

// YOOtheme's element builder escapes attributes; Toggle::button() escapes every value.
echo $el($props, $attrs, $button); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
