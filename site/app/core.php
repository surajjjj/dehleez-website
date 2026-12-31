<?php
declare(strict_types=1);
define('ROOT', dirname(__DIR__));
define('STORE', getenv('SITE_STORAGE') ?: ROOT . '/storage');
define('UPLOADS', getenv('SITE_UPLOADS') ?: ROOT . '/public/uploads');
date_default_timezone_set('Asia/Kolkata');

class Stop extends Exception {}
function fail(string $msg, int $code = 400): never { throw new Stop($msg, $code); }

function cfg(string $k, $default = null) {
    static $c = null;
    if ($c === null) $c = is_file(STORE . '/config.php') ? (array) require STORE . '/config.php' : [];
    return $c[$k] ?? $default;
}
function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $opt = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false, PDO::ATTR_STRINGIFY_FETCHES => false];
    if (cfg('db_name')) {
        $pdo = new PDO('mysql:host=' . cfg('db_host', '127.0.0.1') . ';dbname=' . cfg('db_name') . ';charset=utf8mb4', cfg('db_user'), cfg('db_pass'), $opt);
    } else {
        if (!is_dir(STORE)) mkdir(STORE, 0750, true);
        $pdo = new PDO('sqlite:' . STORE . '/site.sqlite', null, null, $opt);
        $pdo->exec('PRAGMA journal_mode=WAL; PRAGMA busy_timeout=5000;');
    }
    install($pdo);
    return $pdo;
}
function is_mysql(): bool { return (bool) cfg('db_name'); }
function q(string $sql, array $p = []): PDOStatement { $s = db()->prepare($sql); $s->execute(array_values($p)); return $s; }
function rows(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }
function row(string $sql, array $p = []): ?array { return q($sql, $p)->fetch() ?: null; }
function now(): string { return date('Y-m-d H:i:s'); }

