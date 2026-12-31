<?php
declare(strict_types=1);
const PUBLIC_KEYS = ['brand', 'look', 'contact', 'home', 'about', 'faqs', 'testimonials', 'pages', 'visits', 'seo', 'options'];
const ROLES = ['owner' => ['properties', 'enquiries', 'visits', 'posts', 'content', 'settings', 'users'], 'manager' => ['properties', 'enquiries', 'visits', 'posts', 'content'], 'sales' => ['enquiries', 'visits']];
const STAGES = ['new', 'contacted', 'visit', 'negotiating', 'won', 'lost'];

function user(): ?array {
    static $u = false;
    if ($u !== false) return $u;
    if (empty($_SESSION['uid'])) return $u = null;
    $r = one('users', (int) $_SESSION['uid']);
    if (!$r || !$r['active'] || !hash_equals(substr(hash('sha256', $r['pass']), 0, 16), $_SESSION['ph'] ?? '')) return $u = null;
    return $u = $r;
}
function need(string $area): array {
    $u = user() ?? fail('Please sign in.', 401);
    if (!in_array($area, ROLES[$u['role']] ?? [], true)) fail('Your login does not have access to this.', 403);
    return $u;
}
function sign_in(array $u): void { session_regenerate_id(true); $_SESSION['uid'] = $u['id']; $_SESSION['ph'] = substr(hash('sha256', $u['pass']), 0, 16); }
function me_out(?array $u): ?array { return $u ? ['id' => $u['id'], 'name' => $u['name'], 'email' => $u['email'], 'role' => $u['role'], 'can' => ROLES[$u['role']] ?? []] : null; }
function logit(string $w): void { insert('activity', ['user_name' => user()['name'] ?? 'Website', 'what' => $w, 'created' => now()]); }
function str(array $in, string $k, int $max = 490): string { $v = $in[$k] ?? ''; return mb_substr(trim(is_scalar($v) ? (string) $v : ''), 0, $max); }
function pass_ok(string $p): string { if (strlen($p) < 10) fail('Use a password of at least 10 characters.'); return password_hash($p, PASSWORD_DEFAULT); }
function setup_code(): string { $f = STORE . '/setup-code.txt'; if (!is_file($f)) { file_put_contents($f, strtoupper(bin2hex(random_bytes(4)))); @chmod($f, 0640); } return trim(file_get_contents($f)); }

