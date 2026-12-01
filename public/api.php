<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/auth.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path = rtrim($path, '/');
if ($path === '') {
    $path = '/';
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

set_exception_handler(static function (Throwable $e): void {
    if ($e instanceof ApiError) {
        http_response_code($e->status);
        echo json_encode(['error' => $e->reason, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        return;
    }
    http_response_code(500);
    error_log('[zayenmassage] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    echo json_encode(['error' => 'internal', 'message' => 'Внутренняя ошибка сервера'], JSON_UNESCAPED_UNICODE);
});

function ok(array $data = [], int $status = 200): never
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

$segments = array_values(array_filter(explode('/', trim($path, '/'))));
if (($segments[0] ?? '') !== 'api') {
    http_response_code(404);
    echo json_encode(['error' => 'not_found'], JSON_UNESCAPED_UNICODE);
    exit;
}
array_shift($segments);
$route = implode('/', $segments);


if ($route === 'health') {
    $pdo = db();
    ok([
        'status' => 'ok',
        'app' => 'ZayenMassage',
        'engine' => 'php',
        'php' => PHP_VERSION,
        'users' => (int) $pdo->query('SELECT COUNT(*) AS n FROM users')->fetch()['n'],
        'rooms' => (int) $pdo->query('SELECT COUNT(*) AS n FROM rooms')->fetch()['n'],
        'messages' => (int) $pdo->query('SELECT COUNT(*) AS n FROM messages')->fetch()['n'],
        'time' => now(),
    ]);
}


if ($route === 'auth/register' && $method === 'POST') {
    $data = body();
    $errors = validate_registration($data);
    if ($errors) {
        throw new ApiError(400, $errors[0], REGISTER_MESSAGES[$errors[0]]);
    }
    $email = mb_strtolower(trim(str_in($data, 'email')));
    $username = mb_strtolower(ltrim(trim(str_in($data, 'username')), '@'));
    $existing = user_by_login($email);
    if ($existing && $existing['email'] === $email) {
        throw new ApiError(409, 'email_taken', 'Этот email уже зарегистрирован');
    }
    $existing = user_by_login($username);
    if ($existing && $existing['username'] === $username) {
        throw new ApiError(409, 'username_taken', 'Этот username уже занят');
    }
    $user = create_user($email, $username, trim(str_in($data, 'fullName')), str_in($data, 'password'));
    $token = new_token();
    db()->prepare('INSERT INTO sessions (token, user_id, device, created_at) VALUES (?, ?, ?, ?)')
        ->execute([$token, $user['id'], $_SERVER['HTTP_USER_AGENT'] ?? 'web', now()]);
    if (($bio = trim(str_in($data, 'bio'))) !== '') {
        db()->prepare('UPDATE users SET bio = ? WHERE id = ?')->execute([mb_substr($bio, 0, 240), $user['id']]);
        $user = user_by_id($user['id']);
    }
    audit($user['id'], 'register', '@' . $user['username']);
    ok(['token' => $token, 'user' => public_me($user)], 201);
}

if ($route === 'auth/login' && $method === 'POST') {
    $data = body();
    $login = trim(str_in($data, 'login'));
    $password = str_in($data, 'password');
    if ($login === '') {
        throw new ApiError(400, 'login_required', 'Введите username или email');
    }
    if ($password === '') {
        throw new ApiError(400, 'password_required', 'Введите пароль');
    }
    $row = user_by_login($login);
    if (!$row || !verify_password($password, $row['password_hash'])) {
        throw new ApiError(401, 'invalid_credentials', 'Неверный username или пароль');
    }
    if ((int) $row['banned'] === 1) {
        throw new ApiError(403, 'banned', $row['ban_reason'] !== '' ? 'Аккаунт заблокирован: ' . $row['ban_reason'] : 'Аккаунт заблокирован');
    }
    $token = new_token();
    db()->prepare('INSERT INTO sessions (token, user_id, device, created_at) VALUES (?, ?, ?, ?)')
        ->execute([$token, $row['id'], $_SERVER['HTTP_USER_AGENT'] ?? 'web', now()]);
    audit($row['id'], 'login', '@' . $row['username']);
    ok(['token' => $token, 'user' => public_me($row)]);
}

if ($route === 'auth/logout' && $method === 'POST') {
    $token = bearer();
    if ($token) {
        db()->prepare('DELETE FROM sessions WHERE token = ?')->execute([$token]);
    }
    ok(['ok' => true]);
}


if ($route === 'me' && $method === 'GET') {
    $user = require_user();
    ok(['user' => public_me($user), 'privacy' => privacy_of($user['id'])]);
}

if ($route === 'me' && $method === 'PATCH') {
    $user = require_user();
    $data = body();
    $fullName = trim(str_in($data, 'fullName', $user['full_name']));
    $bio = array_key_exists('bio', $data) ? mb_substr(trim((string) $data['bio']), 0, 240) : $user['bio'];
    $tags = array_key_exists('tags', $data) ? (string) $data['tags'] : $user['tags'];
    $music = array_key_exists('music', $data) ? mb_substr(trim((string) $data['music']), 0, 120) : ($user['music'] ?? '');
    $emoji = array_key_exists('avatarEmoji', $data) ? mb_substr((string) $data['avatarEmoji'], 0, 8) : $user['avatar_emoji'];
    $frame = array_key_exists('avatarFrame', $data) ? (string) $data['avatarFrame'] : $user['avatar_frame'];
    $username = $user['username'];

    if (mb_strlen($fullName) < 2) {
        throw new ApiError(400, 'name_invalid', 'Имя должно быть не короче 2 символов');
    }
    if (isset($data['username'])) {
        $candidate = mb_strtolower(ltrim(trim((string) $data['username']), '@'));
        if ($candidate !== $user['username']) {
            if (!preg_match(USERNAME_RE, $candidate)) {
                throw new ApiError(400, 'username_invalid', 'Username: 3–32 символа, латиница, цифры, точка, дефис или подчёркивание');
            }
            $taken = user_by_login($candidate);
            if ($taken && $taken['id'] !== $user['id']) {
                throw new ApiError(409, 'username_taken', 'Этот username уже занят');
            }
            $username = $candidate;
        }
    }

    db()->prepare('UPDATE users SET full_name = ?, bio = ?, tags = ?, music = ?, avatar_emoji = ?, avatar_frame = ?, username = ? WHERE id = ?')
        ->execute([$fullName, $bio, $tags, $music, $emoji, $frame, $username, $user['id']]);
    audit($user['id'], 'profile_update', $fullName);
    ok(['user' => public_me(user_by_id($user['id']))]);
}

if ($route === 'me/privacy' && $method === 'PATCH') {
    $user = require_user();
    $data = body();
    $current = privacy_of($user['id']);
    $next = [
        'lastSeenVisible' => bool_in($data, 'lastSeenVisible', $current['lastSeenVisible']),
        'readReceipts' => bool_in($data, 'readReceipts', $current['readReceipts']),
        'giftsVisible' => bool_in($data, 'giftsVisible', $current['giftsVisible']),
    ];
    db()->prepare('INSERT OR IGNORE INTO privacy (user_id) VALUES (?)')->execute([$user['id']]);
    db()->prepare('UPDATE privacy SET last_seen_visible = ?, read_receipts = ?, gifts_visible = ? WHERE user_id = ?')
        ->execute([$next['lastSeenVisible'] ? 1 : 0, $next['readReceipts'] ? 1 : 0, $next['giftsVisible'] ? 1 : 0, $user['id']]);
    ok(['privacy' => $next]);
}

if ($route === 'me/password' && $method === 'POST') {
    $user = require_user();
    $data = body();
    if (!verify_password(str_in($data, 'currentPassword'), $user['password_hash'])) {
        throw new ApiError(400, 'wrong_password', 'Текущий пароль неверный');
    }
    $next = str_in($data, 'newPassword');
    if (mb_strlen($next) < 8) {
        throw new ApiError(400, 'password_short', 'Новый пароль короче 8 символов');
    }
    db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([hash_password($next), $user['id']]);
    db()->prepare('DELETE FROM sessions WHERE user_id = ? AND token <> ?')->execute([$user['id'], bearer() ?? '']);
    audit($user['id'], 'password_change', '@' . $user['username']);
    ok(['ok' => true]);
}


if ($route === 'rooms' && $method === 'GET') {
    $user = require_user();
    join_general($user['id']);
    ok(['rooms' => list_rooms($user['id'])]);
}

if ($route === 'rooms/direct' && $method === 'POST') {
    $user = require_user();
    $data = body();
    $room = open_direct($user['id'], str_in($data, 'login', str_in($data, 'userId')));
    push_events(room_members_ids($room['id']), ['type' => 'rooms:refresh']);
    ok(['room' => room_view($room, $user['id'])]);
}

if ($route === 'rooms/group' && $method === 'POST') {
    $user = require_user();
    $data = body();
    $title = trim(str_in($data, 'title'));
    if ($title === '') {
        throw new ApiError(400, 'title_required', 'Введите название группы');
    }
    $members = array_slice(array_map('strval', (array) ($data['members'] ?? [])), 0, 50);
    $room = create_group($user['id'], mb_substr($title, 0, 80), $members);
    push_events(room_members_ids($room['id']), ['type' => 'rooms:refresh']);
    ok(['room' => room_view($room, $user['id'])]);
}

if (preg_match('#^rooms/([\w-]+)(?:/(messages|members|read))?$#', $route, $m)) {
    $user = require_user();
    $roomId = $m[1];
    $suffix = $m[2] ?? '';
    $room = room_for_user($roomId, $user['id']);
    if (!$room) {
        throw new ApiError(404, 'room_not_found', 'Чат не найден');
    }

    if ($suffix === '' && $method === 'GET') {
        ok(['room' => room_view($room, $user['id'])]);
    }

    if ($suffix === 'messages' && $method === 'GET') {
        mark_read($roomId, $user['id']);
        push_room($roomId, ['type' => 'read', 'roomId' => $roomId, 'userId' => $user['id']], $user['id']);
        ok(['messages' => list_messages($roomId), 'room' => room_view($room, $user['id'])]);
    }

    if ($suffix === 'messages' && $method === 'POST') {
        $data = body();
        $message = add_message($roomId, $user['id'], str_in($data, 'text'));
        push_room($roomId, ['type' => 'message', 'roomId' => $roomId, 'message' => $message]);
        ok(['message' => $message], 201);
    }

    if ($suffix === 'read' && $method === 'POST') {
        mark_read($roomId, $user['id']);
        push_room($roomId, ['type' => 'read', 'roomId' => $roomId, 'userId' => $user['id']], $user['id']);
        ok(['ok' => true]);
    }

    if ($suffix === 'members' && $method === 'GET') {
        ok(['room' => room_view($room, $user['id'])]);
    }
}

if (preg_match('#^messages/([\w-]+)$#', $route, $m) && $method === 'DELETE') {
    $user = require_user();
    $removed = delete_message($m[1], $user['id']);
    if (!$removed) {
        throw new ApiError(403, 'forbidden', 'Можно удалять только свои сообщения');
    }
    push_room($removed['room_id'], ['type' => 'message:deleted', 'roomId' => $removed['room_id'], 'messageId' => $removed['id']]);
    ok(['ok' => true]);
}


if ($route === 'search' && $method === 'GET') {
    $user = require_user();
    $query = trim((string) ($_GET['q'] ?? ''));
    ok(['users' => $query === '' ? [] : search_users($query, $user['id'])]);
}

if ($route === 'gifts' && $method === 'GET') {
    require_user();
    ok(['gifts' => gift_catalog()]);
}

if (preg_match('#^gifts/send/([\w-]+)$#', $route, $m) && $method === 'POST') {
    $user = require_user();
    $data = body();
    $gift = grant_gift($user['id'], $m[1], str_in($data, 'giftId'), str_in($data, 'note'), (bool) ($data['anonymous'] ?? false));
    $target = user_by_id($m[1]);
    if ($target) {
        push_events([$target['id']], ['type' => 'gift', 'gift' => $gift]);
    }
    ok(['gift' => $gift]);
}


if (preg_match('#^users/([\w-]+)$#', $route, $m) && $method === 'GET') {
    $viewer = require_user();
    $target = user_by_id($m[1]) ?: user_by_login($m[1]);
    if (!$target) {
        throw new ApiError(404, 'user_not_found', 'Пользователь не найден');
    }
    $profile = public_user($target);
    $profile['online'] = isset(online_map([$target['id']])[$target['id']]);
    $privacy = privacy_of($target['id']);
    $profile['lastSeenHidden'] = !$privacy['lastSeenVisible'];
    if (!$privacy['lastSeenVisible']) {
        $profile['lastSeen'] = null;
    }
    $profile['gifts'] = $privacy['giftsVisible'] ? (gifts_for([$target['id']])[$target['id']] ?? []) : [];
    $profile['giftsHidden'] = !$privacy['giftsVisible'];

    $stats = db()->prepare('SELECT COUNT(*) AS n FROM messages WHERE sender_id = ?');
    $stats->execute([$target['id']]);
    $profile['messageCount'] = (int) $stats->fetch()['n'];

    $since = $profile['createdAt'];
    $profile['joinedAgo'] = $since;
    $profile['viewerIsMe'] = $viewer['id'] === $target['id'];
    ok(['profile' => $profile]);
}


if ($route === 'stream') {
    $user = require_user();
    sse_stream($user['id']);
}


throw new ApiError(404, 'not_found', 'Маршрут не найден');