/* Column types: i whole number, f decimal, s short text, t long text, j list or object stored as JSON */
const TABLES = [
    'properties' => ['slug'=>'s','title'=>'s','kind'=>'s','status'=>'s','published'=>'i','featured'=>'i','sort'=>'i','price'=>'i','price_note'=>'s','land_area'=>'f','land_unit'=>'s','built_area'=>'i','beds'=>'i','baths'=>'i','place'=>'s','state'=>'s','lat'=>'f','lng'=>'f','exact_location'=>'i','tags'=>'j','distances'=>'j','summary'=>'t','story'=>'t','utilities'=>'j','papers'=>'j','who_can_buy'=>'t','photos'=>'j','video'=>'s','brochure'=>'s','scene'=>'j','seo_title'=>'s','seo_desc'=>'t','sample'=>'i','views'=>'i','created'=>'s','updated'=>'s'],
    'enquiries' => ['type'=>'s','name'=>'s','phone'=>'s','email'=>'s','city'=>'s','message'=>'t','property_id'=>'i','budget'=>'s','plan'=>'j','stage'=>'s','follow_up'=>'s','notes'=>'j','source'=>'s','sample'=>'i','created'=>'s','updated'=>'s'],
    'visits' => ['property_id'=>'i','name'=>'s','phone'=>'s','email'=>'s','people'=>'i','date'=>'s','slot'=>'s','message'=>'t','status'=>'s','note_to_guest'=>'t','notes'=>'j','token'=>'s','sample'=>'i','created'=>'s','updated'=>'s'],
    'posts' => ['slug'=>'s','title'=>'s','excerpt'=>'t','body'=>'t','cover'=>'s','published'=>'i','date'=>'s','sample'=>'i','created'=>'s','updated'=>'s'],
    'users' => ['name'=>'s','email'=>'s','role'=>'s','pass'=>'s','active'=>'i','last_login'=>'s','created'=>'s','updated'=>'s'],
    'media' => ['src'=>'s','name'=>'s','type'=>'s','bytes'=>'i','created'=>'s'],
    'mail_log' => ['to_email'=>'s','subject'=>'s','status'=>'s','error'=>'t','created'=>'s'],
    'activity' => ['user_name'=>'s','what'=>'t','created'=>'s'],
    'attempts' => ['ip'=>'s','what'=>'s','at'=>'i'],
    'resets' => ['user_id'=>'i','hash'=>'s','expires'=>'i'],
];
function install(PDO $pdo): void {
    $flag = STORE . '/.installed'; $version = '2';
    if (is_file($flag) && trim((string) file_get_contents($flag)) === $version) return;
    $my = is_mysql();
    $map = $my ? ['i'=>'BIGINT NOT NULL DEFAULT 0','f'=>'DOUBLE NOT NULL DEFAULT 0','s'=>"VARCHAR(500) NOT NULL DEFAULT ''",'t'=>'LONGTEXT','j'=>'LONGTEXT']
               : ['i'=>'INTEGER NOT NULL DEFAULT 0','f'=>'REAL NOT NULL DEFAULT 0','s'=>"TEXT NOT NULL DEFAULT ''",'t'=>'TEXT','j'=>'TEXT'];
    foreach (TABLES as $t => $cols) {
        $d = [$my ? 'id INT AUTO_INCREMENT PRIMARY KEY' : 'id INTEGER PRIMARY KEY AUTOINCREMENT'];
        foreach ($cols as $c => $ty) $d[] = "$c {$map[$ty]}";
        $pdo->exec("CREATE TABLE IF NOT EXISTS $t (" . implode(', ', $d) . ')' . ($my ? ' CHARACTER SET utf8mb4' : ''));
    }
    /* A site that is already running gets the columns added since. */
    foreach (TABLES as $t => $cols) {
        $have = array_map(fn($r) => $my ? $r['Field'] : $r['name'], $pdo->query($my ? "SHOW COLUMNS FROM $t" : "PRAGMA table_info($t)")->fetchAll());
        foreach ($cols as $c => $ty) if (!in_array($c, $have, true)) $pdo->exec("ALTER TABLE $t ADD COLUMN $c {$map[$ty]}");
    }
    $pdo->exec('CREATE TABLE IF NOT EXISTS settings (k VARCHAR(60) PRIMARY KEY, v ' . ($my ? 'LONGTEXT' : 'TEXT') . ')');
    if (!$pdo->query('SELECT COUNT(*) c FROM settings')->fetch()['c']) seed($pdo);
    file_put_contents($flag, $version);
}
function pack_row(string $table, array $in): array {
    $out = [];
    foreach (TABLES[$table] as $c => $ty) {
        if (!array_key_exists($c, $in)) continue;
        $v = $in[$c];
        $out[$c] = match ($ty) {
            'i' => (int) (is_scalar($v) ? $v : 0),
            'f' => (float) (is_scalar($v) ? $v : 0),
            'j' => json_encode(is_array($v) ? $v : [], JSON_UNESCAPED_UNICODE),
            's' => mb_substr(trim(is_scalar($v) ? (string) $v : ''), 0, 490),
            default => mb_substr(trim(is_scalar($v) ? (string) $v : ''), 0, 60000),
        };
    }
    return $out;
}
function unpack_row(string $table, array $r): array {
    foreach (TABLES[$table] as $c => $ty) {
        if (!array_key_exists($c, $r)) continue;
        $r[$c] = match ($ty) { 'i' => (int) $r[$c], 'f' => (float) $r[$c], 'j' => json_decode((string) $r[$c], true) ?: [], default => (string) $r[$c] };
    }
    $r['id'] = (int) $r['id'];
    return $r;
}
function insert(string $t, array $in, ?PDO $pdo = null): int {
    $r = pack_row($t, $in); $pdo ??= db();
    $pdo->prepare("INSERT INTO $t (" . implode(',', array_keys($r)) . ') VALUES (' . implode(',', array_fill(0, count($r), '?')) . ')')->execute(array_values($r));
    return (int) $pdo->lastInsertId();
}
function update(string $t, int $id, array $in): void {
    $r = pack_row($t, $in);
    if ($r) q("UPDATE $t SET " . implode(',', array_map(fn($c) => "$c=?", array_keys($r))) . ' WHERE id=?', [...array_values($r), $id]);
}
function all(string $t, string $tail = 'ORDER BY id DESC', array $p = []): array { return array_map(fn($r) => unpack_row($t, $r), rows("SELECT * FROM $t $tail", $p)); }
function one(string $t, int $id): ?array { $r = row("SELECT * FROM $t WHERE id=?", [$id]); return $r ? unpack_row($t, $r) : null; }

