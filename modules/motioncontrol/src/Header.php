<?php

declare(strict_types=1);

namespace MotionControl;

/**
 * Native header option: "Motion Toggle" in the customizer's Layout → Header and Layout → Mobile panels,
 * with the position values YOOtheme uses for its own header items (`<position>:start|end`). CMS-neutral:
 * the CMS adapters ask where to render and get the markup from here.
 */
final class Header
{
    public const DESKTOP = 'header.motioncontrol_toggle';

    public const MOBILE = 'mobile.header.motioncontrol_toggle';

    /** @var array<string, string> label => value; the toolbar exists on desktop only */
    private const DESKTOP_POSITIONS = [
        'Hide' => '',
        'Toolbar Left Start' => 'toolbar-left:start',
        'Toolbar Left End' => 'toolbar-left:end',
        'Toolbar Right Start' => 'toolbar-right:start',
        'Toolbar Right End' => 'toolbar-right:end',
        'Navbar Start' => 'navbar:start',
        'Navbar End' => 'navbar:end',
        'Header Start' => 'header:start',
        'Header End' => 'header:end',
        'Dialog Start' => 'dialog:start',
        'Dialog End' => 'dialog:end',
    ];

    /** @var array<string, string> */
    private const MOBILE_POSITIONS = [
        'Hide' => '',
        'Navbar Start' => 'navbar-mobile:start',
        'Navbar End' => 'navbar-mobile:end',
        'Header Start' => 'header-mobile:start',
        'Header End' => 'header-mobile:end',
        'Dialog Start' => 'dialog-mobile:start',
        'Dialog End' => 'dialog-mobile:end',
    ];

    /**
     * Inserts the field into a panel's field map, after YOOtheme's social-icon fields (or at the end).
     *
     * @param array<array-key, mixed> $fields
     * @param string $name of the list for screen readers, in the administrator's language: YOOtheme translates the rest itself
     * @return array<array-key, mixed>
     */
    public static function addFields(array $fields, bool $mobile, string $name = 'Motion Toggle'): array
    {
        $key = $mobile ? self::MOBILE : self::DESKTOP;
        if (isset($fields[$key])) {
            return $fields;
        }

        $ours = [$key => [
            'label' => 'Motion Toggle',
            'description' => $mobile
                ? 'Select where the mobile header shows the button that pauses animations.'
                : 'Select where the header shows the button that pauses animations. Its labels are in Settings → Motion Control.',
            'type' => 'select',
            'options' => $mobile ? self::MOBILE_POSITIONS : self::DESKTOP_POSITIONS,
            'attrs' => ['aria-label' => $name], // YOOtheme gives a select no name for screen readers
        ] + ($mobile ? ['show' => 'mobile.breakpoint'] : [])];

        $prefix = $mobile ? 'mobile.header.social' : 'header.social';
        $after = null;
        foreach (array_keys($fields) as $i => $field) {
            if (str_starts_with((string) $field, $prefix)) {
                $after = $i;
            }
        }
        $at = $after === null ? count($fields) : $after + 1;

        return array_slice($fields, 0, $at, true) + $ours + array_slice($fields, $at, null, true);
    }

    /**
     * Every valid configured placement, desktop first.
     *
     * @return list<array{0: string, 1: 'start'|'end'}> [position, edge]
     */
    public static function placements(mixed $desktop, mixed $mobile): array
    {
        $out = [];
        foreach ([[$desktop, self::DESKTOP_POSITIONS], [$mobile, self::MOBILE_POSITIONS]] as [$value, $allowed]) {
            if (!is_string($value) || $value === '' || !in_array($value, $allowed, true)) {
                continue;
            }
            [$position, $edge] = explode(':', $value, 2);
            $out[] = [$position, $edge === 'start' ? 'start' : 'end'];
        }

        return $out;
    }

    /**
     * Places the button in a position's item list, the same way on WordPress and Joomla: "start" = after
     * the menus at the head of the list, "end" = after the widgets/modules. YOOtheme then adds its own
     * search, social and dialog items around them.
     *
     * @param list<object> $items the whole list (Joomla: every position, in order)
     * @param 'start'|'end' $edge
     * @param callable(object): bool $inPosition
     * @param callable(object): bool $isMenu
     * @return list<object>
     */
    public static function insert(array $items, object $item, string $edge, callable $inPosition, callable $isMenu): array
    {
        $at = null;
        foreach ($items as $i => $current) {
            if (!$inPosition($current)) {
                continue;
            }
            if ($edge === 'end' || $isMenu($current)) {
                $at = $i + 1;
            } else {
                $at ??= $i;
                break;
            }
        }
        // No item in the position yet: start goes in front, end at the back.
        $at ??= $edge === 'start' ? 0 : count($items);
        array_splice($items, $at, 0, [$item]);

        return $items;
    }

    /** Hidden on the site until motion.js runs; the customizer preview has no script and shows it. */
    public static function markup(Settings $settings, bool $visible): string
    {
        return sprintf('<div data-motion-toggle%s>%s</div>', $visible ? '' : ' hidden', Toggle::button($settings->labelPause, $settings->labelPlay, false));
    }
}
