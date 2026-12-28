<?php

declare(strict_types=1);

namespace MotionControl;

/** The inline script and the attributes that keep optimisers from delaying it. */
final class Runtime
{
    public const SCRIPT = 'script:yoolab-motion';
    public const STYLE = 'style:yoolab-motion';

    /**
     * LiteSpeed Cache skips data-no-defer / data-no-optimize, Cloudflare Rocket Loader skips
     * data-cfasync="false". Should another tool delay the script, motion.js adopts the running page.
     */
    public const ATTRIBUTES = ['id' => 'yoolab-motion', 'data-no-defer' => '1', 'data-no-optimize' => '1', 'data-cfasync' => 'false'];

    /** Comments and line indentation are stripped: the script is part of every page. */
    public static function script(string $source, Settings $settings): string
    {
        $js = (string) preg_replace(['~/\*.*?\*/~s', '~(^|\s)//[^\n]*~'], ['', '$1'], $source);
        $js = trim((string) preg_replace('~\s*\n\s*~', "\n", $js));

        // Settings::$stop only ever holds names from Settings::KINDS.
        return str_replace('@stop@', implode(' ', $settings->stop), $js);
    }

    /** Cache-busting version from the file content; "0" if unreadable. */
    public static function version(string $file): string
    {
        return is_readable($file) ? (string) hash_file('crc32b', $file) : '0';
    }
}