/* ---------- website ---------- */
const PIECES = ['cottage', 'aframe', 'farmhouse', 'pool', 'garden', 'gazebo', 'parking', 'tree'];
const FURNITURE = ['sofa', 'armchair', 'coffee', 'tv', 'bed', 'single', 'side', 'wardrobe', 'dining', 'kitchen', 'stove', 'shelf', 'desk', 'rug', 'lamp', 'plant', 'art', 'tub', 'basin', 'toilet'];
function clean_room(array $i): array {
    $o = []; $n = fn($v, $m) => round(max(-$m, min($m, (float) (is_numeric($v) ? $v : 0))), 2); $s = (int) (is_numeric($i['s'] ?? 0) ? $i['s'] ?? 0 : 0); if ($s === 1 || $s === 2) $o['s'] = $s;
    if (isset($i['f']) && is_array($i['f'])) { $o['f'] = []; foreach (array_slice(array_values($i['f']), 0, 40) as $f) if (is_array($f) && in_array($f['t'] ?? '', FURNITURE, true)) $o['f'][] = ['t' => $f['t'], 'x' => $n($f['x'] ?? 0, 12), 'z' => $n($f['z'] ?? 0, 12), 'r' => $n($f['r'] ?? 0, 100), 'c' => max(0, min(5, (int) (is_numeric($f['c'] ?? 0) ? $f['c'] ?? 0 : 0)))]; }
    return $o;
}
function clean_items($l): array {
    $o = [];
    foreach (array_slice(is_array($l) ? array_values($l) : [], 0, 24) as $i) if (is_array($i) && in_array($i['type'] ?? '', PIECES, true)) $o[] = ['type' => $i['type'], 'x' => round(max(-500, min(500, (float) ($i['x'] ?? 0))), 1), 'z' => round(max(-500, min(500, (float) ($i['z'] ?? 0))), 1), 'r' => round((float) ($i['r'] ?? 0), 2)] + clean_room($i);
    return $o;
}
function clean_scene(array $s): array {
    $n = fn($k, $a, $b, $d) => max($a, min($b, (float) (is_numeric($s[$k] ?? null) ? $s[$k] : $d))); $side = fn($k, $d) => in_array($s[$k] ?? '', ['n', 's', 'e', 'w', 'none'], true) ? $s[$k] : $d;
    $shape = []; foreach (array_slice((array) ($s['shape'] ?? []), 0, 12) as $p) if (is_array($p) && count($p) === 2) $shape[] = [round(max(-400, min(400, (float) $p[0])), 1), round(max(-400, min(400, (float) $p[1])), 1)];
    if (count($shape) < 3) $shape = [[-30, -22], [30, -22], [30, 22], [-30, 22]];
    $pan = []; foreach (array_slice((array) ($s['panos'] ?? []), 0, 12) as $p) if (is_array($p) && clean_link((string) ($p['src'] ?? '')) !== '') $pan[] = ['src' => (string) $p['src'], 'title' => mb_substr((string) ($p['title'] ?? ''), 0, 80)];
    return ['on' => empty($s['on']) ? 0 : 1, 'shape' => $shape, 'slope' => $n('slope', 0, 45, 4), 'fall' => $side('fall', 's') === 'none' ? 's' : $side('fall', 's'), 'river' => $side('river', 'none'), 'river_gap' => $n('river_gap', 2, 200, 15), 'road' => $side('road', 'w'), 'forest' => $n('forest', 0, 100, 60), 'hills' => $n('hills', 0, 100, 60), 'plot_trees' => $n('plot_trees', 0, 100, 25), 'season' => (int) $n('season', 0, 3, 0), 'items' => clean_items($s['items'] ?? []), 'poster' => clean_link((string) ($s['poster'] ?? '')), 'model' => clean_link((string) ($s['model'] ?? '')), 'panos' => $pan];
}
function public_property(array $p): array {
    if (!$p['exact_location']) { $p['lat'] = round($p['lat'], 2); $p['lng'] = round($p['lng'], 2); }
    if (empty($p['scene']['on'])) $p['scene'] = (object) [];
    unset($p['views'], $p['updated'], $p['sample']);
    return $p;
}
function site_data(): array {
    $o = [];
    foreach (PUBLIC_KEYS as $k) $o[$k] = setting($k);
    $o['properties'] = array_map('public_property', all('properties', 'WHERE published=1 ORDER BY sort, id'));
    $o['posts'] = array_map(function ($p) { unset($p['sample']); return $p; }, all('posts', 'WHERE published=1 AND date<=? ORDER BY date DESC', [date('Y-m-d')]));
    return $o;
}
function open_days(): array {
    $v = setting('visits'); $from = max(0, (int) $v['lead_days']); $to = min(120, (int) $v['max_days']); $cap = max(1, (int) $v['per_slot']);
    $taken = [];
    foreach (rows("SELECT date,slot,COUNT(*) c FROM visits WHERE date>=? AND status IN ('requested','confirmed','new_time') GROUP BY date,slot", [date('Y-m-d')]) as $r) $taken[$r['date'] . '|' . $r['slot']] = (int) $r['c'];
    $out = [];
    for ($i = $from; $i <= $to; $i++) {
        $d = date('Y-m-d', strtotime("+$i days"));
        if (!in_array((int) date('w', strtotime($d)), array_map('intval', $v['days']), true) || in_array($d, $v['blocked'], true)) continue;
        $s = array_values(array_filter($v['slots'], fn($x) => ($taken["$d|$x"] ?? 0) < $cap));
        if ($s) $out[] = ['date' => $d, 'slots' => $s];
    }
    return $out;
}
function guest(array $in, bool $needMail = false): array {
    if (str($in, 'website') !== '') fail('Could not send. Please call us instead.');
    $g = ['name' => str($in, 'name', 80), 'phone' => str($in, 'phone', 25), 'email' => strtolower(str($in, 'email', 120))];
    if (mb_strlen($g['name']) < 2) fail('Enter your name.');
    if (!preg_match('/^[+0-9][0-9 \-()]{7,20}$/', $g['phone'])) fail('Enter a phone number we can call, for example 98765 43210.');
    if ($g['email'] !== '' && !filter_var($g['email'], FILTER_VALIDATE_EMAIL)) fail('Check the email address.');
    return $g;
}
function c_site(): array { return site_data(); }
function c_days(): array { return open_days(); }
function c_enquire(array $in): array {
    throttle('enquire', 8, 3600);
    $g = guest($in); $p = (int) ($in['property_id'] ?? 0); $prop = $p ? one('properties', $p) : null;
    $type = in_array($in['type'] ?? '', ['general', 'property', 'sell', 'callback'], true) ? $in['type'] : 'general';
    $id = insert('enquiries', $g + ['type' => $type, 'city' => str($in, 'city', 80), 'message' => str($in, 'message', 3000), 'budget' => str($in, 'budget', 60), 'plan' => $prop ? clean_items($in['plan'] ?? []) : [], 'property_id' => $prop['id'] ?? 0, 'stage' => 'new', 'notes' => [], 'source' => str($in, 'source', 120), 'created' => now(), 'updated' => now()]);
    $t = $prop['title'] ?? ($type === 'sell' ? 'Wants to sell' : 'General enquiry');
    mail_owner("New enquiry: {$g['name']}", "{$g['name']} sent an enquiry.\n\nAbout: $t\nPhone: {$g['phone']}\nEmail: " . ($g['email'] ?: 'not given') . "\nCity: " . (str($in, 'city', 80) ?: 'not given') . "\n\n" . str($in, 'message', 3000), base_url() . "/admin/enquiries/$id", $g['email']);
    mail_guest('enquiry', $g, ['property' => $t]);
    return ['ok' => true];
}
function with_lock(callable $f) { $l = fopen(STORE . '/visits.lock', 'c'); flock($l, LOCK_EX); try { return $f(); } finally { flock($l, LOCK_UN); fclose($l); } }
function slot_open(string $d, string $s): bool { foreach (open_days() as $x) if ($x['date'] === $d) return in_array($s, $x['slots'], true); return false; }
function c_book(array $in): array {
    throttle('book', 6, 3600);
    $g = guest($in); $prop = one('properties', (int) ($in['property_id'] ?? 0));
    if (!$prop || !$prop['published']) fail('This property is no longer listed.');
    if ($prop['status'] === 'sold') fail('This property has been sold.');
    $d = str($in, 'date', 10); $s = str($in, 'slot', 40); $tok = bin2hex(random_bytes(16));
    $id = with_lock(function () use ($g, $prop, $in, $d, $s, $tok) {
        if (!slot_open($d, $s)) fail('That time was just taken. Pick another one.', 409);
        return insert('visits', $g + ['property_id' => $prop['id'], 'people' => max(1, min(20, (int) ($in['people'] ?? 1))), 'date' => $d, 'slot' => $s, 'message' => str($in, 'message', 2000), 'status' => 'requested', 'notes' => [], 'token' => $tok, 'created' => now(), 'updated' => now()]);
    });
    $v = ['property' => $prop['title'], 'place' => $prop['place'], 'date' => nice_date($d), 'time' => $s];
    mail_owner("Visit request: {$prop['title']}, " . nice_date($d), "{$g['name']} wants to visit {$prop['title']}.\n\nDate: {$v['date']}\nTime: $s\nPeople: " . (int) ($in['people'] ?? 1) . "\nPhone: {$g['phone']}\nEmail: " . ($g['email'] ?: 'not given') . "\n\n" . str($in, 'message', 2000), base_url() . "/admin/visits/$id", $g['email']);
    mail_guest('visit_requested', $g, $v, 'See your visit', base_url() . "/visit/$tok");
    return ['ok' => true, 'token' => $tok];
}
function visit_by_token(array $in): array { $r = row('SELECT * FROM visits WHERE token=?', [str($in, 'token', 64)]); if (!$r || strlen(str($in, 'token', 64)) < 32) fail('This visit link is not valid.', 404); return unpack_row('visits', $r); }
function c_visit(array $in): array {
    $v = visit_by_token($in); $p = one('properties', $v['property_id']);
    return ['name' => $v['name'], 'date' => $v['date'], 'slot' => $v['slot'], 'status' => $v['status'], 'people' => $v['people'], 'note' => $v['note_to_guest'], 'property' => $p ? ['title' => $p['title'], 'slug' => $p['slug'], 'place' => $p['place'], 'photo' => $p['photos'][0]['src'] ?? '', 'lat' => $v['status'] === 'confirmed' ? $p['lat'] : 0, 'lng' => $v['status'] === 'confirmed' ? $p['lng'] : 0] : null];
}
function c_visit_reply(array $in): array {
    throttle('reply', 20, 3600);
    $v = visit_by_token($in); $do = $in['do'] ?? '';
    if ($v['date'] < date('Y-m-d')) fail('This visit date has passed.');
    if ($do === 'accept' && $v['status'] === 'new_time') $st = 'confirmed';
    elseif ($do === 'cancel' && in_array($v['status'], ['requested', 'confirmed', 'new_time'], true)) $st = 'cancelled';
    else fail('This visit cannot be changed any more. Please call us.');
    update('visits', $v['id'], ['status' => $st, 'updated' => now()]);
    $p = one('properties', $v['property_id']);
    mail_owner(($st === 'confirmed' ? 'New time accepted: ' : 'Visit cancelled by guest: ') . $v['name'], "{$v['name']} " . ($st === 'confirmed' ? 'accepted the new time' : 'cancelled the visit') . " for {$p['title']}, " . nice_date($v['date']) . ", {$v['slot']}.", base_url() . "/admin/visits/{$v['id']}");
    return c_visit($in);
}
function c_seen(array $in): array { if (!user()) q('UPDATE properties SET views=views+1 WHERE id=? AND published=1', [(int) ($in['id'] ?? 0)]); return ['ok' => true]; }

