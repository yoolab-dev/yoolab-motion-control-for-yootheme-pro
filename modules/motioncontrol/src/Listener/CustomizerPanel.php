<?php

declare(strict_types=1);

namespace MotionControl\Listener;

use MotionControl\Guard;
use MotionControl\Header;
use MotionControl\Settings;
use YOOtheme\Config;
use YOOtheme\Translator;

/** "Settings → Motion Control" and the header position fields. Field names are theme-config keys. */
final class CustomizerPanel
{
    public const PANEL = 'yoolab-motion';

    public function __construct(
        private readonly Config $config,
        private readonly Translator $translator,
    ) {}

    /** `customizer.init`, after YOOtheme builds its own panels. */
    public function handle(): void
    {
        Guard::run('customizer', $this->add(...));
    }

    private function add(): void
    {
        // The form shows what is in effect, also before the first save; YOOtheme exports ~theme after this event.
        // Not through `theme.defaults`: on Joomla YOOtheme skips loading its theme when `theme` is not empty.
        $this->config->set('~theme.' . Settings::KEY, Settings::form($this->config->get('~theme.' . Settings::KEY)));

        $this->config->set('customizer.sections.settings.fields.settings.items.' . self::PANEL, 'Motion Control');
        $this->config->set('customizer.panels.' . self::PANEL, ['title' => 'Motion Control', 'width' => 400, 'fields' => self::fields()]);

        foreach (['header' => false, 'mobile' => true] as $panel => $mobile) {
            $key = "customizer.panels.{$panel}.fields";
            $fields = $this->config->get($key);
            if (is_array($fields)) {
                $this->config->set($key, Header::addFields($fields, $mobile, $this->translator->trans('Motion Toggle')));
            }
        }
    }

    /** @return array<string, array<string, mixed>> */
    public static function fields(): array
    {
        $key = Settings::KEY;
        $texts = [
            'slides' => 'Slideshow and slider autoplay, slow zoom',
            'videos' => 'Background and autoplay videos',
            'parallax' => 'Parallax',
            'entrance' => 'Entrance animations',
            'scroll' => 'Smooth scrolling',
        ];

        $fields = [];
        foreach (Settings::KINDS as $kind) {
            $fields["{$key}.{$kind}"] = ['type' => 'checkbox', 'text' => $texts[$kind]];
        }
        $fields["{$key}.slides"]['label'] = 'Motion to stop';
        $fields["{$key}.scroll"]['description'] = 'Stopped for visitors whose system asks for less motion, and for anyone who presses the button. To keep one element moving, add <code>data-motion-keep="1"</code> to its Attributes field.';
        $fields["{$key}.label_pause"] = ['label' => 'Header button: pause label', 'description' => 'Label while the page moves. Choose the position in Layout → Header and Layout → Mobile, or place the Motion Toggle element in a layout. The default labels appear in the language of the page.'];
        // YOOtheme names a text field for screen readers by its label, so each of the two has its own.
        $fields["{$key}.label_play"] = ['label' => 'Header button: play label', 'description' => 'Label while the page is still.'];

        return $fields;
    }
}
