<?php

declare(strict_types=1);

namespace MotionControl\Wordpress;

use MotionControl\Locale;

// Loaded by YOOtheme inside WordPress or Joomla only.
if (!defined('ABSPATH')) {
    defined('_JEXEC') || exit;
}

return [
    'services' => [
        Locale::class => PageLocale::class,
    ],

    'actions' => [
        // Inline script with WordPress's CSP nonce hooks (see HeadScript).
        'wp_head' => [HeadScript::class => ['@print', 9]],
        // Header option: before YOOtheme's own dynamic_sidebar_after listener (10).
        'dynamic_sidebar_after' => [HeaderItem::class => ['@append', 9]],
    ],

    'filters' => [
        'is_active_sidebar' => [HeaderItem::class => ['@isActive', 10, 2]],
        // WP Rocket's "Delay JavaScript execution" skips scripts that contain one of these texts.
        'rocket_delay_js_exclusions' => [HeadScript::class => ['@exclude']],
    ],
];
