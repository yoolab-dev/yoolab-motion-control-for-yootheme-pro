<?php

declare(strict_types=1);

// Loaded by YOOtheme inside WordPress or Joomla only.
if (!defined('ABSPATH')) {
    defined('_JEXEC') || exit;
}

return [
    'name' => 'motioncontrol_toggle',
    'title' => 'Motion Toggle',
    'group' => 'yoolab',
    'icon' => '${url:images/icon.svg}',
    'iconSmall' => '${url:images/iconSmall.svg}',
    'element' => true,
    'width' => 500,
    'defaults' => [
        'variant' => 'button',
        'label_pause' => 'Pause animations',
        'label_play' => 'Play animations',
        'margin_top' => 'default',
        'margin_bottom' => 'default',
    ],
    'placeholder' => [],
    'templates' => [
        'render' => __DIR__ . '/templates/template.php',
        'content' => __DIR__ . '/templates/content.php',
    ],
    'fields' => [
        'variant' => [
            'label' => 'Style',
            'type' => 'select',
            'options' => ['Button with text' => 'button', 'Icon only' => 'icon'],
            'attrs' => ['aria-label' => 'Style'], // YOOtheme gives a select no name for screen readers
        ],
        'label_pause' => ['label' => 'Pause label', 'description' => 'Shown while the page moves. Screen readers get it in both styles. The default labels appear in the language of the page.'],
        'label_play' => ['label' => 'Play label', 'description' => 'Shown while the page is still.'],
        'position' => '${builder.position}',
        'position_left' => '${builder.position_left}',
        'position_right' => '${builder.position_right}',
        'position_top' => '${builder.position_top}',
        'position_bottom' => '${builder.position_bottom}',
        'position_z_index' => '${builder.position_z_index}',
        'margin_top' => '${builder.margin_top}',
        'margin_bottom' => '${builder.margin_bottom}',
        'text_align' => '${builder.text_align}',
        'text_align_breakpoint' => '${builder.text_align_breakpoint}',
        'text_align_fallback' => '${builder.text_align_fallback}',
        'visibility' => '${builder.visibility}',
        'name' => '${builder.name}',
        'status' => '${builder.status}',
        'source' => '${builder.source}',
        'id' => '${builder.id}',
        'class' => '${builder.cls}',
        'attributes' => '${builder.attrs}',
        'transform' => '${builder.transform}',
        'css' => ['label' => 'CSS', 'type' => 'editor', 'editor' => 'code', 'mode' => 'css', 'attrs' => ['debounce' => 500, 'hints' => ['.el-element']]],
    ],
    'fieldset' => [
        'default' => [
            'type' => 'tabs',
            'fields' => [
                [
                    'title' => 'Settings',
                    'fields' => [
                        ['label' => 'Button', 'type' => 'group', 'divider' => true, 'fields' => ['variant', 'label_pause', 'label_play']],
                        ['label' => 'General', 'type' => 'group', 'fields' => [
                            'position', 'position_left', 'position_right', 'position_top', 'position_bottom', 'position_z_index',
                            'margin_top', 'margin_bottom', 'text_align', 'text_align_breakpoint', 'text_align_fallback', 'visibility',
                        ]],
                    ],
                ],
                '${builder.advanced}',
            ],
        ],
    ],
];
