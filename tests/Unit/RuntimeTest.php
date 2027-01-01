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

it('takes out comments and indentation, and nothing else', function () {
    $source = "/* one\n * two */\n(function () {\n  var a = 'http://x'; // why\n\n  // a whole line\n  var b = '@stop@';\n})();\n";

    expect(Runtime::script($source, new Settings(['slides', 'scroll'])))->toBe("(function () {\nvar a = 'http://x';\nvar b = 'slides scroll';\n})();");
});

it('marks the script so that optimisers leave it where it is', function () {
    expect(Runtime::ATTRIBUTES)->toBe(['id' => 'yoolab-motion', 'data-no-defer' => '1', 'data-no-optimize' => '1', 'data-cfasync' => 'false']);
});

it('names a version from the content of a file, and one for a file it cannot read', function () {
    expect(Runtime::version(__FILE__))->toBe(hash_file('crc32b', __FILE__))
        ->and(Runtime::version(__DIR__ . '/missing.css'))->toBe('0');
});
