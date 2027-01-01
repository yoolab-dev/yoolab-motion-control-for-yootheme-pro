<?php

declare(strict_types=1);

namespace MotionControl;

/** The language of the page being shown, asked while it is shown: a multilingual site decides it late. */
interface Locale
{
    /** `pt_BR` (WordPress) or `pt-BR` (Joomla), '' when nobody knows it. */
    public function code(): string;
}