/* ---------- sign in ---------- */
function has_owner(): bool { return (bool) row("SELECT id FROM users WHERE role='owner'"); }
function c_me(): array { if (!has_owner()) setup_code(); return ['user' => me_out(user()), 'setup' => !has_owner(), 'brand' => setting('brand'), 'look' => setting('look'), 'cover' => setting('home')['slides'][2]['image'] ?? setting('home')['slides'][0]['image'] ?? '']; }
function c_setup(array $in): array {
    if (has_owner()) fail('The owner account already exists. Sign in instead.');
    throttle('setup', 8, 900);
    if (!hash_equals(setup_code(), strtoupper(str($in, 'code', 40)))) fail('The setup code does not match the one in storage/setup-code.txt.');
    $mail = strtolower(str($in, 'email', 120)); if (!filter_var($mail, FILTER_VALIDATE_EMAIL)) fail('Check the email address.');
    if (str($in, 'name') === '') fail('Enter your name.');
    $id = insert('users', ['name' => str($in, 'name', 80), 'email' => $mail, 'role' => 'owner', 'pass' => pass_ok((string) ($in['password'] ?? '')), 'active' => 1, 'created' => now()]);
    save_setting('site', ['url' => base_url()]);
    @unlink(STORE . '/setup-code.txt'); sign_in(one('users', $id));
    return ['ok' => true];
}
function c_login(array $in): array {
    throttle('login', 8, 900, false);
    $r = row('SELECT * FROM users WHERE email=?', [strtolower(str($in, 'email', 120))]);
    $ok = password_verify((string) ($in['password'] ?? ''), $r['pass'] ?? '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG');
    if (!$r || !$ok || !$r['active']) { insert('attempts', ['ip' => client_ip(), 'what' => 'login', 'at' => time()]); fail('Email or password is not right.'); }
    $r = unpack_row('users', $r); sign_in($r); update('users', $r['id'], ['last_login' => now()]);
    return ['ok' => true];
}
function c_logout(): array { $_SESSION = []; session_destroy(); return ['ok' => true]; }
function c_forgot(array $in): array {
    throttle('forgot', 5, 3600);
    $r = row('SELECT * FROM users WHERE email=? AND active=1', [strtolower(str($in, 'email', 120))]);
    if ($r) { $t = bin2hex(random_bytes(24)); q('DELETE FROM resets WHERE user_id=? OR expires<?', [$r['id'], time()]); insert('resets', ['user_id' => $r['id'], 'hash' => hash('sha256', $t), 'expires' => time() + 3600]);
        queue_mail($r['email'], 'Set a new password', "Hello {$r['name']},\n\nUse the button below to set a new password for the admin panel. The link works for one hour.\n\nIf you did not ask for this, ignore this email.", 'Set new password', base_url() . "/admin/reset/$t"); }
    return ['ok' => true, 'mail' => (bool) smtp_conf()];
}
function c_reset(array $in): array {
    throttle('reset', 10, 3600);
    $r = row('SELECT * FROM resets WHERE hash=? AND expires>?', [hash('sha256', str($in, 'token', 100)), time()]) ?? fail('This link has expired. Ask for a new one.');
    $h = pass_ok((string) ($in['password'] ?? '')); update('users', (int) $r['user_id'], ['pass' => $h, 'updated' => now()]); q('DELETE FROM resets WHERE user_id=?', [$r['user_id']]); sign_in(one('users', (int) $r['user_id']));
    return ['ok' => true];
}
function c_password(array $in): array {
    $u = user() ?? fail('Please sign in.', 401);
    if (!password_verify((string) ($in['old'] ?? ''), $u['pass'])) fail('The current password is not right.');
    update('users', $u['id'], ['pass' => pass_ok((string) ($in['password'] ?? '')), 'updated' => now()]); sign_in(one('users', $u['id'])); return ['ok' => true];
}

