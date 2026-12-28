<?php

/**
 * YOOtheme's theme config for a test mode, whatever the previous one was:
 * default = nothing saved · header = button in both headers with own labels · limited = videos and parallax may keep moving.
 *
 * @param array<string, mixed> $config
 * @return array<string, mixed>
 */
return static function (array $config, string $mode): array {
    unset($config['yoolab_motion'], $config['header']['motioncontrol_toggle'], $config['mobile']['header']['motioncontrol_toggle']);
    if ($mode === 'header') {
        $config['header']['motioncontrol_toggle'] = 'navbar:end';
        $config['mobile']['header']['motioncontrol_toggle'] = 'navbar-mobile:end';
        $config['yoolab_motion'] = ['label_pause' => 'Pausar <b>animações</b>', 'label_play' => 'Tocar animações'];
    }
    if ($mode === 'limited') {
        $config['yoolab_motion'] = ['videos' => false, 'parallax' => false];
    }

    return $config;
};
