<?php
declare(strict_types=1);

const TS_ROOT = __DIR__ . '/..';
const TS_DATA = TS_ROOT . '/data';

function ts_config(): array
{
    static $config = null;
    if ($config !== null) {
        return $config;
    }
    $file = TS_ROOT . '/config.php';
    $config = [
        'owner_login' => 'owner',
        'owner_password' => 'owner',
        'db_path' => TS_DATA . '/zayenmassage.sqlite',
        'app_name' => 'ZayenMassage',
        'app_tagline' => 'мессенджер',
        'db_name' => 'zayenmassage.sqlite',
        'donate_ton' => 'UQCPlWlN5YBMCmYps04PjsMNwgmY18GVxzZuLrz0Q_1tBvIm',
    ];
    if (is_file($file)) {
        $loaded = require $file;
        if (is_array($loaded)) {
            $config = array_merge($config, $loaded);
        }
    }
    return $config;
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $config = ts_config();
    if (!is_dir(dirname($config['db_path']))) {
        mkdir(dirname($config['db_path']), 0777, true);
    }
    $isNew = !is_file($config['db_path']);
    $pdo = new PDO('sqlite:' . $config['db_path'], null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA journal_mode = WAL');
    $pdo->exec('PRAGMA foreign_keys = ON');
    migrate($pdo);
    seed($pdo, $isNew);
    return $pdo;
}

function migrate(PDO $pdo): void
{
    $pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS users (
  id TEXT PRIMARY KEY,
  email TEXT NOT NULL UNIQUE,
  username TEXT NOT NULL UNIQUE,
  full_name TEXT NOT NULL,
  password_hash TEXT NOT NULL,
  avatar_color TEXT NOT NULL DEFAULT '#651FFF',
  avatar_emoji TEXT NOT NULL DEFAULT '',
  avatar_frame TEXT NOT NULL DEFAULT 'none',
  bio TEXT NOT NULL DEFAULT '',
  tags TEXT NOT NULL DEFAULT '',
  music TEXT NOT NULL DEFAULT '',
  role TEXT NOT NULL DEFAULT 'user',
  banned INTEGER NOT NULL DEFAULT 0,
  ban_reason TEXT NOT NULL DEFAULT '',
  followers INTEGER NOT NULL DEFAULT 0,
  created_at TEXT NOT NULL,
  last_seen TEXT NOT NULL
);
CREATE TABLE IF NOT EXISTS sessions (
  token TEXT PRIMARY KEY,
  user_id TEXT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  device TEXT NOT NULL DEFAULT '',
  created_at TEXT NOT NULL
);
CREATE TABLE IF NOT EXISTS rooms (
  id TEXT PRIMARY KEY,
  kind TEXT NOT NULL DEFAULT 'direct',
  title TEXT NOT NULL DEFAULT '',
  created_by TEXT,
  created_at TEXT NOT NULL
);
CREATE TABLE IF NOT EXISTS room_members (
  room_id TEXT NOT NULL REFERENCES rooms(id) ON DELETE CASCADE,
  user_id TEXT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  joined_at TEXT NOT NULL,
  PRIMARY KEY (room_id, user_id)
);
CREATE TABLE IF NOT EXISTS messages (
  id TEXT PRIMARY KEY,
  room_id TEXT NOT NULL REFERENCES rooms(id) ON DELETE CASCADE,
  sender_id TEXT NOT NULL REFERENCES users(id),
  text TEXT NOT NULL,
  kind TEXT NOT NULL DEFAULT 'text',
  created_at TEXT NOT NULL,
  read_at TEXT
);
CREATE INDEX IF NOT EXISTS idx_messages_room ON messages(room_id, created_at);
CREATE TABLE IF NOT EXISTS privacy (
  user_id TEXT PRIMARY KEY REFERENCES users(id) ON DELETE CASCADE,
  last_seen_visible INTEGER NOT NULL DEFAULT 1,
  read_receipts INTEGER NOT NULL DEFAULT 1,
  gifts_visible INTEGER NOT NULL DEFAULT 1
);
CREATE TABLE IF NOT EXISTS gifts (
  id TEXT PRIMARY KEY,
  slug TEXT NOT NULL UNIQUE,
  name TEXT NOT NULL,
  emoji TEXT NOT NULL,
  gradient TEXT NOT NULL,
  price INTEGER NOT NULL DEFAULT 0,
  rarity TEXT NOT NULL DEFAULT 'common',
  active INTEGER NOT NULL DEFAULT 1,
  created_at TEXT NOT NULL
);
CREATE TABLE IF NOT EXISTS gift_grants (
  id TEXT PRIMARY KEY,
  gift_id TEXT NOT NULL REFERENCES gifts(id) ON DELETE CASCADE,
  from_user_id TEXT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  to_user_id TEXT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  note TEXT NOT NULL DEFAULT '',
  anonymous INTEGER NOT NULL DEFAULT 0,
  price INTEGER NOT NULL DEFAULT 0,
  created_at TEXT NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_grants_to ON gift_grants(to_user_id, created_at);
CREATE TABLE IF NOT EXISTS events (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  actor_id TEXT,
  action TEXT NOT NULL,
  detail TEXT NOT NULL DEFAULT '',
  created_at TEXT NOT NULL
);
CREATE TABLE IF NOT EXISTS settings (
  key TEXT PRIMARY KEY,
  value TEXT NOT NULL
);
CREATE TABLE IF NOT EXISTS channels (
  id TEXT PRIMARY KEY,
  owner_id TEXT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  slug TEXT NOT NULL UNIQUE,
  title TEXT NOT NULL,
  about TEXT NOT NULL DEFAULT '',
  avatar_path TEXT NOT NULL DEFAULT '',
  color TEXT NOT NULL DEFAULT '#651FFF',
  created_at TEXT NOT NULL
);
CREATE TABLE IF NOT EXISTS channel_subs (
  channel_id TEXT NOT NULL REFERENCES channels(id) ON DELETE CASCADE,
  user_id TEXT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  created_at TEXT NOT NULL,
  PRIMARY KEY (channel_id, user_id)
);
CREATE TABLE IF NOT EXISTS channel_posts (
  id TEXT PRIMARY KEY,
  channel_id TEXT NOT NULL REFERENCES channels(id) ON DELETE CASCADE,
  author_id TEXT NOT NULL REFERENCES users(id),
  text TEXT NOT NULL,
  views INTEGER NOT NULL DEFAULT 0,
  created_at TEXT NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_posts_channel ON channel_posts(channel_id, created_at);
CREATE TABLE IF NOT EXISTS presence (
  user_id TEXT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  device TEXT NOT NULL DEFAULT '',
  seen_at TEXT NOT NULL,
  PRIMARY KEY (user_id, device)
);
SQL);
}

function seed(PDO $pdo, bool $isNew): void
{
    ts_seed_gifts($pdo);
    ts_seed_owner($pdo);
}

function ts_seed_owner_impl(PDO $pdo): void
{
    $count = (int) $pdo->query('SELECT COUNT(*) AS n FROM users')->fetch()['n'];
    if ($count > 0) {
        return;
    }
    $config = ts_config();
    $login = (string) ($config['owner_login'] ?? 'owner');
    $password = (string) ($config['owner_password'] ?? 'owner');
    $id = new_id('usr');
    $ts = now();
    $pdo->prepare(
        'INSERT INTO users (id, email, username, full_name, password_hash, avatar_color, created_at, last_seen, role)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    )->execute([
        $id,
        mb_strtolower($login) . '@zayenmassage.local',
        mb_strtolower($login),
        'Владелец',
        hash_password($password),
        '#651FFF',
        $ts,
        $ts,
        'owner',
    ]);
    $pdo->prepare('INSERT OR IGNORE INTO privacy (user_id) VALUES (?)')->execute([$id]);
    $room = ensure_general_room();
    $pdo->prepare('INSERT OR IGNORE INTO room_members (room_id, user_id, joined_at) VALUES (?, ?, ?)')
        ->execute([$room['id'], $id, $ts]);
}

function ts_seed_gifts(PDO $pdo): void
{
    $count = (int) $pdo->query('SELECT COUNT(*) AS n FROM gifts')->fetch()['n'];
    if ($count > 0) {
        return;
    }
    $catalog = [
        ['heart', 'Сердце', '💖', 'linear-gradient(135deg,#ff6b9d,#c026d3)', 10, 'common'],
        ['rose', 'Роза', '🌹', 'linear-gradient(135deg,#f43f5e,#7f1d1d)', 25, 'common'],
        ['teddy', 'Мишка', '🧸', 'linear-gradient(135deg,#f59e0b,#b45309)', 50, 'common'],
        ['cupcake', 'Капкейк', '🧁', 'linear-gradient(135deg,#fbcfe8,#f472b6)', 40, 'common'],
        ['star', 'Звезда', '⭐', 'linear-gradient(135deg,#fde047,#f59e0b)', 80, 'rare'],
        ['rocket', 'Ракета', '🚀', 'linear-gradient(135deg,#38bdf8,#4f46e5)', 150, 'rare'],
        ['diamond', 'Алмаз', '💎', 'linear-gradient(135deg,#67e8f9,#3b82f6)', 300, 'epic'],
        ['crown', 'Корона', '👑', 'linear-gradient(135deg,#fcd34d,#d97706)', 500, 'epic'],
        ['crystal', 'Кристалл', '🔮', 'linear-gradient(135deg,#a78bfa,#6d28d9)', 750, 'legendary'],
        ['unicorn', 'Единорог', '🦄', 'linear-gradient(135deg,#f0abfc,#8b5cf6)', 1000, 'legendary'],
    ];
    $stmt = $pdo->prepare(
        'INSERT INTO gifts (id, slug, name, emoji, gradient, price, rarity, active, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?)'
    );
    $now = now();
    foreach ($catalog as $item) {
        $stmt->execute([new_id('gift'), $item[0], $item[1], $item[2], $item[3], $item[4], $item[5], $now]);
    }
}


function now(string $modify = ''): string
{
    $ts = new DateTimeImmutable('now', new DateTimeZone('Europe/Moscow'));
    if ($modify !== '') {
        $ts = $ts->modify($modify);
    }
    return $ts->format('Y-m-d\TH:i:s.000P');
}

function new_id(string $prefix): string
{
    return $prefix . '_' . bin2hex(random_bytes(9));
}

function hash_password(string $password): string
{
    $salt = random_bytes(16);
    $hash = hash_pbkdf2('sha256', $password, $salt, 120000, 64, true);
    return 'pbkdf2$' . bin2hex($salt) . '$' . bin2hex($hash);
}

function verify_password(string $password, string $stored): bool
{
    $parts = explode('$', $stored);
    if (count($parts) !== 3 || $parts[0] !== 'pbkdf2') {
        return false;
    }
    $salt = hex2bin($parts[1]);
    $expected = hex2bin($parts[2]);
    $actual = hash_pbkdf2('sha256', $password, $salt, 120000, 64, true);
    return hash_equals($expected, $actual);
}

function new_token(): string
{
    return bin2hex(random_bytes(24));
}

function audit(?string $actorId, string $action, string $detail = ''): void
{
    try {
        $stmt = db()->prepare('INSERT INTO events (actor_id, action, detail, created_at) VALUES (?, ?, ?, ?)');
        $stmt->execute([$actorId, $action, $detail, now()]);
    } catch (Throwable $e) {
    }
}

function setting(string $key, ?string $default = null): ?string
{
    $stmt = db()->prepare('SELECT value FROM settings WHERE key = ?');
    $stmt->execute([$key]);
    $row = $stmt->fetch();
    return $row ? $row['value'] : $default;
}

function set_setting(string $key, string $value): void
{
    $stmt = db()->prepare('INSERT INTO settings (key, value) VALUES (?, ?) ON CONFLICT(key) DO UPDATE SET value = excluded.value');
    $stmt->execute([$key, $value]);
}


const USERNAME_RE = '/^[A-Za-z0-9._-]{3,32}$/';

function user_by_id(string $id): ?array
{
    $stmt = db()->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function user_by_login(string $login): ?array
{
    $value = mb_strtolower(trim($login));
    $value = ltrim($value, '@');
    $stmt = db()->prepare('SELECT * FROM users WHERE email = ? OR username = ?');
    $stmt->execute([$value, $value]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function privacy_of(string $userId): array
{
    $stmt = db()->prepare('SELECT * FROM privacy WHERE user_id = ?');
    $stmt->execute([$userId]);
    $row = $stmt->fetch();
    if (!$row) {
        return ['lastSeenVisible' => true, 'readReceipts' => true, 'giftsVisible' => true];
    }
    return [
        'lastSeenVisible' => (int) $row['last_seen_visible'] === 1,
        'readReceipts' => (int) $row['read_receipts'] === 1,
        'giftsVisible' => (int) $row['gifts_visible'] === 1,
    ];
}

function initials_of(string $name): string
{
    $parts = preg_split('/\s+/u', trim($name)) ?: [];
    $parts = array_values(array_filter($parts));
    $out = '';
    foreach (array_slice($parts, 0, 2) as $part) {
        $out .= mb_strtoupper(mb_substr($part, 0, 1));
    }
    return $out !== '' ? $out : '?';
}

function tags_of(array $row): array
{
    $raw = trim((string) ($row['tags'] ?? ''));
    if ($raw === '') {
        return [];
    }
    $tags = array_map(static fn ($t) => trim(ltrim($t, '#')), preg_split('/[,\s]+/u', $raw) ?: []);
    return array_values(array_filter($tags, static fn ($t) => $t !== ''));
}

function public_user(array $row): array
{
    $online = isset($GLOBALS['__online'][$row['id']]);
    return [
        'id' => $row['id'],
        'username' => $row['username'],
        'fullName' => $row['full_name'],
        'avatarColor' => $row['avatar_color'],
        'avatarEmoji' => $row['avatar_emoji'] ?? '',
        'avatarFrame' => $row['avatar_frame'] ?? 'none',
        'bio' => $row['bio'],
        'tags' => tags_of($row),
        'music' => $row['music'] ?? '',
        'followers' => (int) ($row['followers'] ?? 0),
        'createdAt' => $row['created_at'],
        'lastSeen' => $row['last_seen'],
        'online' => $online,
        'role' => $row['role'] ?? 'user',
        'banned' => (int) ($row['banned'] ?? 0) === 1,
        'initials' => initials_of($row['full_name'] ?: $row['username']),
    ];
}

function public_me(array $row): array
{
    $user = public_user($row);
    $privacy = privacy_of($row['id']);
    $user['email'] = $row['email'];
    $user['privateEmail'] = true;
    $user['lastSeen'] = $privacy['lastSeenVisible'] ? $user['lastSeen'] : null;
    $user['lastSeenHidden'] = !$privacy['lastSeenVisible'];
    $user['privacy'] = $privacy;
    return $user;
}

function palette_for(string $seed): string
{
    $palette = ['#651FFF', '#2F6BFF', '#26A69A', '#EF5350', '#AB47BC', '#FFA726', '#5C6BC0', '#8D6E63'];
    return $palette[abs(crc32($seed)) % count($palette)];
}

function create_user(string $email, string $username, string $fullName, string $password, string $role = 'user'): array
{
    $pdo = db();
    $id = new_id('usr');
    $ts = now();
    $stmt = $pdo->prepare(
        'INSERT INTO users (id, email, username, full_name, password_hash, avatar_color, created_at, last_seen, role)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $id,
        mb_strtolower($email),
        mb_strtolower($username),
        trim($fullName),
        hash_password($password),
        palette_for($username),
        $ts,
        $ts,
        $role,
    ]);
    $pdo->prepare('INSERT OR IGNORE INTO privacy (user_id) VALUES (?)')->execute([$id]);
    ensure_general_room();
    join_general($id);
    return user_by_id($id);
}


function heartbeat(string $userId, string $device = ''): void
{
    $stmt = db()->prepare('UPDATE users SET last_seen = ? WHERE id = ?');
    $stmt->execute([now(), $userId]);
    $pdo = db();
    $pdo->prepare('DELETE FROM presence WHERE user_id = ? AND device <> ?')->execute([$userId, $device]);
    $pdo->prepare('INSERT INTO presence (user_id, device, seen_at) VALUES (?, ?, ?) ON CONFLICT(user_id, device) DO UPDATE SET seen_at = excluded.seen_at')
        ->execute([$userId, $device, now()]);
}

function online_map(array $ids): array
{
    $map = [];
    if (!$ids) {
        return $map;
    }
    $cutoff = now('-25 seconds');
    $in = implode(',', array_fill(0, count($ids), '?'));
    $stmt = db()->prepare("SELECT DISTINCT user_id FROM presence WHERE seen_at > ? AND user_id IN ($in)");
    $stmt->execute(array_merge([$cutoff], array_values($ids)));
    foreach ($stmt->fetchAll() as $row) {
        $map[$row['user_id']] = true;
    }
    return $map;
}