/* ---------- admin ---------- */
function c_boot(): array {
    $u = user() ?? fail('Please sign in.', 401); $can = ROLES[$u['role']]; $o = ['user' => me_out($u), 'settings' => []];
    foreach (PUBLIC_KEYS as $k) $o['settings'][$k] = setting($k);
    $o['properties'] = all('properties', 'ORDER BY sort, id'); $o['enquiries'] = all('enquiries'); $o['visits'] = array_map(function ($v) { unset($v['token']); return $v; }, all('visits', 'ORDER BY date, slot'));
    $o['posts'] = in_array('posts', $can, true) ? all('posts', 'ORDER BY date DESC') : [];
    $o['activity'] = all('activity', 'ORDER BY id DESC LIMIT 12');
    if (in_array('settings', $can, true)) { $s = setting('smtp') ?: []; $s['has_pass'] = !empty($s['pass_locked']); unset($s['pass_locked']); $o['settings']['smtp'] = $s; $o['settings']['mails'] = setting('mails'); $o['settings']['site'] = setting('site') ?: ['url' => base_url()]; $o['mail_log'] = all('mail_log', 'ORDER BY id DESC LIMIT 40'); }
    if (in_array('users', $can, true)) $o['users'] = array_map(function ($x) { unset($x['pass']); return $x; }, all('users', 'ORDER BY id'));
    $o['mail_ready'] = (bool) smtp_conf();
    return $o;
}
function clean_link(string $u): string { return preg_match('~^(https?://|/)~i', $u) ? $u : ''; }
function c_save(array $in): array {
    $t = $in['table'] ?? ''; $r = is_array($in['row'] ?? null) ? $in['row'] : []; $id = (int) ($r['id'] ?? 0);
    if (!in_array($t, ['properties', 'posts', 'enquiries'], true)) fail('Unknown list.');
    need($t); unset($r['views'], $r['created'], $r['token']); $r['updated'] = now();
    if ($id && !one($t, $id)) fail('This entry was deleted.', 404);
    if ($t !== 'enquiries') { $title = str($r, 'title'); if (!$id && $title === '') fail('Enter a title.'); if (array_key_exists('title', $r) && $title === '') fail('Enter a title.'); if ($title !== '' || !empty($r['slug'])) $r['slug'] = unique_slug($t, str($r, 'slug') ?: $title, $id); }
    if ($t === 'properties') {
        if (isset($r['kind']) && !in_array($r['kind'], array_column(setting('options')['kinds'], 'id'), true)) fail('Pick a property type.');
        if (isset($r['status']) && !in_array($r['status'], ['available', 'reserved', 'sold'], true)) fail('Pick a status.');
        foreach (['video', 'brochure'] as $k) if (isset($r[$k])) $r[$k] = clean_link((string) $r[$k]);
        if (isset($r['scene'])) $r['scene'] = clean_scene((array) $r['scene']);
        if (isset($r['photos'])) $r['photos'] = array_values(array_filter((array) $r['photos'], fn($p) => is_array($p) && clean_link((string) ($p['src'] ?? '')) !== ''));
    }
    if ($t === 'enquiries' && isset($r['stage']) && !in_array($r['stage'], STAGES, true)) fail('Pick a stage.');
    if ($t === 'posts' && isset($r['date']) && !preg_match('/^\d{4}-\d\d-\d\d$/', (string) $r['date'])) $r['date'] = date('Y-m-d');
    if ($id) update($t, $id, $r); else { $r['created'] = now(); if ($t === 'properties') $r += ['status' => 'available', 'sort' => 1 + (int) (row('SELECT MAX(sort) m FROM properties')['m'] ?? 0)]; if ($t === 'enquiries') $r += ['stage' => 'new', 'type' => 'general', 'source' => 'Added by hand', 'notes' => []]; $id = insert($t, $r); }
    $x = one($t, $id); logit((($r['created'] ?? '') ? 'Added ' : 'Updated ') . ['properties' => 'property', 'posts' => 'article', 'enquiries' => 'enquiry'][$t] . ': ' . ($x['title'] ?? $x['name']));
    return $x;
}
function c_delete(array $in): array {
    $t = $in['table'] ?? ''; if (!in_array($t, ['properties', 'posts', 'enquiries', 'visits', 'media'], true)) fail('Unknown list.');
    need($t === 'media' ? 'content' : $t); $n = 0;
    foreach (array_slice((array) ($in['ids'] ?? []), 0, 500) as $id) { $x = one($t, (int) $id); if (!$x) continue; if ($t === 'media') drop_file($x['src']); q("DELETE FROM $t WHERE id=?", [(int) $id]); $n++; }
    logit("Deleted $n from $t"); return ['n' => $n];
}
function c_order(array $in): array { need('properties'); foreach (array_values((array) ($in['ids'] ?? [])) as $i => $id) q('UPDATE properties SET sort=? WHERE id=?', [$i, (int) $id]); return ['ok' => true]; }
function c_visit_save(array $in): array {
    need('visits'); $id = (int) ($in['id'] ?? 0); $v = one('visits', $id) ?? fail('This visit was deleted.', 404);
    $new = []; $send = '';
    if (isset($in['notes'])) $new['notes'] = $in['notes'];
    if (isset($in['status'])) {
        $st = $in['status']; if (!in_array($st, ['requested', 'confirmed', 'new_time', 'done', 'cancelled', 'no_show'], true)) fail('Pick a status.');
        $new['status'] = $st; $new['note_to_guest'] = str($in, 'note_to_guest', 2000);
        if ($st === 'new_time') { $d = str($in, 'date', 10); $s = str($in, 'slot', 40); if (!preg_match('/^\d{4}-\d\d-\d\d$/', $d) || $d < date('Y-m-d') || $s === '') fail('Pick the new date and time.'); $new['date'] = $d; $new['slot'] = $s; }
        $send = ['confirmed' => 'visit_confirmed', 'new_time' => 'visit_new_time', 'cancelled' => 'visit_cancelled'][$st] ?? '';
    }
    update('visits', $id, $new + ['updated' => now()]); $v = one('visits', $id); $p = one('properties', $v['property_id']);
    if ($send && !empty($in['tell_guest'])) mail_guest($send, $v, ['property' => $p['title'] ?? '', 'place' => $p['place'] ?? '', 'date' => nice_date($v['date']), 'time' => $v['slot'], 'note' => $v['note_to_guest'], 'map' => $p && $p['lat'] ? "https://www.google.com/maps?q={$p['lat']},{$p['lng']}" : ''], $send === 'visit_new_time' ? 'Accept or cancel' : 'See your visit', $send === 'visit_cancelled' ? '' : base_url() . "/visit/{$v['token']}");
    if (isset($new['status'])) logit("Visit of {$v['name']}: " . str_replace('_', ' ', $v['status']));
    unset($v['token']); return $v;
}
function c_setting(array $in): array {
    $k = $in['key'] ?? ''; $v = $in['value'] ?? null; if (!is_array($v)) fail('Nothing to save.');
    $content = ['home', 'about', 'faqs', 'testimonials', 'pages']; $set = ['brand', 'look', 'contact', 'visits', 'seo', 'options', 'smtp', 'mails', 'site'];
    if (in_array($k, $content, true)) need('content'); elseif (in_array($k, $set, true)) need('settings'); else fail('Unknown setting.');
    if ($k === 'look') foreach (['ink', 'accent', 'river'] as $c) if (!preg_match('/^#[0-9a-f]{6}$/i', $v[$c] ?? '')) fail('Pick a valid colour.');
    if ($k === 'site') { $u = rtrim((string) ($v['url'] ?? ''), '/'); if (!preg_match('~^https?://[a-z0-9.\-]+(:\d+)?$~i', $u)) fail('Enter the full website address, for example https://www.example.com'); $v = ['url' => $u]; }
    if ($k === 'seo') { if (($v['ga_id'] ?? '') !== '' && !preg_match('/^G-[A-Z0-9]{4,16}$/', $v['ga_id'])) fail('The Google Analytics ID looks like G-XXXXXXX.'); if (($v['pixel_id'] ?? '') !== '' && !preg_match('/^\d{8,20}$/', $v['pixel_id'])) fail('The Meta Pixel ID is a number.'); }
    if ($k === 'visits') { $v['slots'] = array_values(array_unique(array_filter(array_map(fn($s) => trim((string) $s), (array) $v['slots'])))); if (!$v['slots']) fail('Add at least one visit time.'); $v['blocked'] = array_values(array_filter((array) ($v['blocked'] ?? []), fn($d) => preg_match('/^\d{4}-\d\d-\d\d$/', (string) $d))); }
    if ($k === 'smtp') {
        $old = setting('smtp') ?: []; $v['port'] = (int) ($v['port'] ?? 587); if (!in_array($v['security'] ?? '', ['ssl', 'tls', 'none'], true)) $v['security'] = 'tls';
        $v['host'] = preg_replace('/[^a-z0-9.\-]/i', '', (string) ($v['host'] ?? ''));
        if (!empty($v['pass'])) $v['pass_locked'] = lock_text((string) $v['pass']); elseif (($old['host'] ?? '') === $v['host'] && ($old['user'] ?? '') === ($v['user'] ?? '')) $v['pass_locked'] = $old['pass_locked'] ?? ''; else $v['pass_locked'] = '';
        unset($v['pass'], $v['has_pass']);
    }
    save_setting($k, $v); logit("Changed settings: $k");
    if ($k === 'smtp') { $v['has_pass'] = !empty($v['pass_locked']); unset($v['pass_locked']); }
    return $v;
}
function c_smtp_test(array $in): array {
    need('settings'); $c = smtp_conf() ?? fail('Save the mail account first.'); $to = str($in, 'to', 120); if (!filter_var($to, FILTER_VALIDATE_EMAIL)) fail('Check the test email address.');
    $e = ''; try { (new Smtp)->send($c, $to, 'Test email from ' . setting('brand')['name'], mail_html("The mail account works.\n\nNew enquiries and visit requests will reach you from this address."), 'The mail account works.'); } catch (Throwable $x) { $e = $x->getMessage(); }
    insert('mail_log', ['to_email' => $to, 'subject' => 'Test email', 'status' => $e ? 'failed' : 'sent', 'error' => $e, 'created' => now()]);
    if ($e) fail($e); return ['ok' => true];
}
function c_user_save(array $in): array {
    $me = need('users'); $id = (int) ($in['id'] ?? 0); $mail = strtolower(str($in, 'email', 120)); $role = $in['role'] ?? '';
    if (!filter_var($mail, FILTER_VALIDATE_EMAIL)) fail('Check the email address.'); if (!isset(ROLES[$role])) fail('Pick a role.'); if (str($in, 'name') === '') fail('Enter a name.');
    if (row('SELECT id FROM users WHERE email=? AND id<>?', [$mail, $id])) fail('Someone already uses this email.');
    if ($id === $me['id'] && ($role !== 'owner' || empty($in['active']))) fail('You cannot remove your own owner access.');
    $r = ['name' => str($in, 'name', 80), 'email' => $mail, 'role' => $role, 'active' => empty($in['active']) ? 0 : 1, 'updated' => now()];
    if (!empty($in['password'])) $r['pass'] = pass_ok((string) $in['password']); elseif (!$id) fail('Set a first password for this person.');
    if ($id) update('users', $id, $r); else $id = insert('users', $r + ['created' => now()]);
    if ($id === $me['id'] && isset($r['pass'])) sign_in(one('users', $id));
    logit("Saved login for {$r['name']}"); $x = one('users', $id); unset($x['pass']); return $x;
}
function c_user_delete(array $in): array { $me = need('users'); $id = (int) ($in['id'] ?? 0); if ($id === $me['id']) fail('You cannot delete your own login.'); q('DELETE FROM users WHERE id=?', [$id]); logit('Deleted a login'); return ['ok' => true]; }
function c_clear_sample(): array { need('settings'); need('users'); $n = 0; foreach (['properties', 'posts', 'enquiries', 'visits'] as $t) $n += q("DELETE FROM $t WHERE sample=1")->rowCount(); logit("Removed $n sample entries"); return ['n' => $n]; }
function c_backup(): array {
    need('users'); $o = ['made' => now(), 'settings' => []];
    foreach (rows('SELECT k,v FROM settings') as $r) { $v = json_decode($r['v'], true); if ($r['k'] === 'smtp') unset($v['pass_locked']); $o['settings'][$r['k']] = $v; }
    foreach (['properties', 'posts', 'enquiries', 'visits', 'media'] as $t) $o[$t] = all($t, 'ORDER BY id'); return $o;
}

