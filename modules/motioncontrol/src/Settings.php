<?php

declare(strict_types=1);

namespace MotionControl;

/**
 * The owner's choices, read from YOOtheme's theme config (key `yoolab_motion`). Every value is validated
 * here: the config is edited in the customizer and may hold anything.
 */
final readonly class Settings
{
    public const KEY = 'yoolab_motion';

    public const LABEL_PAUSE = 'Pause animations';
    public const LABEL_PLAY = 'Play animations';

    /** Kinds of motion the runtime knows (motion.js, motion.css). */
    public const KINDS = ['slides', 'videos', 'parallax', 'entrance', 'scroll'];

    /** @param list<string> $stop the kinds to stop, a subset of KINDS */
    public function __construct(
        public array $stop = self::KINDS,
        public string $labelPause = self::LABEL_PAUSE,
        public string $labelPlay = self::LABEL_PLAY,
    ) {}

    /**
     * The saved values completed with the defaults, for the customizer form.
     *
     * @return array<array-key, mixed>
     */
    public static function form(mixed $saved): array
    {
        return (is_array($saved) ? $saved : []) + array_fill_keys(self::KINDS, true) + ['label_pause' => self::LABEL_PAUSE, 'label_play' => self::LABEL_PLAY];
    }

    /** @param Texts|null $texts gives the default labels in the language of the page; null: English */
    public static function fromArray(mixed $raw, ?Texts $texts = null): self
    {
        $raw = is_array($raw) ? $raw : [];
        $texts ??= new Texts('');

        return new self(
            array_values(array_filter(self::KINDS, static fn(string $kind): bool => filter_var($raw[$kind] ?? true, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) ?? true)),
            $texts->label($raw['label_pause'] ?? null, self::LABEL_PAUSE),
            $texts->label($raw['label_play'] ?? null, self::LABEL_PLAY),
        );
    }
}
