<?php

declare(strict_types=1);

use MotionControl\Listener\LoadHead;
use MotionControl\Runtime;
use MotionControl\Settings;
use MotionControl\Tests\Support\FakeMetadata;
use YOOtheme\Config;

require_once dirname(__DIR__) . '/Support/yootheme.php';

/** @return array<string, array{mixed, array<string, mixed>}> */
function headWith(array $config): array
{
    $metadata = new FakeMetadata();
    new LoadHead(new Config($config), $metadata)->handle();

    return $metadata->entries;
}

$assets = dirname(__DIR__, 2) . '/modules/motioncontrol/assets';

it('puts the style sheet and the script into the page, with the kinds the owner chose', function () use ($assets) {
    $settings = ['videos' => false];

    expect(headWith(['~theme.' . Settings::KEY => $settings]))->toBe([
        Runtime::STYLE => [['href' => "{$assets}/motion.css", 'version' => hash_file('crc32b', "{$assets}/motion.css")], []],
        Runtime::SCRIPT => [Runtime::script((string) file_get_contents("{$assets}/motion.js"), Settings::fromArray($settings)), Runtime::ATTRIBUTES],
    ]);
});

it('leaves the script out of the builder preview, so editors see the animations', function () {
    expect(array_keys(headWith(['app.isCustomizer' => true])))->toBe([Runtime::STYLE]);
});
