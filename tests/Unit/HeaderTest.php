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
