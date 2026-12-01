<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/helpers.php';
require_once __DIR__ . '/../src/auth.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

set_exception_handler(static function (Throwable $e): void {
    if ($e instanceof ApiError) {
        http_response_code($e->status);
        echo json_encode(['error' => $e->reason, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        return;
    }
    http_response_code(500);
    error_log('[zayenmassage-admin] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    echo json_encode(['error' => 'internal', 'message' => 'Внутренняя ошибка сервера'], JSON_UNESCAPED_UNICODE);
});

function ok(array $data = [], int $status = 200): never
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$__tsUri = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if (preg_match('#/session/?$#', $__tsUri)) {
    $__u = current_user();
    if (!$__u || $__u['role'] !== 'owner') {
        ok(['owner' => false]);
    }
    ok(['owner' => true, 'account' => ['username' => $__u['username'], 'email' => $__u['email']]]);
}
if (isset($_SERVER['TS_ADMIN_ROUTE']) && $_SERVER['TS_ADMIN_ROUTE'] !== '') {
    $rest = (string) $_SERVER['TS_ADMIN_ROUTE'];
    if ($rest === '') {
        $rest = 'overview';
    }
    goto admin_dispatch;
}
$path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$segments = array_values(array_filter(explode('/', trim($path, '/'))));
$apiAt = array_search('api.php', $segments, true);
if ($apiAt === false) {
    $apiAt = array_search('api', $segments, true);
}
if ($apiAt === false) {
    http_response_code(404);
    echo json_encode(['error' => 'not_found'], JSON_UNESCAPED_UNICODE);
    exit;
}
$rest = implode('/', array_slice($segments, $apiAt + 1));
$rest = preg_replace('/[?&#].*$/s', '', $rest);
if ($rest === '' || $rest === 'api.php') {
    $rest = 'overview';
}

if ($rest === 'session' || $rest === '' || $rest === 'admin') {
    $rest = 'session';
    $user = current_user();
    if (!$user || $user['role'] !== 'owner') {
        ok(['owner' => false]);
    }
    ok(['owner' => true, 'account' => ['username' => $user['username'], 'email' => $user['email']]]);
}

admin_dispatch:
$owner = require_owner();

if ($rest === 'overview' && $method === 'GET') {
    $pdo = db();
    $days = [];
    for ($i = 6; $i >= 0; $i--) {
        $from = now('-' . ($i + 1) . ' days');
        $to = now('-' . $i . ' days');
        $stmt = $pdo->prepare('SELECT COUNT(*) AS n FROM messages WHERE created_at >= ? AND created_at < ?');
        $stmt->execute([$from, $to]);
        $label = (new DateTimeImmutable($i === 0 ? 'now' : "-$i days", new DateTimeZone('Europe/Moscow')))->format('d.m');
        $days[] = ['label' => $label, 'count' => (int) $stmt->fetch()['n']];
    }
    $settings = [
        'registrationOpen' => setting('registration_open', '1') === '1',
        'maintenance' => setting('maintenance', '0') === '1',
        'welcome' => setting('welcome', 'Добро пожаловать в ZayenMassage!') ?? '',
    ];
    ok([
        'overview' => admin_overview(),
        'chart' => $days,
        'recentMessages' => admin_recent_messages(12),
        'account' => ['username' => $owner['username'], 'email' => $owner['email'], 'role' => $owner['role']],
        'settings' => $settings,
    ]);
}

if ($rest === 'users' && $method === 'GET') {
    ok(['users' => admin_users((string) ($_GET['q'] ?? ''), (string) ($_GET['filter'] ?? 'all'))]);
}

if ($rest === 'rooms' && $method === 'GET') {
    ok(['rooms' => admin_rooms()]);
}

if ($rest === 'messages' && $method === 'GET') {
    ok(['messages' => admin_recent_messages(80)]);
}

if ($rest === 'gifts' && $method === 'GET') {
    ok(['gifts' => admin_gifts_with_stats()]);
}

if ($rest === 'events' && $method === 'GET') {
    ok(['events' => admin_events()]);
}

if (preg_match('#^users/([\w-]+)/(ban|unban|role|delete|message)$#', $rest, $m)) {
    $target = user_by_id($m[1]);
    if (!$target) {
        throw new ApiError(404, 'user_not_found', 'Пользователь не найден');
    }
    if ($target['role'] === 'owner') {
        throw new ApiError(403, 'owner_protected', 'Аккаунт владельца защищён');
    }
    $data = body();
    switch ($m[2]) {
        case 'ban':
            $reason = trim(str_in($data, 'reason', 'Нарушение правил'));
            db()->prepare('UPDATE users SET banned = 1, ban_reason = ? WHERE id = ?')->execute([$reason, $target['id']]);
            db()->prepare('DELETE FROM sessions WHERE user_id = ?')->execute([$target['id']]);
            audit($owner['id'], 'ban', '@' . $target['username'] . ' — ' . $reason);
            ok(['ok' => true]);
        case 'unban':
            db()->prepare('UPDATE users SET banned = 0, ban_reason = "" WHERE id = ?')->execute([$target['id']]);
            audit($owner['id'], 'unban', '@' . $target['username']);
            ok(['ok' => true]);
        case 'role':
            $role = str_in($data, 'role', 'user');
            if (!in_array($role, ['user', 'moderator'], true)) {
                throw new ApiError(400, 'bad_role', 'Допустимые роли: user, moderator');
            }
            db()->prepare('UPDATE users SET role = ? WHERE id = ?')->execute([$role, $target['id']]);
            audit($owner['id'], 'role_change', '@' . $target['username'] . ' → ' . $role);
            ok(['ok' => true]);
        case 'delete':
            db()->prepare('DELETE FROM users WHERE id = ?')->execute([$target['id']]);
            audit($owner['id'], 'user_delete', '@' . $target['username']);
            ok(['ok' => true]);
        case 'message':
            $text = trim(str_in($data, 'text'));
            if ($text === '') {
                throw new ApiError(400, 'empty_message', 'Пустое сообщение');
            }
            $general = ensure_general_room();
            db()->prepare('INSERT OR IGNORE INTO room_members (room_id, user_id, joined_at) VALUES (?, ?, ?)')
                ->execute([$general['id'], $target['id'], now()]);
            $message = add_message($general['id'], $owner['id'], $text);
            push_room($general['id'], ['type' => 'message', 'roomId' => $general['id'], 'message' => $message]);
            audit($owner['id'], 'admin_message', '→ @' . $target['username']);
            ok(['message' => $message]);
    }
}

if (preg_match('#^gifts/([\w-]+)$#', $rest, $m) && in_array($method, ['PATCH', 'DELETE'], true)) {
    $stmt = db()->prepare('SELECT * FROM gifts WHERE id = ?');
    $stmt->execute([$m[1]]);
    $row = $stmt->fetch();
    if (!$row) {
        throw new ApiError(404, 'gift_not_found', 'Подарок не найден');
    }
    if ($method === 'DELETE') {
        db()->prepare('UPDATE gifts SET active = 0 WHERE id = ?')->execute([$m[1]]);
        audit($owner['id'], 'gift_disable', $row['name']);
        ok(['ok' => true]);
    }
    $data = body();
    $name = trim(str_in($data, 'name', $row['name']));
    $emoji = str_in($data, 'emoji', $row['emoji']);
    $price = (int) ($data['price'] ?? $row['price']);
    $rarity = str_in($data, 'rarity', $row['rarity']);
    $active = array_key_exists('active', $data) ? ((bool) $data['active'] ? 1 : 0) : (int) $row['active'];
    db()->prepare('UPDATE gifts SET name = ?, emoji = ?, price = ?, rarity = ?, active = ? WHERE id = ?')
        ->execute([$name, $emoji, $price, $rarity, $active, $m[1]]);
    audit($owner['id'], 'gift_update', $name);
    ok(['ok' => true]);
}

if ($rest === 'gifts' && $method === 'POST') {
    $data = body();
    $name = trim(str_in($data, 'name'));
    if ($name === '') {
        throw new ApiError(400, 'name_required', 'Введите название подарка');
    }
    $slug = preg_replace('/[^a-z0-9-]/', '', mb_strtolower(str_in($data, 'slug', $name))) ?: 'gift' . random_int(100, 999);
    $id = new_id('gift');
    db()->prepare('INSERT INTO gifts (id, slug, name, emoji, gradient, price, rarity, active, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?)')
        ->execute([
            $id,
            $slug,
            $name,
            str_in($data, 'emoji', '🎁'),
            str_in($data, 'gradient', 'linear-gradient(135deg,#a78bfa,#6d28d9)'),
            (int) ($data['price'] ?? 50),
            str_in($data, 'rarity', 'common'),
            now(),
        ]);
    audit($owner['id'], 'gift_create', $name);
    ok(['ok' => true, 'id' => $id], 201);
}

if ($rest === 'broadcast' && $method === 'POST') {
    $text = trim(str_in(body(), 'text'));
    if ($text === '') {
        throw new ApiError(400, 'empty_message', 'Введите текст объявления');
    }
    $general = ensure_general_room();
    $message = add_message($general['id'], $owner['id'], $text);
    push_room($general['id'], ['type' => 'message', 'roomId' => $general['id'], 'message' => $message]);
    audit($owner['id'], 'broadcast_all', $text);
    ok(['message' => $message]);
}

if ($rest === 'settings' && $method === 'PATCH') {
    $data = body();
    if (array_key_exists('registrationOpen', $data)) {
        set_setting('registration_open', (bool) $data['registrationOpen'] ? '1' : '0');
    }
    if (array_key_exists('maintenance', $data)) {
        set_setting('maintenance', (bool) $data['maintenance'] ? '1' : '0');
    }
    if (array_key_exists('welcome', $data)) {
        set_setting('welcome', mb_substr((string) $data['welcome'], 0, 300));
    }
    audit($owner['id'], 'settings_update', '');
    ok(['ok' => true]);
}

throw new ApiError(404, 'not_found', 'Маршрут админки не найден');
