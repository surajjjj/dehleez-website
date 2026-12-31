<?php
declare(strict_types=1);
/* A small SMTP client: SSL (465), STARTTLS (587) or plain, with LOGIN or PLAIN sign-in. */
class Smtp {
    private $s; private string $said = '';
    private function read(): int {
        $this->said = '';
        while (($l = fgets($this->s, 2048)) !== false) { $this->said .= $l; if (isset($l[3]) && $l[3] === ' ') break; if (strlen($l) < 4) break; }
        if ($this->said === '') throw new RuntimeException('The mail server closed the connection.');
        return (int) substr($this->said, 0, 3);
    }
    private function cmd(string $c, array $ok, string $what): int {
        fwrite($this->s, $c . "\r\n"); $r = $this->read();
        if (!in_array($r, $ok, true)) throw new RuntimeException("$what: " . trim(preg_replace('/\s+/', ' ', $this->said)));
        return $r;
    }
    public function send(array $c, string $to, string $subject, string $html, string $text, string $replyTo = ''): void {
        foreach ([$to, $c['from_email'], $replyTo] as $a) if ($a !== '' && !filter_var($a, FILTER_VALIDATE_EMAIL)) throw new RuntimeException("Not a valid email address: $a");
        $host = $c['host']; $port = (int) $c['port']; $sec = $c['security'];
        $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'peer_name' => $host, 'SNI_enabled' => true]]);
        $this->s = @stream_socket_client(($sec === 'ssl' ? 'ssl://' : 'tcp://') . "$host:$port", $no, $err, 12, STREAM_CLIENT_CONNECT, $ctx);
        if (!$this->s) throw new RuntimeException("Could not reach $host on port $port. " . ($err ?: 'Check the host, port and security type.'));
        stream_set_timeout($this->s, 20);
        try {
            if ($this->read() !== 220) throw new RuntimeException('The mail server refused the connection: ' . trim($this->said));
            $me = preg_replace('/[^a-z0-9.\-]/i', '', gethostname() ?: 'localhost') ?: 'localhost';
            $this->cmd("EHLO $me", [250], 'Greeting failed');
            if ($sec === 'tls') {
                $this->cmd('STARTTLS', [220], 'The server did not accept STARTTLS');
                if (!@stream_socket_enable_crypto($this->s, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) throw new RuntimeException('The secure connection could not be started. Try SSL on port 465.');
                $this->cmd("EHLO $me", [250], 'Greeting failed');
            }
            if ($c['user'] !== '') {
                if (stripos($this->said, 'LOGIN') === false && stripos($this->said, 'PLAIN') !== false) $this->cmd('AUTH PLAIN ' . base64_encode("\0{$c['user']}\0{$c['pass']}"), [235], 'Sign-in failed');
                else { $this->cmd('AUTH LOGIN', [334], 'Sign-in failed'); $this->cmd(base64_encode($c['user']), [334], 'Sign-in failed'); $this->cmd(base64_encode($c['pass']), [235], 'Sign-in failed. Check the user name and password'); }
            }
            $this->cmd("MAIL FROM:<{$c['from_email']}>", [250], 'Sender refused');
            $this->cmd("RCPT TO:<$to>", [250, 251], 'Recipient refused');
            $this->cmd('DATA', [354], 'Message refused');
            $enc = fn($s) => '=?UTF-8?B?' . base64_encode(preg_replace('/[\r\n]+/', ' ', $s)) . '?=';
            $b = 'b' . bin2hex(random_bytes(12)); $dom = substr(strrchr($c['from_email'], '@'), 1);
            $m = ['Date: ' . date('r'), 'From: ' . $enc($c['from_name'] ?: $c['from_email']) . " <{$c['from_email']}>", "To: <$to>", 'Subject: ' . $enc($subject), 'Message-ID: <' . bin2hex(random_bytes(12)) . "@$dom>", 'MIME-Version: 1.0', "Content-Type: multipart/alternative; boundary=\"$b\""];
            if ($replyTo) $m[] = "Reply-To: <$replyTo>";
            foreach (['text/plain' => $text, 'text/html' => $html] as $ty => $body) array_push($m, $ty === 'text/plain' ? '' : '', "--$b", "Content-Type: $ty; charset=UTF-8", 'Content-Transfer-Encoding: base64', '', rtrim(chunk_split(base64_encode($body), 76, "\r\n")));
            $m[] = "--$b--";
            $this->cmd(implode("\r\n", $m) . "\r\n.", [250], 'Message refused');
            @fwrite($this->s, "QUIT\r\n");
        } finally { fclose($this->s); }
    }
}
function smtp_conf(): ?array {
    $c = setting('smtp') ?: [];
    if (empty($c['host']) || empty($c['from_email'])) return null;
    $c['pass'] = !empty($c['pass_locked']) ? unlock_text($c['pass_locked']) : '';
    return $c + ['user' => '', 'security' => 'tls', 'port' => 587, 'from_name' => ''];
}
function mail_html(string $text, string $button = '', string $link = ''): string {
    $b = setting('brand'); $l = setting('look'); $ink = $l['ink'] ?? '#0f2a2c'; $acc = $l['accent'] ?? '#f2b544';
    $p = implode('', array_map(fn($x) => '<p style="margin:0 0 16px;line-height:1.6">' . nl2br(h($x)) . '</p>', preg_split('/\n{2,}/', trim($text))));
    $btn = $link ? '<p style="margin:8px 0 20px"><a href="' . h($link) . '" style="background:' . h($acc) . ';color:' . h($ink) . ';text-decoration:none;padding:13px 22px;font-weight:600;display:inline-block;border-radius:3px">' . h($button) . '</a></p>' : '';
    return '<!doctype html><body style="margin:0;background:#edf2f1;font-family:Arial,Helvetica,sans-serif;color:' . h($ink) . ';font-size:16px"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td align="center" style="padding:28px 14px"><table role="presentation" width="100%" style="max-width:560px;background:#fff" cellpadding="0" cellspacing="0"><tr><td style="background:' . h($ink) . ';color:#fff;padding:22px 28px;font-family:Georgia,serif;font-size:22px">' . h($b['name']) . '</td></tr><tr><td style="padding:28px">' . $p . $btn . '</td></tr></table></td></tr></table></body>';
}
$GLOBALS['OUTBOX'] = [];
function queue_mail(string $to, string $subject, string $text, string $button = '', string $link = '', string $reply = ''): void { if ($to) $GLOBALS['OUTBOX'][] = func_get_args() + [3 => '', 4 => '', 5 => '']; }
function flush_mail(): void {
    if (!$GLOBALS['OUTBOX']) return;
    $c = smtp_conf(); @set_time_limit(120);
    foreach ($GLOBALS['OUTBOX'] as [$to, $sub, $text, $btn, $link, $reply]) {
        $st = 'sent'; $er = '';
        if (preg_match('/@example\.(com|org|net)$/i', $to)) { $st = 'skipped'; $er = 'Sample address'; }
        elseif (!$c) { $st = 'not sent'; $er = 'Mail account is not set up yet'; }
        else try { (new Smtp)->send($c, $to, $sub, mail_html($text, $btn, $link), $text . ($link ? "\n\n$btn: $link" : ''), $reply); } catch (Throwable $e) { $st = 'failed'; $er = $e->getMessage(); }
        insert('mail_log', ['to_email' => $to, 'subject' => $sub, 'status' => $st, 'error' => $er, 'created' => now()]);
    }
    $GLOBALS['OUTBOX'] = [];
}
function mail_owner(string $subject, string $text, string $link, string $reply = ''): void {
    foreach (preg_split('/[\s,;]+/', (string) (setting('smtp')['notify_to'] ?? '')) as $to) if (filter_var($to, FILTER_VALIDATE_EMAIL)) queue_mail($to, $subject, $text, 'Open in admin panel', $link, $reply);
}
function mail_guest(string $key, array $r, array $vars, string $button = '', string $link = ''): void {
    $t = setting('mails')[$key] ?? null;
    if (!$t || empty($t['on']) || empty($r['email'])) return;
    $vars += ['name' => $r['name'] ?? '', 'brand' => setting('brand')['name'], 'phone' => setting('contact')['phone'] ?? '', 'note' => ''];
    $fill = fn($s) => trim(preg_replace("/\n{3,}/", "\n\n", preg_replace_callback('/\{(\w+)\}/', fn($m) => (string) ($vars[$m[1]] ?? ''), $s)));
    queue_mail($r['email'], $fill($t['subject']), $fill($t['body']), $button, $link);
}
