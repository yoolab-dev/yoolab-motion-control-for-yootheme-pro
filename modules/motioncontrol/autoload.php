<?php

declare(strict_types=1);

// The packages have no third-party code, so this replaces Composer's vendor/ folder.
spl_autoload_register(static function (string $class): void {
    foreach (['MotionControl\\Wordpress\\' => 'motioncontrol-wordpress', 'MotionControl\\Joomla\\' => 'motioncontrol-joomla', 'MotionControl\\' => 'motioncontrol'] as $prefix => $module) {
        if (str_starts_with($class, $prefix)) {
            $file = dirname(__DIR__) . "/{$module}/src/" . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
            if (is_file($file)) {
                require $file;
            }

            return;
        }
    }
});

// All of it or nothing: an update that stopped halfway leaves files out or cuts them short. The entry files catch this
// and the page goes on without the plugin.
foreach (['Guard', 'Header', 'Locale', 'Runtime', 'Settings', 'Texts', 'Toggle', 'Listener\\CustomizerPanel', 'Listener\\LoadHead', 'Listener\\Translations',
    ...(defined('ABSPATH') ? ['Wordpress\\HeadScript', 'Wordpress\\HeaderItem', 'Wordpress\\PageLocale'] : ['Joomla\\HeaderModules', 'Joomla\\PageLocale'])] as $name) {
    class_exists('MotionControl\\' . $name) || interface_exists('MotionControl\\' . $name) || throw new RuntimeException("Missing file: {$name}.php");
}
foreach (['assets/motion.css', 'assets/motion.js', 'elements/motioncontrol_toggle/element.php'] as $file) {
    is_file(__DIR__ . '/' . $file) || throw new RuntimeException("Missing file: {$file}");
}
// YOOtheme loads these while it renders, where nothing of ours could catch a parse error. Their last line says they are whole.
foreach (['content', 'template'] as $name) {
    $file = __DIR__ . "/elements/motioncontrol_toggle/templates/{$name}.php";
    is_file($file) && str_ends_with(rtrim((string) file_get_contents($file)), '// end') || throw new RuntimeException("Missing file or part of it: {$name}.php");
}
is_array(require __DIR__ . '/elements/motioncontrol_toggle/element.php') || throw new RuntimeException('Damaged file: element.php');
// Read here, before YOOtheme registers anything of them: half of the plugin would show a button that does nothing.
foreach (['motioncontrol', defined('ABSPATH') ? 'motioncontrol-wordpress' : 'motioncontrol-joomla'] as $module) {
    $file = dirname(__DIR__) . "/{$module}/bootstrap.php";
    is_file($file) && is_array(require $file) || throw new RuntimeException("Missing file or part of it: {$module}/bootstrap.php");
}
