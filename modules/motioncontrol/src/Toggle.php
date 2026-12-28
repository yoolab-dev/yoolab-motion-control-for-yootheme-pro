<?php

declare(strict_types=1);

namespace MotionControl;

/**
 * The pause button, shared by the builder element and the header option. The label says what a press
 * does; motion.js swaps it, and motion.css swaps the icon.
 */
final class Toggle
{
    private const ICONS = '<svg class="motioncontrol-toggle__pause" width="16" height="16" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path d="M3 2h4v12H3zM9 2h4v12H9z"/></svg>'
        . '<svg class="motioncontrol-toggle__play" width="16" height="16" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path d="M4 2l10 6-10 6z"/></svg>';

    public static function button(string $pause, string $play, bool $withText): string
    {
        $pause = self::e($pause);

        return sprintf(
            '<button type="button" class="%s motioncontrol-toggle" data-pause="%s" data-play="%s"%s>%s%s</button>',
            $withText ? 'uk-button uk-button-default' : 'uk-icon-button',
            $pause,
            self::e($play),
            $withText ? '' : sprintf(' aria-label="%1$s" title="%1$s"', $pause),
            self::ICONS,
            $withText ? "<span data-motion-label>{$pause}</span>" : '',
        );
    }

    /** A usable text, or the default when it is empty or not a string. */
    public static function text(mixed $value, string $default): string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : $default;
    }

    private static function e(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
