<?php

/*
 * Test doubles for the YOOtheme Pro services the core talks to: the configuration and the page's metadata. Unit tests run
 * without YOOtheme; these keep only the behaviour the core relies on. Here and not in a test file, because a mutation run
 * loads each test file alone.
 */

declare(strict_types=1);

namespace YOOtheme\View {
    final class MetadataObject {}
}

namespace YOOtheme {
    /** Values under the full key, in $values. */
    final class Config
    {
        /** @param array<string, mixed> $values */
        public function __construct(public array $values = []) {}

        public function get(string $key, mixed $default = null): mixed
        {
            return $this->values[$key] ?? $default;
        }

        public function set(string $key, mixed $value): static
        {
            $this->values[$key] = $value;

            return $this;
        }
    }

    interface Metadata
    {
        /** @param array<string, mixed> $attributes */
        public function set(string $name, mixed $value, array $attributes = []): View\MetadataObject;
    }
}

namespace MotionControl\Tests\Support {
    use YOOtheme\Metadata;
    use YOOtheme\View\MetadataObject;

    /** What was put into the page's head: name => [value, attributes]. */
    final class FakeMetadata implements Metadata
    {
        /** @var array<string, array{mixed, array<string, mixed>}> */
        public array $entries = [];

        public function set(string $name, mixed $value, array $attributes = []): MetadataObject
        {
            $this->entries[$name] = [$value, $attributes];

            return new MetadataObject();
        }
    }
}
