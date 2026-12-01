<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/data.php';

final class ApiError extends RuntimeException
{
    public function __construct(public int $status, public string $reason, string $message)
    {
        parent::__construct($message);
    }
}


function bearer(): ?string
{
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (stripos($header, 'bearer ') === 0) {
        return trim(substr($header, 7));
    }
    return $_COOKIE['zayenmassage_token'] ?? null;
}

function current_user(): ?array
{
    static $cached = false;
    static $user = null;
    if ($cached) {
        return $user;
    }
    $cached = true;
    $token = bearer();
    if (!$token) {
        return $user = null;
    }
    $stmt = db()->prepare('SELECT u.* FROM sessions s JOIN users u ON u.id = s.user_id WHERE s.token = ?');
    $stmt->execute([$token]);
    $row = $stmt->fetch();
    return $user = ($row ?: null);
}

function require_user(): array
{
    $user = current_user();
    if (!$user) {
        throw new ApiError(401, 'unauthorized', 'Нужно войти в аккаунт');
    }
    if ((int) $user['banned'] === 1) {
        throw new ApiError(403, 'banned', $user['ban_reason'] !== '' ? 'Аккаунт заблокирован: ' . $user['ban_reason'] : 'Аккаунт заблокирован');
    }
    heartbeat($user['id'], $_SERVER['HTTP_X_DEVICE'] ?? 'web');
    return $user;
}

function is_owner(?string $userId): bool
{
    if ($userId === null) {
        return false;
    }
    $user = user_by_id($userId);
    return $user !== null && $user['role'] === 'owner';
}

function require_owner(): array
{
    $user = require_user();
    if ($user['role'] !== 'owner') {
        throw new ApiError(403, 'forbidden', 'Только владелец может открыть эту панель');
    }
    return $user;
}


function body(): array
{
    $raw = file_get_contents('php://input') ?: '';
    if ($raw === '') {
        return [];
    }
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        throw new ApiError(400, 'invalid_json', 'Некорректный JSON');
    }
    return $data;
}

function str_in(array $src, string $key, string $default = ''): string
{
    return isset($src[$key]) ? (string) $src[$key] : $default;
}

function bool_in(array $src, string $key, ?bool $default = null): ?bool
{
    if (!array_key_exists($key, $src)) {
        return $default;
    }
    return (bool) $src[$key];
}

function validate_registration(array $data): array
{
    $errors = [];
    $email = trim(str_in($data, 'email'));
    $username = ltrim(trim(str_in($data, 'username')), '@');
    $name = trim(str_in($data, 'fullName'));
    $password = str_in($data, 'password');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'email_invalid';
    }
    if (!preg_match(USERNAME_RE, $username)) {
        $errors[] = 'username_invalid';
    }
    if (mb_strlen($name) < 2) {
        $errors[] = 'name_invalid';
    }
    if (mb_strlen($password) < 8) {
        $errors[] = 'password_short';
    }
    return $errors;
}

const REGISTER_MESSAGES = [
    'email_invalid' => 'Введите корректный email',
    'username_invalid' => 'Username: 3–32 символа, латиница, цифры, точка, дефис или подчёркивание',
    'name_invalid' => 'Укажите имя (минимум 2 символа)',
    'password_short' => 'Пароль должен быть не короче 8 символов',
];


function sse_event(string $event, array $payload): string
{
    return "event: $event\ndata: " . json_encode($payload, JSON_UNESCAPED_UNICODE) . "\n\n";
}

function sse_stream(string $userId, int $timeout = 25): never
{
    $queueDir = TS_DATA . '/events';
    if (!is_dir($queueDir)) {
        mkdir($queueDir, 0777, true);
    }
    $queueFile = $queueDir . '/' . preg_replace('/[^a-z0-9_]/i', '', $userId) . '.jsonl';

    while (ob_get_level() > 0) {
        ob_end_flush();
    }
    header('Content-Type: text/event-stream; charset=utf-8');
    header('Cache-Control: no-cache, no-transform');
    header('X-Accel-Buffering: no');
    header('Connection: keep-alive');
    ignore_user_abort(false);

    $start = time();
    $lastBeat = 0;
    heartbeat($userId, $_SERVER['HTTP_X_DEVICE'] ?? 'web');
    echo sse_event('hello', ['at' => now()]);

    $offset = 0;
    while (!connection_aborted() && (time() - $start) < $timeout) {
        $offset = drain_events($queueFile, $offset, $userId);
        if (time() - $lastBeat >= 5) {
            echo ": ping\n\n";
            heartbeat($userId, $_SERVER['HTTP_X_DEVICE'] ?? 'web');
            $lastBeat = time();
        }
        @ob_flush();
        @flush();
        usleep(300000);
    }
    echo sse_event('bye', ['at' => now()]);
    @ob_flush();
    @flush();
    exit;
}

