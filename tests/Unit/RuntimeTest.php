<?php

declare(strict_types=1);

use MotionControl\Runtime;
use MotionControl\Settings;

$source = (string) file_get_contents(dirname(__DIR__, 2) . '/modules/motioncontrol/assets/motion.js');

it('prints the runtime without comments and with the chosen kinds', function () use ($source) {
    $js = Runtime::script($source, Settings::fromArray(['videos' => false]));

    expect($js)->toContain("'slides parallax entrance scroll'.split")
        ->not->toContain('@stop@')->not->toContain('/*')->not->toContain('// ')->not->toContain('</');
});

it('knows the same kinds as the script and the style sheet', function () use ($source) {
    preg_match_all("/still\([^,()]+(?:\([^()]*\))?, '([a-z]+)'\)/", $source, $used);

    expect(array_values(array_unique($used[1])))->toEqualCanonicalizing(Settings::KINDS);
});
