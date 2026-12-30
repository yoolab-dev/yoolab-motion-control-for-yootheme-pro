<?php

declare(strict_types=1);

defined('_JEXEC') or exit;

use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use Joomla\Event\DispatcherInterface;
use Joomla\Plugin\System\MotionControl\Extension\MotionControl;

return new class () implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->set(PluginInterface::class, function (Container $container): PluginInterface {
            $dispatcher = $container->get(DispatcherInterface::class);
            $config = (array) PluginHelper::getPlugin('system', 'motioncontrol');
            try {
                $plugin = new MotionControl($dispatcher, $config);
            } catch (\Throwable $e) { // its file is missing or cut short: the site goes on without the plugin
                error_log('motioncontrol ' . json_encode(['event' => 'failed', 'level' => 'error', 'where' => 'boot', 'error' => $e::class, 'message' => $e->getMessage(), 'at' => basename($e->getFile()) . ':' . $e->getLine()], JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE));
                $plugin = new class ($dispatcher, $config) extends CMSPlugin {};
            }
            $plugin->setApplication(Factory::getApplication());

            return $plugin;
        });
    }
};
