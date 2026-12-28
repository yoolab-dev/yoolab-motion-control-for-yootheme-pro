<?php

declare(strict_types=1);

// Run inside a Joomla container: enables the plugin, writes the test articles and the settings of one mode (see settings.php).
require '/var/www/html/configuration.php';
$c = new JConfig();
$db = new PDO("mysql:host={$c->host};dbname={$c->db};charset=utf8mb4", $c->user, $c->password, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$p = $c->dbprefix;
$db->exec("UPDATE {$p}extensions SET enabled = 1 WHERE element = 'motioncontrol' AND folder = 'system'");
// A fresh Joomla starts its welcome tour on the first sign-in, which navigates away from the customizer.
$db->exec("UPDATE {$p}guidedtours SET autostart = 0");
$layout = require __DIR__ . '/layout.php';

foreach (['motion' => false, 'motion-embeds' => true] as $alias => $embeds) {
    $find = $db->prepare("SELECT id FROM {$p}content WHERE alias = ?");
    $find->execute([$alias]);
    $id = (int) $find->fetchColumn();
    if ($id === 0) {
        $user = (int) $db->query("SELECT MIN(id) FROM {$p}users")->fetchColumn();
        $row = ['title' => $alias, 'alias' => $alias, 'introtext' => '', 'fulltext' => '', 'state' => 1, 'catid' => 2, 'created' => '2026-01-01 00:00:00', 'created_by' => $user,
            'modified' => '2026-01-01 00:00:00', 'publish_up' => '2026-01-01 00:00:00', 'images' => '{}', 'urls' => '{}', 'attribs' => '{}', 'metadata' => '{}', 'metakey' => '', 'metadesc' => '', 'access' => 1, 'language' => '*'];
        $columns = implode(',', array_map(static fn(string $k): string => "`{$k}`", array_keys($row)));
        $db->prepare("INSERT INTO {$p}content ({$columns}) VALUES (" . implode(',', array_fill(0, count($row), '?')) . ')')->execute(array_values($row));
        $id = (int) $db->lastInsertId();
        $db->prepare("INSERT INTO {$p}workflow_associations (item_id, stage_id, extension) VALUES (?, 1, 'com_content.article')")->execute([$id]);
    }
    $db->prepare("UPDATE {$p}content SET `fulltext` = ? WHERE id = ?")->execute([$layout('images/motion', $embeds), $id]);
    echo "{$alias} /index.php?option=com_content&view=article&id={$id}\n";
}

$style = $db->query("SELECT id, params FROM {$p}template_styles WHERE template = 'yootheme' AND home = '1'")->fetch(PDO::FETCH_ASSOC);
$params = json_decode($style['params'] ?: '{}', true) ?: [];
$config = json_decode((string) ($params['config'] ?? '{}'), true) ?: [];
$params['config'] = json_encode((require __DIR__ . '/settings.php')($config, $argv[1] ?? 'default'), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
$db->prepare("UPDATE {$p}template_styles SET params = ? WHERE id = ?")->execute([json_encode($params), $style['id']]);
echo "style {$style['id']}\n";
