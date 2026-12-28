<?php

// wp eval-file /e2e/wordpress-fixtures.php <mode>: test pages and the plugin settings of one mode (see settings.php).
$layout = require __DIR__ . '/layout.php';
foreach (['motion' => false, 'motion-embeds' => true] as $slug => $embeds) {
    $id = wp_insert_post(wp_slash(['ID' => get_page_by_path($slug)->ID ?? 0, 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => $slug, 'post_title' => $slug, 'post_content' => $layout('wp-content/uploads/motion', $embeds)]), true);
    echo "{$slug} ", is_wp_error($id) ? $id->get_error_message() : "/{$slug}/", "\n";
}
$config = json_decode((string) get_theme_mod('config', '{}'), true) ?: [];
set_theme_mod('config', json_encode((require __DIR__ . '/settings.php')($config, $args[0] ?? 'default'), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
