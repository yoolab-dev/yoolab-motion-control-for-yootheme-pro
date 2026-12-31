<?php

declare(strict_types=1);

use MotionControl\Header;
use MotionControl\Settings;

function item(string $id, string $position = 'navbar', bool $menu = false): object
{
    return (object) ['id' => $id, 'position' => $position, 'menu' => $menu];
}

/** @param list<object> $items */
function place(array $items, string $edge, string $position = 'navbar'): string
{
    $out = Header::insert($items, item('ours', $position), $edge, fn(object $i) => $i->position === $position, fn(object $i) => $i->menu);

    return implode(' ', array_column($out, 'id'));
}

it('accepts only the positions it offers', function (mixed $desktop, mixed $mobile, array $expected) {
    expect(Header::placements($desktop, $mobile))->toBe($expected);
})->with([
    'nothing saved' => [null, null, []],
    'hidden' => ['', '', []],
    'both' => ['navbar:end', 'dialog-mobile:start', [['navbar', 'end'], ['dialog-mobile', 'start']]],
    'a mobile position in the desktop field' => ['navbar-mobile:end', null, []],
    'unknown edge' => ['navbar:middle', null, []],
    'junk' => [['navbar:end'], 7, []],
]);

it('goes after the menu at the start and after everything at the end', function () {
    $items = [item('menu', menu: true), item('widget'), item('other', 'header')];

    expect(place($items, 'start'))->toBe('menu ours widget other')
        ->and(place($items, 'end'))->toBe('menu widget ours other')
        ->and(place([], 'start'))->toBe('ours')
        ->and(place([item('other', 'header')], 'end'))->toBe('other ours');
});

it('adds its field once, after the social icons', function () {
    $fields = ['header.layout' => [], 'header.social' => [], 'header.social_gap' => [], 'header.last' => []];
    $once = Header::addFields($fields, false);

    expect(array_keys($once))->toBe(['header.layout', 'header.social', 'header.social_gap', Header::DESKTOP, 'header.last'])
        ->and(Header::addFields($once, false))->toBe($once)
        ->and(array_key_last(Header::addFields(['a' => []], true)))->toBe(Header::MOBILE);
});

it('escapes the labels and starts hidden on the site', function () {
    $settings = Settings::fromArray(['label_pause' => '"><script>x</script>']);

    expect(Header::markup($settings, false))->toStartWith('<div data-motion-toggle hidden>')->not->toContain('<script>')
        ->and(Header::markup($settings, true))->toStartWith('<div data-motion-toggle>');
});

it('offers every position YOOtheme has in that header, start and end, and accepts each one it offers', function (bool $mobile, array $positions) {
    $field = Header::addFields([], $mobile)[$mobile ? Header::MOBILE : Header::DESKTOP];
    $edges = [];
    foreach ($positions as $position) {
        array_push($edges, [$position, 'start'], [$position, 'end']);
    }

    expect($field['type'])->toBe('select')
        ->and(array_values($field['options']))->toBe(['', ...array_map(fn(array $edge): string => implode(':', $edge), $edges)])
        ->and(array_key_first($field['options']))->toBe('Hide');
    foreach (array_filter($field['options']) as $label => $value) {
        [$position, $edge] = explode(':', $value);
        expect($mobile ? Header::placements(null, $value) : Header::placements($value, null))->toBe([[$position, $edge]])
            ->and($label)->toBe(ucwords(str_replace(['-mobile', '-'], ['', ' '], $position)) . ' ' . ucfirst($edge));
    }
})->with([
    'desktop' => [false, ['toolbar-left', 'toolbar-right', 'navbar', 'header', 'dialog']],
    'mobile' => [true, ['navbar-mobile', 'header-mobile', 'dialog-mobile']],
]);

it('shows the mobile field only when the site has a mobile header', function () {
    expect(Header::addFields([], true)[Header::MOBILE]['show'])->toBe('mobile.breakpoint')
        ->and(Header::addFields([], false)[Header::DESKTOP])->not->toHaveKey('show');
});

it('says in each field where the button appears', function () {
    expect(Header::addFields([], false)[Header::DESKTOP])->toMatchArray(['label' => 'Motion Toggle', 'description' => 'Select where the header shows the button that pauses animations. Its labels are in Settings → Motion Control.'])
        ->and(Header::addFields([], true)[Header::MOBILE])->toMatchArray(['label' => 'Motion Toggle', 'description' => 'Select where the mobile header shows the button that pauses animations.']);
});

it('keeps what YOOtheme had in the panel, also under a numeric key', function () {
    $fields = [['a'], 'header.social' => ['b'], 'last' => ['c']];
    $with = Header::addFields($fields, false);

    expect(array_diff_key($with, [Header::DESKTOP => 1]))->toBe($fields);
});

it('gives each list a name for screen readers, which YOOtheme does not', function () {
    defined('ABSPATH') || define('ABSPATH', '/');
    $element = require dirname(__DIR__, 2) . '/modules/motioncontrol/elements/motioncontrol_toggle/element.php';

    expect(Header::addFields([], false)[Header::DESKTOP]['attrs'])->toBe(['aria-label' => 'Motion Toggle'])
        ->and(Header::addFields([], true)[Header::MOBILE]['attrs'])->toBe(['aria-label' => 'Motion Toggle'])
        ->and($element['fields']['variant']['attrs'])->toBe(['aria-label' => $element['fields']['variant']['label']]);
});

it('finds the menu of its own position among the items of others (Joomla hands over the modules of every position)', function () {
    $menu = item('menu', menu: true);
    $widget = item('widget');
    $other = item('other', 'header');

    expect(place([$other, $menu, $widget], 'start'))->toBe('other menu ours widget')
        ->and(place([$menu, $other, $widget], 'start'))->toBe('menu ours other widget')
        ->and(place([$widget, $menu], 'start'))->toBe('ours widget menu')
        ->and(place([$other, item('last', 'header')], 'start'))->toBe('ours other last')
        ->and(place([$widget, $other, $menu, item('last', 'header')], 'end'))->toBe('widget other menu ours last');
});

it('leaves a field alone that is already there, and the order and keys of all others', function () {
    $fields = ['header.social' => [], 'z' => [], Header::DESKTOP => ['label' => 'Mine']];
    expect(Header::addFields($fields, false))->toBe($fields);

    $with = Header::addFields([3 => ['a'], 'header.social' => [], 5 => ['b'], 7 => ['c']], false);
    expect(array_keys($with))->toBe([3, 'header.social', Header::DESKTOP, 5, 7]);
});

it('is an icon button in the header, with the labels of the owner', function () {
    expect(Header::markup(new Settings(labelPause: 'Stop', labelPlay: 'Go'), true))
        ->toContain('class="uk-icon-button motioncontrol-toggle" data-pause="Stop" data-play="Go" aria-label="Stop"');
});
