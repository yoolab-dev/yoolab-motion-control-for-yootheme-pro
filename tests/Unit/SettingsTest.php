<?php

declare(strict_types=1);

use MotionControl\Listener\CustomizerPanel;
use MotionControl\Settings;

it('stops every kind of motion until the owner says otherwise', function (mixed $raw) {
    expect(Settings::fromArray($raw)->stop)->toBe(Settings::KINDS);
})->with([[null], ['junk'], [[]], [Settings::form(null)], [['slides' => 'not a boolean']]]);

it('drops only the kinds that were switched off', function (mixed $off) {
    expect(Settings::fromArray(['videos' => $off])->stop)->toBe(['slides', 'parallax', 'entrance', 'scroll']);
})->with([false, 'false', '0', 0, '']);

it('never lets an unknown kind through', function () {
    expect(Settings::fromArray(['"];alert(1)//' => true])->stop)->toBe(Settings::KINDS);
});

it('falls back to the default labels when they are empty or not text', function () {
    $settings = Settings::fromArray(['label_pause' => '  ', 'label_play' => ['x']]);

    expect($settings->labelPause)->toBe(Settings::LABEL_PAUSE)->and($settings->labelPlay)->toBe(Settings::LABEL_PLAY);
});

it('stores every panel field under a key that Settings reads', function () {
    $keys = array_map(fn(string $k) => Settings::KEY . '.' . $k, array_keys(Settings::form(null)));

    expect(array_keys(CustomizerPanel::fields()))->toEqualCanonicalizing($keys);
});

it('shows the defaults in the form and keeps what was saved', function () {
    expect(Settings::form(null))->toBe(['slides' => true, 'videos' => true, 'parallax' => true, 'entrance' => true, 'scroll' => true,
        'label_pause' => Settings::LABEL_PAUSE, 'label_play' => Settings::LABEL_PLAY])
        ->and(Settings::form(['videos' => false, 'label_play' => 'Tocar']))->toMatchArray(['slides' => true, 'videos' => false, 'label_play' => 'Tocar']);
});

it('takes the labels of the owner', function () {
    $settings = Settings::fromArray(['label_pause' => ' Stop ', 'label_play' => 'Go']);

    expect([$settings->labelPause, $settings->labelPlay])->toBe(['Stop', 'Go']);
});

it('knows five kinds of motion', function () {
    expect(Settings::KINDS)->toBe(['slides', 'videos', 'parallax', 'entrance', 'scroll']);
});
