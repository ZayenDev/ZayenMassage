<?php
$cfg = (function () { require_once __DIR__ . '/../src/helpers.php'; return ts_config(); })();
$appName = (string) ($cfg['app_name'] ?? 'ZayenMassage');
$tagline = (string) ($cfg['app_tagline'] ?? '');
$accent = (string) ($cfg['app_accent'] ?? '#651FFF');
$e = static fn (string $v): string => htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$v = (object) [
    'appName' => $e($appName),
    'tagline' => $e($tagline),
    'accent' => $e($accent),
    'initials' => $e(mb_strtoupper(mb_substr($appName, 0, 2))),
    'domain' => $e(mb_strtolower(preg_replace('/[^a-z0-9]+/i', '', $appName) ?: 'zayenmassage') . '.ru'),
];
$render = static function (string $file) use ($v): string {
    $html = (string) file_get_contents($file);
    $html = preg_replace_callback('/\{\{\s*([a-zA-Z0-9_]+)\s*\}\}/', static function (array $m) use ($v): string {
        return isset($v->{$m[1]}) ? (string) $v->{$m[1]} : $m[0];
    }, $html);
    return (string) $html;
};