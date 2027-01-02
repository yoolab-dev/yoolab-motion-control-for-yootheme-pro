<?php

declare(strict_types=1);

namespace MotionControl\Wordpress;

use MotionControl\Guard;
use MotionControl\Header;
use MotionControl\Locale;
use MotionControl\Settings;
use MotionControl\Texts;
use YOOtheme\Config;
use YOOtheme\Theme\Widgets\WidgetsListener;

use function YOOtheme\app;

/**
 * WordPress side of the header option. YOOtheme renders every header position with dynamic_sidebar() and
 * adds its own items (logo, search, social) in a `dynamic_sidebar_after` listener at priority 10, from the
 * public `WidgetsListener::$widgets` list. This runs at 9 and adds one more item there, so YOOtheme lays it
 * out like its own. `is_active_sidebar` makes an otherwise empty position render.
 */
final class HeaderItem
{
    public function __construct(
        private readonly Config $config,
        private readonly Locale $locale,
    ) {}

    /**
     * @param bool $active
     * @param int|string $sidebar
     */
    public function isActive($active, $sidebar): bool
    {
        return (bool) $active || Guard::run('header', fn(): bool => self::front() && $this->edges((string) $sidebar) !== [], false);
    }

    /** @param int|string $sidebar */
    public function append($sidebar): void
    {
        Guard::run('header', fn() => $this->add((string) $sidebar));
    }

    private function add(string $sidebar): void
    {
        // YOOtheme internals changed (class or property gone): show nothing rather than break the header.
        if (!self::front() || !class_exists(WidgetsListener::class) || !property_exists(WidgetsListener::class, 'widgets')) {
            return;
        }

        foreach ($this->edges($sidebar) as $edge) {
            $item = (object) [
                'id' => 'motioncontrol-toggle',
                'title' => '',
                'position' => $sidebar,
                'attrs' => ['class' => []],
                'type' => 'motioncontrol-toggle',
                'content' => Header::markup(Settings::fromArray($this->config->get('~theme.' . Settings::KEY), new Texts($this->locale->code())), (bool) $this->config->get('app.isCustomizer')),
            ];

            $listener = app(WidgetsListener::class);
            // YOOtheme names a Navigation Menu widget's type "menu".
            $listener->widgets[$sidebar] = Header::insert(
                array_values($listener->widgets[$sidebar] ?? []),
                $item,
                $edge,
                static fn(object $widget): bool => true,
                static fn(object $widget): bool => ($widget->type ?? null) === 'menu',
            );
        }
    }

    /** Same condition YOOtheme uses to register its widget listeners. */
    private static function front(): bool
    {
        return !is_admin() && !wp_doing_cron();
    }

    /** @return list<'start'|'end'> */
    private function edges(string $sidebar): array
    {
        $placements = Header::placements($this->config->get('~theme.' . Header::DESKTOP), $this->config->get('~theme.' . Header::MOBILE));

        return array_values(array_map(static fn(array $p): string => $p[1], array_filter($placements, static fn(array $p): bool => $p[0] === $sidebar)));
    }
}
