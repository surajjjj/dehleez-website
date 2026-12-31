<?php
declare(strict_types=1);
/* Sends the page with its real text, title, price and pictures already inside, so Google and WhatsApp previews can read it before React starts. */
function img_at(string $src, int $w): string { return preg_replace('/-2000\.webp$/', "-$w.webp", $src); }
function abs_url(string $p): string { return str_starts_with($p, 'http') ? $p : base_url() . $p; }
function paras(string $t): string { $o = ''; foreach (preg_split('/\n{2,}/', trim($t)) as $b) $o .= str_starts_with($b, '## ') ? '<h2>' . h(substr($b, 3)) . '</h2>' : '<p>' . h($b) . '</p>'; return $o; }
function card_html(array $p): string { return '<li><a href="/property/' . h($p['slug']) . '"><img src="' . h(img_at($p['photos'][0]['src'] ?? '', 480)) . '" alt="' . h($p['photos'][0]['alt'] ?? $p['title']) . '" width="480" height="320" loading="lazy"><h3>' . h($p['title']) . '</h3></a><p>' . h($p['place']) . ', ' . h(money($p['price'])) . '</p></li>'; }
function assets_v(string $f): string { return "/assets/$f?v=" . (@filemtime(ROOT . "/public/assets/$f") ?: 1); }
function head_common(array $look): string {
    $on = function ($hex) { [$r, $g, $b] = sscanf($hex, '#%02x%02x%02x'); return ($r * 299 + $g * 587 + $b * 114) / 1000 > 140 ? '#0c1f20' : '#ffffff'; };
    $c = fn($k, $d) => preg_match('/^#[0-9a-f]{6}$/i', $look[$k] ?? '') ? $look[$k] : $d;
    $a = $c('accent', '#f2b544');
    return '<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><meta name="theme-color" content="' . $c('ink', '#0f2a2c') . '"><style>:root{--ink:' . $c('ink', '#0f2a2c') . ';--accent:' . $a . ';--on-accent:' . $on($a) . ';--river:' . $c('river', '#1e6468') . '}</style>' . (!empty($look['favicon']) ? '<link rel="icon" href="' . h(img_at($look['favicon'], 480)) . '">' : '<link rel="icon" href="/assets/icon.svg">');
}
function admin_page(): void {
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data: blob:; style-src 'self' 'unsafe-inline'; media-src 'self' blob:; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");
    header('X-Robots-Tag: noindex, nofollow'); header('Cache-Control: no-store');
    echo '<!doctype html><html lang="en-IN"><head>' . head_common(setting('look')) . '<title>Admin, ' . h(setting('brand')['name']) . '</title><link rel="stylesheet" href="' . assets_v('fonts.css') . '"><link rel="stylesheet" href="' . assets_v('admin.css') . '"></head><body><div id="root"></div><script src="' . assets_v('admin.js') . '"></script></body></html>';
}
function site_page(string $path): void {
    $d = site_data(); $b = $d['brand']; $seo = $d['seo']; $name = $b['name']; $code = 200; $ld = []; $body = ''; $noindex = false;
    $title = $seo['title'] ?: $name; $desc = $seo['description']; $img = $d['home']['slides'][0]['image'] ?? '';
    $seg = explode('/', trim($path, '/')); $s0 = $seg[0]; $s1 = $seg[1] ?? '';
    $find = function ($list, $slug) { foreach ($list as $x) if ($x['slug'] === $slug) return $x; return null; };
    if ($path === '/') { $body = '<h1>' . h($d['home']['slides'][0]['line']) . '</h1><p>' . h($d['home']['intro']) . '</p><ul>' . implode('', array_map('card_html', array_slice($d['properties'], 0, 9))) . '</ul>';
        $ld[] = ['@type' => 'RealEstateAgent', 'name' => $name, 'url' => base_url(), 'telephone' => $d['contact']['phone'], 'email' => $d['contact']['email'], 'address' => $d['contact']['address'], 'image' => abs_url($img)]; }
    elseif ($s0 === 'properties' && !$s1) { $title = "Farmhouses, holiday homes and land for sale, $name"; $body = '<h1>Properties</h1><ul>' . implode('', array_map('card_html', $d['properties'])) . '</ul>'; }
    elseif ($s0 === 'property' && ($p = $find($d['properties'], $s1))) {
        $title = $p['seo_title'] ?: "{$p['title']}, {$p['place']} | $name"; $desc = $p['seo_desc'] ?: $p['summary']; $img = $p['photos'][0]['src'] ?? $img;
        $body = '<h1>' . h($p['title']) . '</h1><p>' . h($p['place']) . '</p><p>' . h(money($p['price'])) . '</p>' . ($p['photos'] ? '<img src="' . h(img_at($img, 1000)) . '" alt="' . h($p['photos'][0]['alt'] ?? $p['title']) . '">' : '') . '<p>' . h($p['summary']) . '</p>' . paras($p['story']);
        $ld[] = ['@type' => 'RealEstateListing', 'name' => $p['title'], 'description' => $desc, 'url' => abs_url($path), 'image' => array_map(fn($x) => abs_url($x['src']), array_slice($p['photos'], 0, 6)), 'datePosted' => substr($p['created'], 0, 10)] + ($p['price'] > 0 ? ['offers' => ['@type' => 'Offer', 'price' => $p['price'], 'priceCurrency' => 'INR', 'availability' => 'https://schema.org/' . ($p['status'] === 'sold' ? 'SoldOut' : 'InStock')]] : []);
        $ld[] = ['@type' => 'BreadcrumbList', 'itemListElement' => [['@type' => 'ListItem', 'position' => 1, 'name' => 'Properties', 'item' => abs_url('/properties')], ['@type' => 'ListItem', 'position' => 2, 'name' => $p['title'], 'item' => abs_url($path)]]];
    } elseif ($s0 === 'journal' && !$s1) { $title = "Journal, $name"; $body = '<h1>Journal</h1><ul>' . implode('', array_map(fn($x) => '<li><a href="/journal/' . h($x['slug']) . '">' . h($x['title']) . '</a></li>', $d['posts'])) . '</ul>'; }
    elseif ($s0 === 'journal' && ($p = $find($d['posts'], $s1))) { $title = "{$p['title']} | $name"; $desc = $p['excerpt']; $img = $p['cover'] ?: $img; $body = '<article><h1>' . h($p['title']) . '</h1>' . paras($p['body']) . '</article>'; $ld[] = ['@type' => 'BlogPosting', 'headline' => $p['title'], 'datePublished' => $p['date'], 'image' => abs_url($img), 'author' => ['@type' => 'Organization', 'name' => $name]]; }
    elseif ($path === '/about') { $title = "About, $name"; $desc = $d['about']['intro']; $body = '<h1>' . h($d['about']['title']) . '</h1>' . paras($d['about']['body']); }
    elseif ($path === '/contact') { $title = "Contact, $name"; $body = '<h1>Contact</h1><p>' . h($d['contact']['phone']) . '</p><p>' . h($d['contact']['address']) . '</p>'; }
    elseif ($path === '/shortlist') { $title = "Your shortlist, $name"; $noindex = true; }
    elseif ($s0 === 'visit' && $s1) { $title = "Your visit, $name"; $noindex = true; header('Referrer-Policy: no-referrer'); }
    elseif (count($seg) === 1 && ($p = $find($d['pages'], $s0))) { $title = "{$p['title']}, $name"; $body = '<h1>' . h($p['title']) . '</h1>' . paras($p['body']); }
    else { $code = 404; $title = "Page not found, $name"; $noindex = true; $body = '<h1>Page not found</h1><p><a href="/properties">See all properties</a></p>'; }
    http_response_code($code); if (!empty($seo['hidden'])) header('X-Robots-Tag: noindex, nofollow'); $nonce = base64_encode(random_bytes(15));
    header("Content-Security-Policy: default-src 'self'; script-src 'self' 'nonce-$nonce' https://www.googletagmanager.com https://connect.facebook.net; connect-src 'self' https://*.google-analytics.com https://*.analytics.google.com https://www.googletagmanager.com https://www.facebook.com; img-src 'self' data: https:; style-src 'self' 'unsafe-inline'; media-src 'self' https:; frame-src https://www.google.com https://www.youtube-nocookie.com; frame-ancestors 'self'; base-uri 'none'; form-action 'self'");
    header('Cache-Control: no-cache');
    $d['days'] = open_days(); $d['today'] = date('Y-m-d');
    $j = fn($x) => json_encode($x, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_INVALID_UTF8_SUBSTITUTE);
    $can = abs_url($path === '/' ? '/' : rtrim($path, '/'));
    echo '<!doctype html><html lang="en-IN"><head>' . head_common($d['look']) . '<title>' . h($title) . '</title><meta name="description" content="' . h(mb_substr($desc, 0, 300)) . '"><link rel="canonical" href="' . h($can) . '">' . ($noindex || !empty($seo['hidden']) ? '<meta name="robots" content="noindex">' : '')
        . '<meta property="og:title" content="' . h($title) . '"><meta property="og:description" content="' . h(mb_substr($desc, 0, 200)) . '"><meta property="og:type" content="website"><meta property="og:url" content="' . h($can) . '"><meta property="og:image" content="' . h(abs_url(img_at($img, 1000))) . '"><meta name="twitter:card" content="summary_large_image">'
        . '<link rel="stylesheet" href="' . assets_v('fonts.css') . '"><link rel="stylesheet" href="' . assets_v('site.css') . '">'
        . ($ld ? '<script type="application/ld+json" nonce="' . $nonce . '">' . $j(['@context' => 'https://schema.org', '@graph' => $ld]) . '</script>' : '');
    if (!$noindex && preg_match('/^G-[A-Z0-9]+$/', $seo['ga_id'] ?? '')) echo '<script async src="https://www.googletagmanager.com/gtag/js?id=' . $seo['ga_id'] . '"></script><script nonce="' . $nonce . '">window.dataLayer=[];function gtag(){dataLayer.push(arguments)}gtag("js",new Date());gtag("config","' . $seo['ga_id'] . '")</script>';
    if (!$noindex && preg_match('/^\d+$/', $seo['pixel_id'] ?? '')) echo '<script nonce="' . $nonce . '">!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version="2.0";n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,"script","https://connect.facebook.net/en_US/fbevents.js");fbq("init","' . $seo['pixel_id'] . '");fbq("track","PageView")</script>';
    echo '</head><body><div id="root"><main class="plain">' . $body . '</main></div><script nonce="' . $nonce . '">window.__SITE__=' . $j($d) . '</script><script src="' . assets_v('site.js') . '"></script></body></html>';
}
function sitemap(): void {
    header('Content-Type: application/xml; charset=utf-8'); $u = ['/', '/properties', '/about', '/journal', '/contact'];
    foreach (rows('SELECT slug FROM properties WHERE published=1') as $r) $u[] = '/property/' . $r['slug'];
    foreach (rows('SELECT slug FROM posts WHERE published=1') as $r) $u[] = '/journal/' . $r['slug'];
    foreach (setting('pages') as $p) $u[] = '/' . $p['slug'];
    echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . implode('', array_map(fn($x) => '<url><loc>' . h(abs_url($x)) . '</loc></url>', $u)) . '</urlset>';
}
