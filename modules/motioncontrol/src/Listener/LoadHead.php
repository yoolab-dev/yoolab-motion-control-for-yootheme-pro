<?php

declare(strict_types=1);

namespace MotionControl\Listener;

use MotionControl\Guard;
use MotionControl\Runtime;
use MotionControl\Settings;
use YOOtheme\Config;
use YOOtheme\Metadata;

/** `theme.head`: the runtime goes inline, because a separate file could arrive after UIkit has started. */
final class LoadHead
{
    public function __construct(
        private readonly Config $config,
        private readonly Metadata $metadata,
    ) {}

    public function handle(): void
    {
        Guard::run('head', $this->load(...));
    }

    private function load(): void
    {
        $assets = dirname(__DIR__, 2) . '/assets';
        $this->metadata->set(Runtime::STYLE, ['href' => "{$assets}/motion.css", 'version' => Runtime::version("{$assets}/motion.css")]);

        // The builder preview keeps every animation, so editors see what they are editing.
        if ($this->config->get('app.isCustomizer')) {
            return;
        }

        $source = file_get_contents("{$assets}/motion.js");
        if ($source !== false) {
            $settings = Settings::fromArray($this->config->get('~theme.' . Settings::KEY));
            $this->metadata->set(Runtime::SCRIPT, Runtime::script($source, $settings), Runtime::ATTRIBUTES);
        }
    }
}
