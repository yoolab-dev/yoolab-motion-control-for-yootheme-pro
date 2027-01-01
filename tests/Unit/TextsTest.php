<?php

declare(strict_types=1);

// The texts of the plugin in Brazilian Portuguese, Spanish and German: complete, and English when something is missing.

use MotionControl\Header;
use MotionControl\Listener\CustomizerPanel;
use MotionControl\Listener\Translations;
use MotionControl\Settings;
use MotionControl\Tests\Support\FakeTranslator;
use MotionControl\Texts;
use YOOtheme\Config;

require_once __DIR__ . '/../Support/yootheme.php';
require_once __DIR__ . '/../Support/language-files.php';
defined('ABSPATH') || define('ABSPATH', __DIR__); // element.php ends without a CMS

const ROOT = __DIR__ . '/../..';
const LANGUAGES = ROOT . '/modules/motioncontrol/languages';

// YOOtheme's own words: it translates them itself. CSS is the same everywhere.
const YOOTHEME_WORDS = ['Parallax', 'Style', 'Settings', 'General', 'Button', 'CSS'];

/** @return list<string> every text the plugin shows through Texts or YOOtheme's translator */
function ownTexts(): array
{
    $element = require ROOT . '/modules/motioncontrol/elements/motioncontrol_toggle/element.php';
    $tab = $element['fieldset']['default']['fields'][0];
    $header = [...Header::addFields([], false), ...Header::addFields([], true)];
    $texts = ['Motion Control', Settings::LABEL_PAUSE, Settings::LABEL_PLAY, $tab['title'], ...array_column($tab['fields'], 'label')];
    foreach ([...array_values(CustomizerPanel::fields()), ...array_values($header), ...array_filter($element['fields'], is_array(...))] as $field) {
        array_push($texts, ...array_values(array_intersect_key($field, ['label' => 1, 'text' => 1, 'description' => 1])));
    }
    array_push($texts, ...array_keys($element['fields']['variant']['options'])); // the positions of the header are YOOtheme's

    return array_values(array_diff(array_unique($texts), YOOTHEME_WORDS));
}

it('picks the language file: the exact language, another region of it, or none', function (string $locale, ?string $expected) {
    $file = Texts::file($locale);

    expect($file === null ? null : basename($file))->toBe($expected);
})->with([
    ['pt_BR', 'pt_BR.json'],
    ['pt-BR', 'pt_BR.json'],
    ['pt_PT', 'pt_BR.json'],
    ['pt', 'pt_BR.json'],
    ['es_MX', 'es_ES.json'],
    ['es-ES', 'es_ES.json'],
    ['de_DE_formal', 'de_DE.json'],
    ['de-AT', 'de_DE.json'],
    ['en_US', null],
    ['nl_NL', null],
    ['../pt', null],
    ['pt/../../pt_BR', null],
    ["pt_BR\n", null],
    ['PT', null],
    ['', null],
]);

it('has every text of ours in every language, with the same placeholders and tags', function (string $language) {
    $strings = json_decode((string) file_get_contents(LANGUAGES . "/{$language}.json"), true, flags: JSON_THROW_ON_ERROR);

    expect(array_keys($strings))->toEqualCanonicalizing(ownTexts());
    foreach ($strings as $english => $text) {
        expect(trim($text))->not->toBe('', $english)->and(placeholders($text))->toBe(placeholders($english));
    }
})->with(['pt_BR', 'es_ES', 'de_DE']);

it('prefers the exact region to another one of the same language', function (string $region, string $expected) {
    // A language of this process alone: the runs of the mutation test use one folder at the same time.
    $language = 'q' . chr(97 + intdiv(getmypid(), 26) % 26) . chr(97 + getmypid() % 26);
    $files = [];
    foreach (['BA', 'BB'] as $known) {
        $files[] = $file = LANGUAGES . "/{$language}_{$known}.json";
        file_put_contents($file, json_encode(['One' => "One ({$known})"]));
    }
    try {
        expect(basename((string) Texts::file($language . $region)))->toBe("{$language}_{$expected}.json")
            ->and((new Texts($language . $region))->get('One'))->toBe("One ({$expected})");
    } finally {
        array_map(unlink(...), $files);
    }
})->with([['_BB', 'BB'], ['-BB', 'BB'], ['_BA', 'BA'], ['_BC', 'BA'], ['', 'BA']]);

it('stays English when a language file is damaged', function (string $content) {
    // A language of this process alone: the runs of the mutation test use one folder at the same time.
    $language = 'q' . chr(97 + intdiv(getmypid(), 26) % 26) . chr(97 + getmypid() % 26) . '_AA';
    $file = LANGUAGES . "/{$language}.json";
    file_put_contents($file, $content);
    try {
        expect((new Texts($language))->get('%s, 100', 'x'))->toBe('x, 100');
        // YOOtheme would end with an error on a file that is no list of texts.
        $translator = new FakeTranslator($language);
        (new Translations($translator))->handle();
        expect($translator->files)->toBe(is_array(json_decode($content, true)) ? ["{$language}.json"] : []);
    } finally {
        unlink($file);
    }
})->with(['empty' => [''], 'cut short' => ['{"%s, 100": "x'], 'no map' => ['7'], 'not a text' => ['{"%s, 100": ["x"]}']]);