function setting(string $k) {
    static $c = [];
    if (!isset($c[$k]) ) { $r = row('SELECT v FROM settings WHERE k=?', [$k]); $c[$k] = $r ? json_decode($r['v'], true) : null; }
    return $c[$k];
}
function save_setting(string $k, $v, ?PDO $pdo = null): void {
    $pdo ??= db(); $j = json_encode($v, JSON_UNESCAPED_UNICODE);
    $s = $pdo->prepare('SELECT k FROM settings WHERE k=?'); $s->execute([$k]);
    $pdo->prepare($s->fetch() ? 'UPDATE settings SET v=? WHERE k=?' : 'INSERT INTO settings (v,k) VALUES (?,?)')->execute([$j, $k]);
}
function seed(PDO $pdo): void {
    $s = json_decode(file_get_contents(ROOT . '/app/seed.json'), true);
    foreach ($s['settings'] as $k => $v) save_setting($k, $v, $pdo);
    $day = fn($n) => date('Y-m-d', strtotime("$n days"));
    foreach (['properties', 'posts', 'enquiries', 'visits'] as $t) foreach ($s[$t] as $i => $r) {
        $r['sample'] = 1; $r['created'] = isset($r['ago']) ? $day(-$r['ago']) . ' 11:20:00' : now(); $r['updated'] = $r['created'];
        if (isset($r['in'])) $r['date'] = $day($r['in']);
        if (isset($r['follow_in'])) $r['follow_up'] = $day($r['follow_in']);
        if ($t === 'visits') $r['token'] = bin2hex(random_bytes(16));
        if ($t === 'properties') $r['sort'] = $i;
        insert($t, $r, $pdo);
    }
}

/* Secrets such as the mail password are stored encrypted with a key that lives outside the database. */
function app_key(): string {
    $f = STORE . '/app.key';
    if (!is_file($f)) { file_put_contents($f, base64_encode(random_bytes(32))); @chmod($f, 0600); }
    return base64_decode(trim(file_get_contents($f)));
}
function lock_text(string $s): string { $n = random_bytes(24); return base64_encode($n . sodium_crypto_secretbox($s, $n, app_key())); }
function unlock_text(string $s): string { $b = base64_decode($s); if (strlen($b) < 40) return ''; return (string) @sodium_crypto_secretbox_open(substr($b, 24), substr($b, 0, 24), app_key()); }

function slugify(string $s): string { $s = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s) ?: ''), '-')); return substr($s ?: 'item', 0, 80); }
function unique_slug(string $t, string $want, int $id): string {
    $b = slugify($want); $s = $b; $i = 2;
    while (row("SELECT id FROM $t WHERE slug=? AND id<>?", [$s, $id])) $s = $b . '-' . $i++;
    return $s;
}
function client_ip(): string { return $_SERVER['REMOTE_ADDR'] ?? 'cli'; }
function throttle(string $what, int $max, int $secs, bool $count = true): void {
    q('DELETE FROM attempts WHERE at<?', [time() - 86400]);
    $n = (int) row('SELECT COUNT(*) c FROM attempts WHERE ip=? AND what=? AND at>?', [client_ip(), $what, time() - $secs])['c'];
    if ($n >= $max) fail('Too many tries. Wait ' . ceil($secs / 60) . ' minutes and try again.', 429);
    if ($count) insert('attempts', ['ip' => client_ip(), 'what' => $what, 'at' => time()]);
}
function base_url(): string {
    $b = setting('site')['url'] ?? '';
    if ($b) return rtrim($b, '/');
    $host = preg_replace('/[^a-z0-9.:\-]/i', '', $_SERVER['HTTP_HOST'] ?? 'localhost');
    return (is_https() ? 'https://' : 'http://') . $host;
}
function is_https(): bool { return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'; }
function h($s): string { return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function money(int $n): string {
    if ($n <= 0) return 'Price on request';
    if ($n >= 10000000) return '₹' . rtrim(rtrim(number_format($n / 10000000, 2), '0'), '.') . ' crore';
    if ($n >= 100000) return '₹' . rtrim(rtrim(number_format($n / 100000, 1), '0'), '.') . ' lakh';
    return '₹' . number_format($n);
}
function nice_date(string $d): string { return $d ? date('D, j M Y', strtotime($d)) : ''; }
