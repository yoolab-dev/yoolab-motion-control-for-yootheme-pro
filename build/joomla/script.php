<?php

// Install guard only: the plugin keeps no data of its own. Its settings live in YOOtheme's theme config
// (key `yoolab_motion`), which uninstalling leaves to YOOtheme.

declare(strict_types=1);

\defined('_JEXEC') || exit;

use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScriptInterface;
use Joomla\CMS\Language\Text;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;

return new class () implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->set(InstallerScriptInterface::class, new class () implements InstallerScriptInterface {
            public function install(InstallerAdapter $adapter): bool
            {
                return true;
            }

            public function update(InstallerAdapter $adapter): bool
            {
                return true;
            }

            public function uninstall(InstallerAdapter $adapter): bool
            {
                return true;
            }

            public function preflight(string $type, InstallerAdapter $adapter): bool
            {
                if ($type === 'uninstall') {
                    return true;
                }

                $problems = [];
                // Joomla ignores a minimum PHP in the install manifest; this is the only guard. The plugin's
                // code targets PHP 8.4 and would break every request on older PHP with a parse error.
                if (PHP_VERSION_ID < 80400) {
                    $problems[] = $this->text('PLG_SYSTEM_MOTIONCONTROL_NEEDS_PHP', 'PHP 8.4 or newer (this site runs %s)', PHP_VERSION);
                }
                // The oldest supported branch and the current one, at the releases that fixed the critical
                // 2026 core advisories (CVE-2026-123214, CVE-2026-133347).
                $minimum = version_compare(JVERSION, '6.0', '>=') ? '6.2.2' : '5.4.12';
                if (version_compare(JVERSION, $minimum, '<')) {
                    $problems[] = $this->text('PLG_SYSTEM_MOTIONCONTROL_NEEDS_JOOMLA', 'Joomla %1$s or newer (this site runs %2$s)', $minimum, JVERSION);
                }
                if ($problems === []) {
                    return true;
                }

                $message = isset($problems[1])
                    ? $this->text('PLG_SYSTEM_MOTIONCONTROL_NEEDS_BOTH', 'Yoolab Motion Control for YOOtheme Pro needs %1$s and %2$s. Nothing was installed.', ...$problems)
                    : $this->text('PLG_SYSTEM_MOTIONCONTROL_NEEDS', 'Yoolab Motion Control for YOOtheme Pro needs %s. Nothing was installed.', ...$problems);
                Factory::getApplication()->enqueueMessage(htmlspecialchars($message, ENT_QUOTES, 'UTF-8'), 'error');

                return false;
            }

            /** In the administrator's language: Joomla has read the package's .sys.ini by now. Without it, English. */
            private function text(string $key, string $english, string ...$values): string
            {
                $app = Factory::getApplication();
                $language = $app instanceof CMSApplication ? $app->getLanguage() : null;

                return sprintf($language?->hasKey($key) ? Text::_($key) : $english, ...$values);
            }

            public function postflight(string $type, InstallerAdapter $adapter): bool
            {
                return true;
            }
        });
    }
};
