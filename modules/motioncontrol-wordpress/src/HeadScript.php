<?php

declare(strict_types=1);

namespace MotionControl\Wordpress;

use MotionControl\Guard;
use MotionControl\Runtime;
use YOOtheme\Metadata;

/**
 * Prints the runtime through WordPress instead of YOOtheme, whose raw <script> gives a
 * Content-Security-Policy plugin no way to add its nonce (`wp_inline_script_attributes` filter).
 */
final class HeadScript
{
    public function __construct(private readonly Metadata $metadata) {}

    public function print(): void
    {
        Guard::run('script', $this->output(...));
    }

    private function output(): void
    {
        $script = $this->metadata->get(Runtime::SCRIPT);
        if ($script === null) {
            return;
        }

        $this->metadata->del(Runtime::SCRIPT);
        $js = $script->getValue();
        if (is_string($js) && $js !== '') {
            wp_print_inline_script_tag($js, Runtime::ATTRIBUTES);
        }
    }

    /**
     * @param mixed $exclusions
     * @return array<mixed>
     */
    public function exclude($exclusions): array
    {
        return [...(is_array($exclusions) ? $exclusions : []), 'yoolab-motion'];
    }
}
