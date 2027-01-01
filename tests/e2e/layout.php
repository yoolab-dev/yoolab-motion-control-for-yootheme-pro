<?php

declare(strict_types=1);

/** Test page with every kind of automatic motion YOOtheme can produce. $base = URL prefix of the media files. */
return static function (string $base, bool $embeds = false): string {
    $el = static fn(string $type, array $props = [], array $children = []): object => (object) (['type' => $type, 'props' => (object) $props] + ($children ? ['children' => $children] : []));
    $section = static fn(array $props, array ...$content): object => $el('section', $props + ['style' => 'default', 'width' => 'default'], [
        $el('row', [], [$el('column', [], array_merge(...$content))]),
    ]);
    $slides = static fn(string $type): array => array_map(
        static fn(int $n): object => $el($type, ['image' => "{$base}/s{$n}.png", 'title' => "Slide {$n}", 'image_alt' => "Slide {$n}"]),
        [1, 2, 3, 4],
    );
    $show = ['slideshow_autoplay' => true, 'slideshow_autoplay_interval' => '1', 'slideshow_autoplay_pause' => false, 'slidenav' => 'default', 'nav' => 'dotnav', 'slideshow_ratio' => '16:3'];

    $sections = [
        $section(['id' => 't-toggle'], [
            $el('motioncontrol_toggle', ['id' => 'm-text', 'variant' => 'button', 'label_pause' => 'Pause animations', 'label_play' => 'Play animations']),
            $el('motioncontrol_toggle', ['id' => 'm-icon', 'variant' => 'icon', 'label_pause' => 'Pause animations', 'label_play' => 'Play animations']),
            $el('html', ['content' => '<p><a href="#t-parallax" uk-scroll>Go to the parallax</a> or <a href="#t-grid">to the grid</a></p>']),
        ]),
        $section(['id' => 't-show'], [$el('slideshow', $show + ['id' => 'show', 'slideshow_kenburns' => 'center-center'], $slides('slideshow_item'))]),
        $section(['id' => 't-keep'], [$el('slideshow', $show + ['id' => 'keep', 'attributes' => 'data-motion-keep="1"'], $slides('slideshow_item'))]),
        $section(['id' => 't-slider'], [$el('panel-slider', ['id' => 'slider', 'slider_width' => 'fixed', 'slider_width_default' => '1-1', 'slider_autoplay' => true, 'slider_autoplay_interval' => '1', 'slider_autoplay_pause' => false, 'slidenav' => 'default'], $slides('panel-slider_item'))]),
        $section(['id' => 't-video', 'video' => "{$base}/v.webm", 'padding_top' => 'large'], [$el('headline', ['content' => 'Background video'])]),
        $section(['id' => 't-parallax', 'height' => 'full'], [$el('headline', ['id' => 'parallax', 'content' => 'Parallax', 'animation' => 'parallax', 'parallax_x' => '0,300', 'parallax_opacity' => '0.2,1'])]),
        $section(['id' => 't-spy', 'animation' => 'slide-left-medium', 'animation_delay' => '400', 'height' => 'full'], [
            $el('headline', ['id' => 'spy1', 'content' => 'Entrance one']), $el('headline', ['id' => 'spy2', 'content' => 'Entrance two']), $el('headline', ['id' => 'spy3', 'content' => 'Entrance three']),
        ]),
        $section(['id' => 't-scrollshow'], [$el('slideshow', ['id' => 'scrollshow', 'slideshow_parallax' => true, 'slideshow_ratio' => '16:3', 'slideshow_animation' => 'slide', 'slideshow_parallax_target' => '!.uk-section', 'slideshow_parallax_start' => '100%'], $slides('slideshow_item'))]),
        $section(['id' => 't-grid'], [$el('grid', ['id' => 'grid', 'grid_default' => '3', 'grid_medium' => '3', 'grid_parallax' => '300', 'show_title' => true, 'show_image' => true], array_merge($slides('grid_item'), $slides('grid_item')))]),
        $section(['id' => 't-end', 'height' => 'full'], [$el('totop', ['id' => 'totop'])]),
    ];
    if ($embeds) {
        // Same markup as YOOtheme's templates/section.php (theme Top and Bottom sections): the only place where 5.0.60 plays
        // YouTube and Vimeo as a background, and where a file gets the browser's own autoplay attribute.
        $cover = static fn(string $id, string $player): object => $section(['id' => $id], [$el('html', ['content' => "<div class=\"uk-cover-container\" style=\"height:300px\">{$player}</div>"])]);
        $sections = [$sections[0],
            $cover('t-youtube', '<iframe class="uk-disabled" inert uk-cover src="https://www.youtube-nocookie.com/embed/aqz-KE-bpKQ?playsinline=1&rel=0&iv_load_policy=3&controls=0&loop=1&mute=1&playlist=aqz-KE-bpKQ&disablekb=1"></iframe>'),
            $cover('t-vimeo', '<iframe class="uk-disabled" inert uk-cover src="https://player.vimeo.com/video/22439234?background=1&keyboard=0&muted=1"></iframe>'),
            $cover('t-native', "<video uk-cover src=\"{$base}/v.webm\" loop autoplay muted playsinline></video>"),
        ];
    }

    return '<!-- ' . json_encode(['type' => 'layout', 'children' => $sections, 'version' => '5.0.60'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES) . ' -->';
};
