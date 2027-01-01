<?php

declare(strict_types=1);

namespace MotionControl\Joomla;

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
        // Header option: before YOOtheme's own LoadModules (-10); Joomla actions run higher first.
        'onAfterCleanModuleList' => [HeaderModules::class => ['@handle', 0]],
    ],
];
