<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

function ts_seed_owner(PDO $pdo): void
{
    ts_seed_owner_impl($pdo);
}


function ensure_general_room(): array
{
    $stmt = db()->query("SELECT * FROM rooms WHERE kind = 'general' LIMIT 1");
    $room = $stmt->fetch();
    if ($room) {
        return $room;
    }
    $id = new_id('room');
    db()->prepare("INSERT INTO rooms (id, kind, title, created_at) VALUES (?, 'general', ?, ?)")
        ->execute([$id, 'Общий чат', now()]);
    return db()->query("SELECT * FROM rooms WHERE id = " . db()->quote($id))->fetch();
}

function join_general(string $userId): void
{
    $room = ensure_general_room();
    db()->prepare('INSERT OR IGNORE INTO room_members (room_id, user_id, joined_at) VALUES (?, ?, ?)')
        ->execute([$room['id'], $userId, now()]);
}

function room_members_ids(string $roomId): array
{
    $stmt = db()->prepare('SELECT user_id FROM room_members WHERE room_id = ?');
    $stmt->execute([$roomId]);
    return array_column($stmt->fetchAll(), 'user_id');
}

function room_for_user(string $roomId, string $userId): ?array
{
    $stmt = db()->prepare('SELECT r.* FROM rooms r JOIN room_members m ON m.room_id = r.id WHERE r.id = ? AND m.user_id = ?');
    $stmt->execute([$roomId, $userId]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function gifts_for(array $userIds): array
{
    if (!$userIds) {
        return [];
    }
    $in = implode(',', array_fill(0, count($userIds), '?'));
    $stmt = db()->prepare(
        "SELECT g.id, g.slug, g.name, g.emoji, g.gradient, g.price, g.rarity,
                gg.to_user_id, gg.from_user_id, gg.anonymous, gg.created_at, gg.note
         FROM gift_grants gg JOIN gifts g ON g.id = gg.gift_id
         WHERE gg.to_user_id IN ($in) ORDER BY gg.created_at DESC LIMIT 500"
    );
    $stmt->execute(array_values($userIds));
    $byUser = [];
    foreach ($stmt->fetchAll() as $row) {
        $byUser[$row['to_user_id']][] = [
            'id' => $row['id'],
            'slug' => $row['slug'],
            'name' => $row['name'],
            'emoji' => $row['emoji'],
            'gradient' => $row['gradient'],
            'price' => (int) $row['price'],
            'rarity' => $row['rarity'],
            'createdAt' => $row['created_at'],
            'anonymous' => (int) $row['anonymous'] === 1,
            'fromUserId' => (int) $row['anonymous'] === 1 ? null : $row['from_user_id'],
        ];
    }
    return $byUser;
}

function room_view(array $room, string $userId): array
{
    $pdo = db();
    $stmt = $pdo->prepare('SELECT u.* FROM users u JOIN room_members m ON m.user_id = u.id WHERE m.room_id = ?');
    $stmt->execute([$room['id']]);
    $members = $stmt->fetchAll();
    $others = array_values(array_filter($members, static fn ($m) => $m['id'] !== $userId));

    $online = online_map(array_column($members, 'id'));
    $gifts = gifts_for(array_column($members, 'id'));

    $lastStmt = $pdo->prepare('SELECT * FROM messages WHERE room_id = ? ORDER BY created_at DESC LIMIT 1');
    $lastStmt->execute([$room['id']]);
    $last = $lastStmt->fetch();

    $unreadStmt = $pdo->prepare('SELECT COUNT(*) AS n FROM messages WHERE room_id = ? AND sender_id <> ? AND read_at IS NULL');
    $unreadStmt->execute([$room['id'], $userId]);
    $unread = (int) $unreadStmt->fetch()['n'];

    $peerRow = $others[0] ?? null;
    $peer = null;
    if ($peerRow) {
        $peer = public_user($peerRow);
        $peer['online'] = isset($online[$peerRow['id']]);
        $peer['privacy'] = privacy_of($peerRow['id']);
        $peer['gifts'] = $gifts[$peerRow['id']] ?? [];
        if (!$peer['privacy']['lastSeenVisible']) {
            $peer['lastSeen'] = null;
            $peer['lastSeenHidden'] = true;
        }
    }

    $title = $room['kind'] === 'general'
        ? 'Общий чат'
        : ($room['kind'] === 'direct' ? ($peerRow['full_name'] ?? $room['title']) : $room['title']);

    return [
        'id' => $room['id'],
        'kind' => $room['kind'],
        'title' => $title,
        'avatarColor' => $room['kind'] === 'general' ? '#2F6BFF' : ($peerRow['avatar_color'] ?? '#651FFF'),
        'avatarEmoji' => $room['kind'] === 'general' ? '🛰' : ($peerRow['avatar_emoji'] ?? ''),
        'avatarFrame' => $peerRow['avatar_frame'] ?? 'none',
        'members' => array_map(static function ($m) use ($gifts) {
            $user = public_user($m);
            $user['gifts'] = $gifts[$m['id']] ?? [];
            return $user;
        }, array_values(array_filter($members, static fn ($m) => $m['id'] !== $userId))),
        'peer' => $peer,
        'online' => $room['kind'] === 'general' ? (bool) $online : (bool) $peerRow && isset($online[$peerRow['id']]),
        'lastMessage' => $last ? ['text' => $last['text'], 'senderId' => $last['sender_id'], 'createdAt' => $last['created_at']] : null,
        'unread' => $unread,
        'createdAt' => $room['created_at'],
    ];
}

function list_rooms(string $userId): array
{
    $stmt = db()->prepare('SELECT r.* FROM rooms r JOIN room_members m ON m.room_id = r.id WHERE m.user_id = ? ORDER BY r.created_at');
    $stmt->execute([$userId]);
    return array_map(static fn ($room) => room_view($room, $userId), $stmt->fetchAll());
}

function open_direct(string $userId, string $ref): array
{
    $peer = user_by_login($ref) ?: user_by_id($ref);
    if (!$peer) {
        throw new ApiError(404, 'user_not_found', 'Пользователь не найден');
    }
    if ($peer['id'] === $userId) {
        throw new ApiError(400, 'self_chat', 'Нельзя открыть чат с самим собой');
    }
    $stmt = db()->prepare(
        "SELECT r.* FROM rooms r
         JOIN room_members a ON a.room_id = r.id AND a.user_id = ?
         JOIN room_members b ON b.room_id = r.id AND b.user_id = ?
         WHERE r.kind = 'direct' LIMIT 1"
    );
    $stmt->execute([$userId, $peer['id']]);
    $existing = $stmt->fetch();
    if ($existing) {
        return $existing;
    }
    $pdo = db();
    $id = new_id('room');
    $pdo->beginTransaction();
    $pdo->prepare("INSERT INTO rooms (id, kind, title, created_by, created_at) VALUES (?, 'direct', ?, ?, ?)")
        ->execute([$id, $peer['full_name'], $userId, now()]);
    $pdo->prepare('INSERT INTO room_members (room_id, user_id, joined_at) VALUES (?, ?, ?)')->execute([$id, $userId, now()]);
    $pdo->prepare('INSERT INTO room_members (room_id, user_id, joined_at) VALUES (?, ?, ?)')->execute([$id, $peer['id'], now()]);
    $pdo->commit();
    $stmt->execute([$userId, $peer['id']]);
    return $stmt->fetch();
}

function create_group(string $userId, string $title, array $members): array
{
    $pdo = db();
    $id = new_id('room');
    $pdo->beginTransaction();
    $pdo->prepare("INSERT INTO rooms (id, kind, title, created_by, created_at) VALUES (?, 'group', ?, ?, ?)")
        ->execute([$id, $title, $userId, now()]);
    $pdo->prepare('INSERT INTO room_members (room_id, user_id, joined_at) VALUES (?, ?, ?)')->execute([$id, $userId, now()]);
    foreach ($members as $ref) {
        $member = user_by_login((string) $ref);
        if ($member) {
            $pdo->prepare('INSERT OR IGNORE INTO room_members (room_id, user_id, joined_at) VALUES (?, ?, ?)')
                ->execute([$id, $member['id'], now()]);
        }
    }
    $pdo->commit();
    return room_for_user($id, $userId) ?? [];
}


function message_view(array $row, array $cache = []): array
{
    $sender = $cache[$row['sender_id']] ?? user_by_id($row['sender_id']);
    return [
        'id' => $row['id'],
        'roomId' => $row['room_id'],
        'senderId' => $row['sender_id'],
        'sender' => $sender ? public_user($sender) : null,
        'text' => $row['text'],
        'kind' => $row['kind'],
        'createdAt' => $row['created_at'],
        'readAt' => $row['read_at'],
    ];
}

function list_messages(string $roomId): array
{
    $stmt = db()->prepare('SELECT * FROM messages WHERE room_id = ? ORDER BY created_at ASC LIMIT 500');
    $stmt->execute([$roomId]);
    $rows = $stmt->fetchAll();
    $cache = [];
    foreach ($rows as $row) {
        if (!isset($cache[$row['sender_id']])) {
            $cache[$row['sender_id']] = user_by_id($row['sender_id']);
        }
    }
    return array_map(static fn ($row) => message_view($row, $cache), $rows);
}

function add_message(string $roomId, string $userId, string $text, string $kind = 'text'): array
{
    $clean = trim($text);
    if ($clean === '') {
        throw new ApiError(400, 'empty_message', 'Пустое сообщение');
    }
    if (mb_strlen($clean) > 4000) {
        throw new ApiError(400, 'message_too_long', 'Слишком длинное сообщение');
    }
    $id = new_id('msg');
    db()->prepare('INSERT INTO messages (id, room_id, sender_id, text, kind, created_at) VALUES (?, ?, ?, ?, ?, ?)')
        ->execute([$id, $roomId, $userId, $clean, $kind, now()]);
    $stmt = db()->prepare('SELECT * FROM messages WHERE id = ?');
    $stmt->execute([$id]);
    return message_view($stmt->fetch());
}

function mark_read(string $roomId, string $userId): void
{
    db()->prepare('UPDATE messages SET read_at = ? WHERE room_id = ? AND sender_id <> ? AND read_at IS NULL')
        ->execute([now(), $roomId, $userId]);
}

function delete_message(string $messageId, string $userId): ?array
{
    $stmt = db()->prepare('SELECT * FROM messages WHERE id = ?');
    $stmt->execute([$messageId]);
    $row = $stmt->fetch();
    if (!$row) {
        return null;
    }
    if ($row['sender_id'] !== $userId && !is_owner($userId)) {
        return null;
    }
    db()->prepare('DELETE FROM messages WHERE id = ?')->execute([$messageId]);
    return $row;
}

function search_users(string $query, string $excludeId): array
{
    $needle = mb_strtolower(trim($query));
    if ($needle === '') {
        return [];
    }
    $stmt = db()->query('SELECT * FROM users WHERE banned = 0 ORDER BY last_seen DESC LIMIT 300');
    $out = [];
    foreach ($stmt->fetchAll() as $row) {
        if ($row['id'] === $excludeId) {
            continue;
        }
        $haystack = mb_strtolower($row['username'] . ' ' . $row['full_name']);
        if (str_contains($haystack, $needle) || str_contains(str_replace('ё', 'е', $haystack), str_replace('ё', 'е', $needle))) {
            $out[] = public_user($row);
        }
        if (count($out) >= 20) {
            break;
        }
    }
    return $out;
}


function gift_catalog(bool $onlyActive = true): array
{
    $sql = 'SELECT * FROM gifts' . ($onlyActive ? ' WHERE active = 1' : '') . ' ORDER BY price ASC';
    $rows = db()->query($sql)->fetchAll();
    return array_map(static fn ($row) => [
        'id' => $row['id'],
        'slug' => $row['slug'],
        'name' => $row['name'],
        'emoji' => $row['emoji'],
        'gradient' => $row['gradient'],
        'price' => (int) $row['price'],
        'rarity' => $row['rarity'],
        'active' => (int) $row['active'] === 1,
    ], $rows);
}

function grant_gift(string $fromId, string $toId, string $giftId, string $note = '', bool $anonymous = false): array
{
    $stmt = db()->prepare('SELECT * FROM gifts WHERE id = ? AND active = 1');
    $stmt->execute([$giftId]);
    $gift = $stmt->fetch();
    if (!$gift) {
        throw new ApiError(404, 'gift_not_found', 'Подарок не найден');
    }
    if (!user_by_id($toId)) {
        throw new ApiError(404, 'user_not_found', 'Получатель не найден');
    }
    $id = new_id('gr');
    db()->prepare('INSERT INTO gift_grants (id, gift_id, from_user_id, to_user_id, note, anonymous, price, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([$id, $giftId, $fromId, $toId, mb_substr($note, 0, 140), $anonymous ? 1 : 0, (int) $gift['price'], now()]);
    audit($fromId, 'gift_sent', $gift['name'] . ' → ' . $toId);
    return [
        'id' => $id,
        'slug' => $gift['slug'],
        'name' => $gift['name'],
        'emoji' => $gift['emoji'],
        'gradient' => $gift['gradient'],
        'price' => (int) $gift['price'],
        'rarity' => $gift['rarity'],
        'anonymous' => $anonymous,
        'createdAt' => now(),
    ];
}


function channel_slug(string $title): string
{
    $map = [
        'а'=>'a','б'=>'b','в'=>'v','г'=>'g','д'=>'d','е'=>'e','ё'=>'e','ж'=>'zh','з'=>'z','и'=>'i','й'=>'y',
        'к'=>'k','л'=>'l','м'=>'m','н'=>'n','о'=>'o','п'=>'p','р'=>'r','с'=>'s','т'=>'t','у'=>'u','ф'=>'f',
        'х'=>'h','ц'=>'c','ч'=>'ch','ш'=>'sh','щ'=>'sch','ъ'=>'','ы'=>'y','ь'=>'','э'=>'e','ю'=>'yu','я'=>'ya',
    ];
    $slug = mb_strtolower(trim($title));
    $slug = strtr($slug, $map);
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?: '';
    $slug = trim($slug, '-');
    if ($slug === '') {
        $slug = 'channel';
    }
    $base = mb_substr($slug, 0, 24);
    $slug = $base;
    $i = 1;
    while (db()->query('SELECT 1 FROM channels WHERE slug = ' . db()->quote($slug))->fetch()) {
        $i++;
        $slug = $base . '-' . $i;
    }
    return $slug;
}

function channel_view(array $row, string $viewerId): array
{
    $pdo = db();
    $subs = $pdo->prepare('SELECT COUNT(*) AS n FROM channel_subs WHERE channel_id = ?');
    $subs->execute([$row['id']]);
    $isSub = $pdo->prepare('SELECT 1 FROM channel_subs WHERE channel_id = ? AND user_id = ?');
    $isSub->execute([$row['id'], $viewerId]);
    $posts = $pdo->prepare('SELECT COUNT(*) AS n FROM channel_posts WHERE channel_id = ?');
    $posts->execute([$row['id']]);
    $views = $pdo->prepare('SELECT COALESCE(SUM(views),0) AS n FROM channel_posts WHERE channel_id = ?');
    $views->execute([$row['id']]);

    return [
        'id' => $row['id'],
        'slug' => $row['slug'],
        'title' => $row['title'],
        'about' => $row['about'],
        'avatarPath' => $row['avatar_path'],
        'color' => $row['color'],
        'ownerId' => $row['owner_id'],
        'createdAt' => $row['created_at'],
        'subscribers' => (int) $subs->fetch()['n'],
        'posts' => (int) $posts->fetch()['n'],
        'views' => (int) $views->fetch()['n'],
        'subscribed' => (bool) $isSub->fetch(),
    ];
}

function channel_by_ref(string $ref): ?array
{
    $stmt = db()->prepare('SELECT * FROM channels WHERE id = ? OR slug = ?');
    $stmt->execute([$ref, mb_strtolower($ref)]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function create_channel(string $ownerId, string $title, string $about, string $avatarPath, string $color): array
{
    $id = new_id('ch');
    $slug = channel_slug($title);
    db()->prepare('INSERT INTO channels (id, owner_id, slug, title, about, avatar_path, color, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([$id, $ownerId, $slug, mb_substr(trim($title), 0, 60), mb_substr(trim($about), 0, 240), $avatarPath, $color ?: '#651FFF', now()]);
    db()->prepare('INSERT OR IGNORE INTO channel_subs (channel_id, user_id, created_at) VALUES (?, ?, ?)')
        ->execute([$id, $ownerId, now()]);
    audit($ownerId, 'channel_create', $slug);
    return channel_by_ref($id);
}

function list_channels(string $viewerId, string $mode = 'mine'): array
{
    $pdo = db();
    if ($mode === 'subscribed') {
        $sql = 'SELECT c.* FROM channels c JOIN channel_subs s ON s.channel_id = c.id WHERE s.user_id = ? ORDER BY c.created_at DESC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$viewerId]);
    } elseif ($mode === 'all') {
        $stmt = $pdo->query('SELECT c.* FROM channels c ORDER BY c.created_at DESC LIMIT 60');
    } else {
        $stmt = $pdo->prepare('SELECT * FROM channels WHERE owner_id = ? ORDER BY created_at DESC');
        $stmt->execute([$viewerId]);
    }
    return array_map(static fn ($row) => channel_view($row, $viewerId), $stmt->fetchAll());
}

function toggle_subscription(string $channelId, string $userId): array
{
    $stmt = db()->prepare('SELECT 1 FROM channel_subs WHERE channel_id = ? AND user_id = ?');
    $stmt->execute([$channelId, $userId]);
    $has = (bool) $stmt->fetch();
    if ($has) {
        db()->prepare('DELETE FROM channel_subs WHERE channel_id = ? AND user_id = ?')->execute([$channelId, $userId]);
    } else {
        db()->prepare('INSERT OR IGNORE INTO channel_subs (channel_id, user_id, created_at) VALUES (?, ?, ?)')
            ->execute([$channelId, $userId, now()]);
    }
    $row = db()->prepare('SELECT * FROM channels WHERE id = ?');
    $row->execute([$channelId]);
    return channel_view($row->fetch(), $userId);
}

function channel_posts(string $channelId, string $viewerId): array
{
    $stmt = db()->prepare('SELECT p.*, u.username, u.full_name, u.avatar_color FROM channel_posts p JOIN users u ON u.id = p.author_id WHERE p.channel_id = ? ORDER BY p.created_at DESC LIMIT 200');
    $stmt->execute([$channelId]);
    return array_map(static fn ($row) => [
        'id' => $row['id'],
        'text' => $row['text'],
        'views' => (int) $row['views'],
        'createdAt' => $row['created_at'],
        'author' => ['fullName' => $row['full_name'], 'username' => $row['username'], 'avatarColor' => $row['avatar_color']],
    ], $stmt->fetchAll());
}

function add_channel_post(string $channelId, string $authorId, string $text): array
{
    $clean = trim($text);
    if ($clean === '') {
        throw new ApiError(400, 'empty_post', 'Пустой пост');
    }
    $id = new_id('post');
    db()->prepare('INSERT INTO channel_posts (id, channel_id, author_id, text, created_at) VALUES (?, ?, ?, ?, ?)')
        ->execute([$id, $channelId, $authorId, mb_substr($clean, 0, 4000), now()]);
    return ['id' => $id, 'text' => $clean, 'views' => 0, 'createdAt' => now()];
}