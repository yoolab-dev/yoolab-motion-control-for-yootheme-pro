<?php
/**
 * Plugin Name: Yoolab Motion Control for YOOtheme Pro
 * Plugin URI: https://github.com/yoolab-dev/yoolab-motion-control-for-yootheme-pro
 * Description: Pauses autoplay, parallax, background videos and entrance animations for visitors who ask for less motion, and gives everyone a pause button. Not affiliated with YOOtheme GmbH.
 * Version: {{VERSION}}
 * Author: Yoolab
 * Author URI: https://yoolab.dev
 * License: MIT
 * License URI: https://opensource.org/license/mit
 * Text Domain: yoolab-motion-control-for-yootheme-pro
 * Domain Path: /languages
 * Requires at least: 7.2
 * Requires PHP: 8.4
 * Update URI: https://github.com/yoolab-dev/yoolab-motion-control-for-yootheme-pro
 */

defined('ABSPATH') || exit();

// WordPress reads the .mo file of the exact language only: German (formal), Mexican Spanish and the like get ours.
add_filter('load_textdomain_mofile', static function ($file, $domain) {
    if ($domain !== 'yoolab-motion-control-for-yootheme-pro' || !is_string($file) || is_file($file) || preg_match('/-(de|es|pt)_\w+\.mo$/D', $file, $language) !== 1) {
        return $file;
    }

    return __DIR__ . '/languages/yoolab-motion-control-for-yootheme-pro-' . ['de' => 'de_DE', 'es' => 'es_ES', 'pt' => 'pt_BR'][$language[1]] . '.mo';
}, 10, 2);

// First and on its own, so a release that breaks can still be replaced from the dashboard. Not in a WordPress.org build.
if (is_file(__DIR__ . '/modules/motioncontrol-wordpress/src/Updates.php')) {
    require_once __DIR__ . '/modules/motioncontrol-wordpress/src/Updates.php';
    (new \MotionControl\Wordpress\Updates(
        plugin_basename(__FILE__),
        'https://github.com/yoolab-dev/yoolab-motion-control-for-yootheme-pro',
        'yoolab-motion-control-for-yootheme-pro',
        'Yoolab Motion Control for YOOtheme Pro',
    ))->register();
}

// Based on the YOOtheme Starter Plugin entry file (MIT, see NOTICE).
add_action('after_setup_theme', function () {
    // YOOtheme Pro is not the active theme: stay inert, tell administrators why.
    if (!class_exists(\YOOtheme\Application::class, false)) {
        add_action('admin_notices', function () {
            if (current_user_can('activate_plugins')) {
                printf(
                    '<div class="notice notice-warning"><p>%s</p></div>',
                    esc_html__('Yoolab Motion Control for YOOtheme Pro does nothing: YOOtheme Pro is not the active theme.', 'yoolab-motion-control-for-yootheme-pro'),
                );
            }
        });

        return;
    }

    try {
        foreach (['motioncontrol/autoload.php', 'motioncontrol/bootstrap.php', 'motioncontrol-wordpress/bootstrap.php'] as $file) {
            // Requiring a missing file ends the request; no catch would see it.
            is_file(__DIR__ . '/modules/' . $file) || throw new \RuntimeException('Missing file: ' . $file);
        }
        require_once __DIR__ . '/modules/motioncontrol/autoload.php';

        // The adapter first: cut short, it stops here, before anything of the plugin is registered.
        \YOOtheme\Application::getInstance()->load(__DIR__ . '/modules/motioncontrol-wordpress/bootstrap.php')->load(__DIR__ . '/modules/motioncontrol/bootstrap.php');
    } catch (\Throwable $e) {
        // A fault or a damaged installation (an interrupted update) costs the plugin: the page moves as it does without it.
        // Self-contained: no class of ours can be relied on here.
        // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- one structured line per fault, not debug output.
        error_log('motioncontrol ' . json_encode(['event' => 'failed', 'level' => 'error', 'where' => 'boot', 'error' => $e::class, 'message' => $e->getMessage(), 'at' => basename($e->getFile()) . ':' . $e->getLine()], JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE));
        add_action('admin_notices', function () {
            if (current_user_can('activate_plugins')) {
                printf(
                    '<div class="notice notice-error"><p>%s</p></div>',
                    esc_html__('Yoolab Motion Control for YOOtheme Pro could not start: pages move as they do without it, and the pause button is missing. The PHP error log has the reason; installing the plugin again usually repairs it.', 'yoolab-motion-control-for-yootheme-pro'),
                );
            }
        });
    }
}, 20);