function drain_events(string $file, int $offset, string $userId): int
{
    if (!is_file($file)) {
        return $offset;
    }
    clearstatcache(true, $file);
    $size = filesize($file) ?: 0;
    if ($size < $offset) {
        $offset = 0;
    }
    if ($size === $offset) {
        return $offset;
    }
    $handle = fopen($file, 'rb');
    if (!$handle) {
        return $offset;
    }
    fseek($handle, $offset);
    while (($line = fgets($handle)) !== false) {
        $offset += strlen($line);
        $payload = json_decode(trim($line), true);
        if (!is_array($payload)) {
            continue;
        }
        echo sse_event($payload['type'] ?? 'message', $payload);
        if (($payload['type'] ?? '') === 'presence' && ($payload['userId'] ?? '') === $userId) {
        }
    }
    fclose($handle);
    return $offset;
}

function push_events(array $userIds, array $payload): void
{
    $queueDir = TS_DATA . '/events';
    if (!is_dir($queueDir)) {
        mkdir($queueDir, 0777, true);
    }
    $line = json_encode($payload, JSON_UNESCAPED_UNICODE) . "\n";
    foreach (array_unique($userIds) as $userId) {
        $file = $queueDir . '/' . preg_replace('/[^a-z0-9_]/i', '', (string) $userId) . '.jsonl';
        @file_put_contents($file, $line, FILE_APPEND | LOCK_EX);
    }
}

function push_room(string $roomId, array $payload, ?string $except = null): void
{
    $members = room_members_ids($roomId);
    if ($except) {
        $members = array_values(array_filter($members, static fn ($m) => $m !== $except));
    }
    push_events($members, $payload);
}


function admin_overview(): array
{
    $pdo = db();
    $count = static function (string $sql, array $params = []) use ($pdo): int {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetch()['n'];
    };

    $onlineCut = now('-25 seconds');
    $dayAgo = now('-24 hours');

    return [
        'totals' => [
            'users' => $count('SELECT COUNT(*) AS n FROM users'),
            'banned' => $count('SELECT COUNT(*) AS n FROM users WHERE banned = 1'),
            'rooms' => $count('SELECT COUNT(*) AS n FROM rooms'),
            'messages' => $count('SELECT COUNT(*) AS n FROM messages'),
            'gifts' => $count('SELECT COUNT(*) AS n FROM gift_grants'),
            'giftCatalog' => $count('SELECT COUNT(*) AS n FROM gifts WHERE active = 1'),
            'online' => $count('SELECT COUNT(DISTINCT user_id) AS n FROM presence WHERE seen_at > ?', [$onlineCut]),
            'sessions' => $count('SELECT COUNT(*) AS n FROM sessions'),
        ],
        'activity' => [
            'messages24h' => $count('SELECT COUNT(*) AS n FROM messages WHERE created_at > ?', [$dayAgo]),
            'users24h' => $count('SELECT COUNT(*) AS n FROM users WHERE created_at > ?', [$dayAgo]),
            'gifts24h' => $count('SELECT COUNT(*) AS n FROM gift_grants WHERE created_at > ?', [$dayAgo]),
        ],
        'giftRevenue' => (int) ($pdo->query('SELECT COALESCE(SUM(price),0) AS n FROM gift_grants')->fetch()['n']),
    ];
}

function admin_users(string $query = '', string $filter = 'all', int $limit = 100): array
{
    $pdo = db();
    $where = [];
    $params = [];
    if ($query !== '') {
        $where[] = '(lower(username) LIKE ? OR lower(full_name) LIKE ? OR lower(email) LIKE ?)';
        $needle = '%' . mb_strtolower($query) . '%';
        $params = [$needle, $needle, $needle];
    }
    if ($filter === 'banned') {
        $where[] = 'banned = 1';
    } elseif ($filter === 'online') {
        $where[] = 'id IN (SELECT user_id FROM presence WHERE seen_at > ?)';
        $params[] = now('-25 seconds');
    } elseif ($filter === 'admins') {
        $where[] = "role <> 'user'";
    }
    $sql = 'SELECT * FROM users' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY created_at DESC LIMIT ' . max(1, min(300, $limit));
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
    $online = online_map(array_column($rows, 'id'));
    $out = [];
    foreach ($rows as $row) {
        $stats = $pdo->prepare('SELECT COUNT(*) AS n FROM messages WHERE sender_id = ?');
        $stats->execute([$row['id']]);
        $gifts = $pdo->prepare('SELECT COUNT(*) AS n FROM gift_grants WHERE to_user_id = ?');
        $gifts->execute([$row['id']]);
        $user = public_user($row);
        $user['email'] = $row['email'];
        $user['online'] = isset($online[$row['id']]);
        $user['banned'] = (int) $row['banned'] === 1;
        $user['banReason'] = $row['ban_reason'];
        $user['messages'] = (int) $stats->fetch()['n'];
        $user['giftsReceived'] = (int) $gifts->fetch()['n'];
        $out[] = $user;
    }
    return $out;
}

