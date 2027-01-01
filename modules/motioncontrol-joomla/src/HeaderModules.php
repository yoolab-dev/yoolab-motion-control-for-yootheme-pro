<?php

declare(strict_types=1);

namespace MotionControl\Joomla;

use Joomla\CMS\Document\Document;
use Joomla\CMS\Document\HtmlDocument;
use MotionControl\Guard;
use MotionControl\Header;
use MotionControl\Locale;
use MotionControl\Settings;
use MotionControl\Texts;
use YOOtheme\Config;

/**
 * Joomla side of the header option. YOOtheme adds its own header items as `mod_custom` objects in
 * `onAfterCleanModuleList` at priority -10, then fills in type, attrs and config for every module. This
 * runs earlier and adds one more, so YOOtheme lays it out like its own and countModules() sees the
 * position as used.
 */
final class HeaderModules
{
    public function __construct(
        private readonly Config $config,
        private readonly Locale $locale,
        private readonly ?Document $document = null,
    ) {}

    /** @param object $event Joomla\CMS\Event\Module\AfterCleanModuleListEvent */
    public function handle($event): void
    {
        Guard::run('header', fn() => $this->add($event));
    }

    private function add(object $event): void
    {
        // Same guard as YOOtheme's LoadModules: it only lays out modules for HTML pages.
        if ($this->config->get('app.isAdmin') || !$this->config->get('theme.active') || !$this->document instanceof HtmlDocument
            || !method_exists($event, 'getModules') || !method_exists($event, 'setArgument')) {
            return;
        }

        $placements = Header::placements($this->config->get('~theme.' . Header::DESKTOP), $this->config->get('~theme.' . Header::MOBILE));
        if ($placements === []) {
            return;
        }

        $modules = $event->getModules();
        if (!is_array($modules)) {
            return;
        }
        $modules = array_values(array_filter($modules, is_object(...)));
        $content = Header::markup(Settings::fromArray($this->config->get('~theme.' . Settings::KEY), new Texts($this->locale->code())), (bool) $this->config->get('app.isCustomizer'));

        foreach ($placements as $i => [$position, $edge]) {
            $module = (object) [
                'id' => 'motioncontrol-toggle-' . $i,
                'name' => 'motioncontrol-toggle-' . $i, // ModuleHelper::getModule() requires a name
                'title' => '',
                'showtitle' => 0,
                'module' => 'mod_custom',
                'position' => $position,
                'content' => $content,
                'type' => 'motioncontrol-toggle',
                'params' => json_encode(['layout' => 'blank']),
            ];
            $modules = Header::insert(
                $modules,
                $module,
                $edge,
                static fn(object $m): bool => ($m->position ?? null) === $position,
                static fn(object $m): bool => ($m->module ?? null) === 'mod_menu',
            );
        }

        $event->setArgument('modules', $modules);
    }
}
