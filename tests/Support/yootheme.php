<?php

/*
 * Test doubles for the YOOtheme Pro services the core talks to: the configuration, the page's metadata and the translator. Unit tests run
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

    interface Translator
    {
        public function getLocale(): string;

        public function addResource(mixed $resource, ?string $locale = null): static;

        /** @param array<string, string> $parameters */
        public function trans(string $id, array $parameters = [], ?string $locale = null): string;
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

    /** YOOtheme's translator: reads a file like YOOtheme, and ends with an error on one that is no list of texts. */
    final class FakeTranslator implements \YOOtheme\Translator
    {
        /** @var list<string> */
        public array $files = [];

        /** @var array<string, string> */
        private array $strings = [];

        public function __construct(private readonly string $locale = 'en_US') {}

        public function getLocale(): string
        {
            return $this->locale;
        }

        public function addResource(mixed $resource, ?string $locale = null): static
        {
            $this->files[] = basename((string) $resource);
            $this->strings = array_replace($this->strings, json_decode((string) file_get_contents($resource), true));

            return $this;
        }

        public function trans(string $id, array $parameters = [], ?string $locale = null): string
        {
            return strtr($this->strings[$id] ?? $id, $parameters);
        }
    }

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
