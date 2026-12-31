<?php

declare(strict_types=1);

namespace Joomla\Plugin\System\MotionControl\Extension;

defined('_JEXEC') or exit;

use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Event\Priority;
use Joomla\Event\SubscriberInterface;
use YOOtheme\Application;

// Based on the YOOtheme Starter Plugin entry file (MIT, see NOTICE).
final class MotionControl extends CMSPlugin implements SubscriberInterface
{
    /** @return array<string, array{string, int}> */
    public static function getSubscribedEvents(): array
    {
        // YOOtheme boots on this event at Priority::HIGH. Site and administrator: the customizer runs in the latter.
        return ['onAfterInitialise' => ['onAfterInitialise', Priority::LOW]];
    }

    /** A fault or a damaged installation (an interrupted update) costs the plugin: the page moves as it does without it. */
    public function onAfterInitialise(): void
    {
        // YOOtheme Pro is not installed: stay inert.
        if (!class_exists(Application::class, false)) {
            return;
        }

        try {
            $modules = dirname(__DIR__, 2) . '/modules/';
            foreach (['motioncontrol/autoload.php', 'motioncontrol/bootstrap.php', 'motioncontrol-joomla/bootstrap.php'] as $file) {
                // Requiring a missing file ends the request; no catch would see it.
                is_file($modules . $file) || throw new \RuntimeException('Missing file: ' . $file);
            }
            require_once $modules . 'motioncontrol/autoload.php';

            // The adapter first: cut short, it stops here, before anything of the plugin is registered.
            Application::getInstance()->load($modules . 'motioncontrol-joomla/bootstrap.php')->load($modules . 'motioncontrol/bootstrap.php');
        } catch (\Throwable $e) {
            // Self-contained: no class of ours can be relied on here.
            error_log('motioncontrol ' . json_encode(['event' => 'failed', 'level' => 'error', 'where' => 'boot', 'error' => $e::class, 'message' => $e->getMessage(), 'at' => basename($e->getFile()) . ':' . $e->getLine()], JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE));
        }
    }
}
