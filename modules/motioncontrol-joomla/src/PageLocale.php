<?php

declare(strict_types=1);

namespace MotionControl\Joomla;

use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Factory;
use MotionControl\Locale;

final class PageLocale implements Locale
{
    public function code(): string
    {
        $app = Factory::getApplication();

        return $app instanceof CMSApplication ? $app->getLanguage()?->getTag() ?? '' : '';
    }
}
