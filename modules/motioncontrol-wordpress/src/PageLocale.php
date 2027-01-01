<?php

declare(strict_types=1);

namespace MotionControl\Wordpress;

use MotionControl\Locale;

final class PageLocale implements Locale
{
    public function code(): string
    {
        return determine_locale();
    }
}