/* ---------- files ---------- */
function drop_file(string $src): void { if (!preg_match('~^/uploads/([a-z0-9]+)(-\d+)?\.(webp|mp4|pdf|png|glb)$~', $src, $m)) return; foreach (glob(UPLOADS . "/{$m[1]}*") as $f) @unlink($f); }
function c_media(): array { need('properties'); return all('media', 'ORDER BY id DESC LIMIT 300'); }
function c_upload(): array {
    need('properties'); $f = $_FILES['file'] ?? null;
    if (!$f || $f['error'] !== UPLOAD_ERR_OK) fail(in_array($f['error'] ?? 0, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) ? 'This file is larger than the server allows (' . ini_get('upload_max_filesize') . ').' : 'The file did not arrive. Try again.');
    if (!is_dir(UPLOADS)) mkdir(UPLOADS, 0755, true);
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']); $n = bin2hex(random_bytes(8));
    if (in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
        [$w, $h] = getimagesize($f['tmp_name']) ?: fail('This picture could not be read.'); if ($w * $h > 60e6) fail('This picture is too large. Keep it under 60 megapixels.');
        ini_set('memory_limit', '768M'); $im = @imagecreatefromstring(file_get_contents($f['tmp_name'])) ?: fail('This picture could not be read.');
        if ($mime === 'image/jpeg' && function_exists('exif_read_data')) { $o = (@exif_read_data($f['tmp_name']) ?: [])['Orientation'] ?? 1; $rot = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0; if ($rot) { $im = imagerotate($im, $rot, 0); [$w, $h] = [imagesx($im), imagesy($im)]; } }
        imagepalettetotruecolor($im); imagealphablending($im, false); imagesavealpha($im, true);
        $round = $h > 0 && abs($w / $h - 2) < .03 && $w >= 3000; /* 360 photos keep a larger copy */
        foreach ($round ? [4000, 2000, 1000, 480] : [2000, 1000, 480] as $s) { $tw = min($w, $s); $o = $tw < $w ? imagescale($im, $tw, (int) round($h * $tw / $w), IMG_BICUBIC) : $im; imagealphablending($o, false); imagesavealpha($o, true); imagewebp($o, UPLOADS . "/$n-$s.webp", 82); }
        $src = "/uploads/$n-2000.webp"; $ty = 'image';
    } elseif ($mime === 'video/mp4' || $mime === 'application/pdf') {
        $e = $mime === 'video/mp4' ? 'mp4' : 'pdf'; move_uploaded_file($f['tmp_name'], UPLOADS . "/$n.$e") || fail('The file could not be saved.'); $src = "/uploads/$n.$e"; $ty = $e;
    } elseif (strtolower(pathinfo((string) $f['name'], PATHINFO_EXTENSION)) === 'glb' && file_get_contents($f['tmp_name'], false, null, 0, 8) === "glTF\2\0\0\0") {
        move_uploaded_file($f['tmp_name'], UPLOADS . "/$n.glb") || fail('The file could not be saved.'); $src = "/uploads/$n.glb"; $ty = 'glb';
    } else fail('Use a JPG, PNG or WebP picture, an MP4 video, a PDF or a GLB model.');
    $id = insert('media', ['src' => $src, 'name' => mb_substr(basename((string) $f['name']), 0, 200), 'type' => $ty, 'bytes' => (int) $f['size'], 'created' => now()]);
    return one('media', $id);
}
const POST_OPEN = ['enquire', 'book', 'visit', 'visit_reply', 'seen', 'setup', 'login', 'forgot', 'reset'];
const GET_OPEN = ['site', 'days', 'me'];
const SIGNED = ['logout', 'password', 'boot', 'save', 'delete', 'order', 'visit_save', 'setting', 'smtp_test', 'user_save', 'user_delete', 'clear_sample', 'backup', 'media', 'upload'];
function run_api(string $name): void {
    header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
    try {
        $post = $_SERVER['REQUEST_METHOD'] === 'POST';
        if (!(in_array($name, GET_OPEN, true) || ($post && (in_array($name, POST_OPEN, true) || in_array($name, SIGNED, true))))) fail('Not found.', 404);
        if ($post && ($_SERVER['HTTP_X_SITE'] ?? '') !== '1') fail('Reload the page and try again.', 403);
        if (in_array($name, SIGNED, true) && !user()) fail('Please sign in.', 401);
        $in = $name === 'upload' ? [] : (json_decode(file_get_contents('php://input') ?: '[]', true) ?: []);
        $out = ('c_' . $name)($in);
    } catch (Stop $e) { http_response_code($e->getCode()); $out = ['error' => $e->getMessage()]; }
    catch (Throwable $e) { error_log((string) $e); http_response_code(500); $out = ['error' => 'Something broke on the server. Try again in a minute.']; }
    session_write_close();
    echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
    try { flush_mail(); } catch (Throwable $e) { error_log((string) $e); }
}