it('ships every WordPress text in every language, in the file WordPress reads', function (string $locale) {
    $texts = wordpressTexts(
        ROOT . '/build/wordpress/yoolab-motion-control-for-yootheme-pro.php',
        ...(glob(ROOT . '/modules/motioncontrol-wordpress/src/*.php') ?: []),
    );
    $file = ROOT . "/build/wordpress/languages/yoolab-motion-control-for-yootheme-pro-{$locale}";
    $strings = poTexts("{$file}.po");

    expect(array_keys($strings))->toEqualCanonicalizing($texts);
    foreach ($strings as $english => $text) {
        expect(trim($text))->not->toBe('', $english)->and(placeholders($text))->toBe(placeholders($english));
    }
    $built = moTexts("{$file}.mo");
    ksort($built);
    ksort($strings);
    expect($built)->toBe($strings); // msgfmt ran after the last change
})->with(['pt_BR', 'es_ES', 'de_DE']);

it('names every Joomla text in every language', function (string $tag, string $file) {
    $english = iniTexts(ROOT . "/build/joomla/language/en-GB/{$file}");
    $texts = iniTexts(ROOT . "/build/joomla/language/{$tag}/{$file}");

    expect($english)->not->toBe([])->and(array_keys($texts))->toBe(array_keys($english));
    foreach ($texts as $key => $text) {
        expect(trim($text))->not->toBe('', $key)->and(placeholders($text))->toBe(placeholders($english[$key]));
    }
})->with(['pt-BR', 'es-ES', 'de-DE'])->with(['plg_system_motioncontrol.ini', 'plg_system_motioncontrol.sys.ini']);

it('uses in Joomla only names the language files have, and has none in vain', function () {
    $options = iniTexts(ROOT . '/build/joomla/language/en-GB/plg_system_motioncontrol.ini');
    $installer = iniTexts(ROOT . '/build/joomla/language/en-GB/plg_system_motioncontrol.sys.ini');
    $source = '';
    foreach (['motioncontrol.xml', 'script.php', 'services/provider.php'] as $file) {
        $source .= file_get_contents(ROOT . "/build/joomla/{$file}");
    }
    preg_match_all('/PLG_SYSTEM_MOTIONCONTROL_\w+/', $source, $used);
    expect(array_keys($options + $installer))->toEqualCanonicalizing(array_values(array_unique($used[0])));

    // The installer has each English text a second time, for a package whose language files are missing.
    preg_match_all("/text\\('(\\w+)', '([^']+)'/", (string) file_get_contents(ROOT . '/build/joomla/script.php'), $own);
    expect($own[1])->toHaveCount(4)->and(array_intersect_key($installer, array_flip($own[1])))->toEqual(array_combine($own[1], $own[2]));
});

it('gives the customizer our texts in its language, and nothing in a language we do not have', function (string $locale, array $files) {
    $translator = new FakeTranslator($locale);
    (new Translations($translator))->handle();

    expect($translator->files)->toBe($files);
})->with([['pt_BR', ['pt_BR.json']], ['es_MX', ['es_ES.json']], ['de_DE', ['de_DE.json']], ['en_US', []]]);

it('names the list in the header for screen readers in the customizer\'s language', function () {
    $config = new Config(['customizer.panels.header.fields' => []]);
    $translator = new FakeTranslator('de_DE');
    (new Translations($translator))->handle();
    (new CustomizerPanel($config, $translator))->handle();

    expect($config->values['customizer.panels.header.fields'])->toBe(Header::addFields([], false, 'Pause-Button'));
});

it('names the style list of our element for screen readers, and touches no other element', function () {
    $translator = new class implements YOOtheme\Translator {
        public function getLocale(): string
        {
            return 'pt_BR';
        }

        public function addResource(mixed $resource, ?string $locale = null): static
        {
            return $this;
        }

        public function trans(string $id, array $parameters = [], ?string $locale = null): string
        {
            return "[{$id}]";
        }
    };
    $type = ['name' => 'motioncontrol_toggle', 'fields' => ['variant' => ['label' => 'Style', 'attrs' => ['aria-label' => 'Style']]]];
    $named = $type;
    $named['fields']['variant']['attrs']['aria-label'] = '[Style]';
    $other = ['name' => 'button'] + $type;
    $listener = new Translations($translator);

    expect($listener->type($type))->toBe($named)->and($listener->type($other))->toBe($other)->and($listener->type(['name' => 'motioncontrol_toggle']))->toBe(['name' => 'motioncontrol_toggle']);
});

it('shows the default labels in the language of the page, and the owner\'s own as they are', function (mixed $saved, string $pause, string $play) {
    $settings = Settings::fromArray($saved, new Texts('es_ES'));

    expect([$settings->labelPause, $settings->labelPlay])->toBe([$pause, $play]);
})->with([
    'nothing saved' => [null, 'Pausar animaciones', 'Reproducir animaciones'],
    'the English defaults, saved with the form' => [['label_pause' => 'Pause animations', 'label_play' => ' Play animations '], 'Pausar animaciones', 'Reproducir animaciones'],
    'an own label' => [['label_pause' => 'Stop!', 'label_play' => ''], 'Stop!', 'Reproducir animaciones'],
]);