function admin_rooms(int $limit = 80): array
{
    $pdo = db();
    $stmt = $pdo->prepare('SELECT r.* FROM rooms r ORDER BY r.created_at DESC LIMIT ' . max(1, min(300, $limit)));
    $stmt->execute();
    $out = [];
    foreach ($stmt->fetchAll() as $room) {
        $members = $pdo->prepare('SELECT u.username, u.full_name FROM users u JOIN room_members m ON m.user_id = u.id WHERE m.room_id = ?');
        $members->execute([$room['id']]);
        $countMsgs = $pdo->prepare('SELECT COUNT(*) AS n FROM messages WHERE room_id = ?');
        $countMsgs->execute([$room['id']]);
        $last = $pdo->prepare('SELECT text, created_at FROM messages WHERE room_id = ? ORDER BY created_at DESC LIMIT 1');
        $last->execute([$room['id']]);
        $out[] = [
            'id' => $room['id'],
            'kind' => $room['kind'],
            'title' => $room['title'],
            'createdAt' => $room['created_at'],
            'members' => array_map(static fn ($m) => $m['full_name'] . ' (@' . $m['username'] . ')', $members->fetchAll()),
            'messages' => (int) $countMsgs->fetch()['n'],
            'lastMessage' => $last->fetch() ?: null,
        ];
    }
    return $out;
}

function admin_events(int $limit = 80): array
{
    $stmt = db()->prepare('SELECT * FROM events ORDER BY id DESC LIMIT ' . max(1, min(500, $limit)));
    $stmt->execute();
    $rows = $stmt->fetchAll();
    $names = [];
    foreach ($rows as $row) {
        $actor = $row['actor_id'];
        if ($actor && !isset($names[$actor])) {
            $user = user_by_id($actor);
            $names[$actor] = $user ? '@' . $user['username'] : '';
        }
    }
    return array_map(static function ($row) use ($names) {
        return [
            'id' => (int) $row['id'],
            'action' => $row['action'],
            'detail' => $row['detail'],
            'actor' => $names[$row['actor_id']] ?? '',
            'createdAt' => $row['created_at'],
        ];
    }, $rows);
}

function admin_gifts_with_stats(): array
{
    $pdo = db();
    $rows = $pdo->query('SELECT * FROM gifts ORDER BY price ASC')->fetchAll();
    $out = [];
    foreach ($rows as $row) {
        $sent = $pdo->prepare('SELECT COUNT(*) AS n FROM gift_grants WHERE gift_id = ?');
        $sent->execute([$row['id']]);
        $count = (int) $sent->fetch()['n'];
        $out[] = [
            'id' => $row['id'],
            'slug' => $row['slug'],
            'name' => $row['name'],
            'emoji' => $row['emoji'],
            'gradient' => $row['gradient'],
            'price' => (int) $row['price'],
            'rarity' => $row['rarity'],
            'active' => (int) $row['active'] === 1,
            'sent' => $count,
            'revenue' => $count * (int) $row['price'],
        ];
    }
    return $out;
}

function admin_recent_messages(int $limit = 60): array
{
    $stmt = db()->prepare(
        'SELECT m.*, u.username, u.full_name, r.kind FROM messages m
         JOIN users u ON u.id = m.sender_id JOIN rooms r ON r.id = m.room_id
         ORDER BY m.created_at DESC LIMIT ' . max(1, min(300, $limit))
    );
    $stmt->execute();
    return array_map(static fn ($row) => [
        'id' => $row['id'],
        'roomId' => $row['room_id'],
        'roomKind' => $row['kind'],
        'author' => $row['full_name'] . ' (@' . $row['username'] . ')',
        'text' => $row['text'],
        'createdAt' => $row['created_at'],
    ], $stmt->fetchAll());
}
