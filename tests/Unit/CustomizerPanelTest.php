<?php

declare(strict_types=1);

use MotionControl\Header;
use MotionControl\Listener\CustomizerPanel;
use MotionControl\Settings;
use MotionControl\Tests\Support\FakeTranslator;
use YOOtheme\Config;

require_once dirname(__DIR__) . '/Support/yootheme.php';

/** @param array<string, mixed> $values */
function customizerWith(array $values): Config
{
    $config = new Config($values);
    new CustomizerPanel($config, new FakeTranslator())->handle();

    return $config;
}

it('adds its panel, the saved values completed with the defaults, and the two header fields', function () {
    $header = ['header.layout' => [], 'header.social' => []];
    $mobile = ['mobile.header.layout' => []];
    $config = customizerWith([
        '~theme.yoolab_motion' => ['videos' => false],
        'customizer.panels.header.fields' => $header,
        'customizer.panels.mobile.fields' => $mobile,
    ]);

    expect($config->values)->toBe([
        '~theme.yoolab_motion' => Settings::form(['videos' => false]),
        'customizer.panels.header.fields' => Header::addFields($header, false),
        'customizer.panels.mobile.fields' => Header::addFields($mobile, true),
        'customizer.sections.settings.fields.settings.items.yoolab-motion' => 'Motion Control',
        'customizer.panels.yoolab-motion' => ['title' => 'Motion Control', 'width' => 400, 'fields' => CustomizerPanel::fields()],
    ]);
});

it('adds its panel also when YOOtheme has no header panels', function () {
    expect(array_keys(customizerWith([])->values))->toBe([
        '~theme.yoolab_motion',
        'customizer.sections.settings.fields.settings.items.yoolab-motion',
        'customizer.panels.yoolab-motion',
    ]);
});

it('describes every field: a text beside each box, a name for the rest', function () {
    $fields = CustomizerPanel::fields();

    expect(array_map(fn(array $field): array => array_keys($field), $fields))->toBe([
        'yoolab_motion.slides' => ['type', 'text', 'label'],
        'yoolab_motion.videos' => ['type', 'text'],
        'yoolab_motion.parallax' => ['type', 'text'],
        'yoolab_motion.entrance' => ['type', 'text'],
        'yoolab_motion.scroll' => ['type', 'text', 'description'],
        'yoolab_motion.label_pause' => ['label', 'description'],
        'yoolab_motion.label_play' => ['label', 'description'],
    ])->and(array_unique(array_column($fields, 'type')))->toBe(['checkbox'])
        ->and(array_filter(array_column($fields, 'text')))->toHaveCount(5)
        ->and(array_column($fields, 'label'))->toBe(['Motion to stop', 'Header button: pause label', 'Header button: play label']); // a text field without one has no name for screen readers
});
