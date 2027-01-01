<?php

declare(strict_types=1);

namespace MotionControl;

use YOOtheme\Builder;
use YOOtheme\Path;

// Loaded by YOOtheme inside WordPress or Joomla only.
if (!defined('ABSPATH')) {
    defined('_JEXEC') || exit;
}

return [
    'events' => [
        'theme.head' => [Listener\LoadHead::class => ['@handle', -20]],
        // After YOOtheme builds its panels (0), before it exports the customizer config (-20).
        'customizer.init' => [
            // Before the panel, which needs them.
            Listener\Translations::class => ['@handle', -9],
            Listener\CustomizerPanel::class => ['@handle', -10],
        ],
        'builder.type' => [Listener\Translations::class => '@type'],
    ],

    'extend' => [
        Builder::class => function (Builder $builder): void {
            // Without the element YOOtheme skips the button.
            Guard::run('element', static fn() => $builder->addTypePath(Path::get('./elements/*/element.php', __DIR__)));
        },
    ],
];
