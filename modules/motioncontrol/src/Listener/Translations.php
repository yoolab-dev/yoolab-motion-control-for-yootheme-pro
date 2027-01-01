<?php

declare(strict_types=1);

namespace MotionControl\Listener;

use MotionControl\Guard;
use MotionControl\Texts;
use YOOtheme\Translator;

/** Adds our texts to YOOtheme's translator, so the customizer and the builder show them in the administrator's language. */
final class Translations
{
    public function __construct(private readonly Translator $translator) {}

    /** `customizer.init` */
    public function handle(): void
    {
        Guard::run('translations', function (): void {
            $file = Texts::file($this->translator->getLocale());
            // A damaged file would end YOOtheme's own loading of it with an error.
            if ($file !== null && is_array(json_decode((string) file_get_contents($file), true))) {
                $this->translator->addResource($file);
            }
        });
    }

    /**
     * `builder.type`: YOOtheme translates a label itself, but not the name we give a list for screen readers.
     *
     * @param array<string, mixed> $type
     * @return array<string, mixed>
     */
    public function type(array $type): array
    {
        return Guard::run('translations', function () use ($type): array {
            $fields = $type['fields'] ?? null;
            if (($type['name'] ?? null) === 'motioncontrol_toggle' && is_array($fields) && is_array($fields['variant'] ?? null)) {
                $fields['variant']['attrs'] = ['aria-label' => $this->translator->trans('Style')];
                $type['fields'] = $fields;
            }

            return $type;
        }, $type);
    }
}
