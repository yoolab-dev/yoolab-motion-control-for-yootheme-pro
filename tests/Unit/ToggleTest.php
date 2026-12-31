<?php

declare(strict_types=1);

use MotionControl\Toggle;

const PAUSE_ICON = '<svg class="motioncontrol-toggle__pause" width="16" height="16" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path d="M3 2h4v12H3zM9 2h4v12H9z"/></svg>';
const PLAY_ICON = '<svg class="motioncontrol-toggle__play" width="16" height="16" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path d="M4 2l10 6-10 6z"/></svg>';

it('is a button named by its text', function () {
    expect(Toggle::button('Pause', 'Play', true))->toBe(
        '<button type="button" class="uk-button uk-button-default motioncontrol-toggle" data-pause="Pause" data-play="Play">'
        . PAUSE_ICON . PLAY_ICON . '<span data-motion-label>Pause</span></button>',
    );
});

it('is a button with an icon and a name for screen readers', function () {
    expect(Toggle::button('Pause', 'Play', false))->toBe(
        '<button type="button" class="uk-icon-button motioncontrol-toggle" data-pause="Pause" data-play="Play" aria-label="Pause" title="Pause">'
        . PAUSE_ICON . PLAY_ICON . '</button>',
    );
});

it('escapes both labels everywhere, and shows broken UTF-8 as a mark instead of losing the label', function (bool $withText) {
    $html = Toggle::button('"><b>\'', "a\xffb", $withText);

    expect($html)->toContain('data-pause="&quot;&gt;&lt;b&gt;&#039;"')->toContain('data-play="a' . "\u{FFFD}" . 'b"')
        ->not->toContain('<b>')
        ->and(substr_count($html, '&lt;b&gt;'))->toBe($withText ? 2 : 3);
})->with([true, false]);

it('uses a text without the spaces around it, or the default', function (mixed $value, string $text) {
    expect(Toggle::text($value, 'Default'))->toBe($text);
})->with([[' Stop ', 'Stop'], ['0', '0'], ['', 'Default'], [" \n", 'Default'], [null, 'Default'], [7, 'Default'], [['Stop'], 'Default']]);
