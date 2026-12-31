<?php
declare(strict_types=1);

session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if (is_file(__DIR__ . '/vendor/autoload.php')) require_once __DIR__ . '/vendor/autoload.php';

function odgovor(array $data, int $status = 200): never {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
function envv(string $name): string {
    $v = getenv($name);
    return $v === false ? '' : trim($v);
}
function db_exec(string $sql, array $args = []): array {
    $url = envv('TURSO_DATABASE_URL');
    $token = envv('TURSO_AUTH_TOKEN');
    if ($url === '' || $token === '') throw new RuntimeException('Nedostaju TURSO_DATABASE_URL ili TURSO_AUTH_TOKEN podešavanja.');
    $url = preg_replace('/^libsql:\/\//i', 'https://', $url);
    $url = preg_replace('/^https?:\/\//i', '', $url);
    $url = 'https://' . rtrim($url, '/') . '/v2/pipeline';

    $encoded = [];
    foreach ($args as $value) {
        if ($value === null) $encoded[] = ['type' => 'null'];
        elseif (is_bool($value)) $encoded[] = ['type' => 'integer', 'value' => $value ? '1' : '0'];
        elseif (is_int($value)) $encoded[] = ['type' => 'integer', 'value' => (string)$value];
        elseif (is_float($value)) $encoded[] = ['type' => 'float', 'value' => (string)$value];
        else $encoded[] = ['type' => 'text', 'value' => (string)$value];
    }
    $payload = json_encode([
        'baton' => null,
        'requests' => [
            ['type' => 'execute', 'stmt' => ['sql' => $sql, 'args' => $encoded, 'want_rows' => true]],
            ['type' => 'close']
        ]
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    $headers = ['Content-Type: application/json', 'Authorization: Bearer ' . $token];
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true, CURLOPT_POSTFIELDS => $payload,
            CURLOPT_HTTPHEADER => $headers, CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_TIMEOUT => 25
        ]);
        $raw = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($raw === false) throw new RuntimeException('Greška veze sa bazom: ' . $err);
    } else {
        $context = stream_context_create(['http' => [
            'method' => 'POST', 'header' => implode("\r\n", $headers),
            'content' => $payload, 'timeout' => 25, 'ignore_errors' => true
        ]]);
        $raw = @file_get_contents($url, false, $context);
        $code = 200;
        if (isset($http_response_header)) {
            foreach ($http_response_header as $h) if (preg_match('/^HTTP\/\S+\s+(\d+)/', $h, $m)) $code = (int)$m[1];
        }
        if ($raw === false) throw new RuntimeException('Nije moguće povezivanje sa Turso bazom.');
    }
    $json = json_decode((string)$raw, true);
    if ($code < 200 || $code >= 300 || !is_array($json)) throw new RuntimeException('Turso baza nije odgovorila ispravno (HTTP ' . $code . ').');
    $entry = $json['results'][0] ?? null;
    if (!$entry || ($entry['type'] ?? '') !== 'ok') {
        $message = $entry['error']['message'] ?? 'SQL greška.';
        throw new RuntimeException((string)$message);
    }
    $result = $entry['response']['result'] ?? [];
    $cols = array_map(fn($c) => $c['name'] ?? '', $result['cols'] ?? []);
    $rows = [];
    foreach (($result['rows'] ?? []) as $row) {
        $item = [];
        foreach ($row as $i => $cell) {
            $type = $cell['type'] ?? 'null';
            $value = $cell['value'] ?? null;
            if ($type === 'integer') $value = (int)$value;
            elseif ($type === 'float') $value = (float)$value;
            elseif ($type === 'null') $value = null;
            $item[$cols[$i] ?? (string)$i] = $value;
        }
        $rows[] = $item;
    }
    return ['rows' => $rows, 'last_insert_rowid' => isset($result['last_insert_rowid']) ? (int)$result['last_insert_rowid'] : null, 'affected_row_count' => (int)($result['affected_row_count'] ?? 0)];
}
function mackica_scrypt(string $password, string $salt): string {
    // Libsodium je nativan i mnogo brži od čiste PHP implementacije.
    // Parametri daju isti rezultat kao Node crypto.scrypt(password, salt, 64).
    if (function_exists('sodium_crypto_pwhash_scryptsalsa208sha256')) {
        return sodium_crypto_pwhash_scryptsalsa208sha256(64, $password, $salt, 524288, 16777216);
    }
    if (function_exists('Cast\Crypto\Scrypt\scrypt')) {
        return \Cast\Crypto\Scrypt\scrypt($password, $salt, 16384, 8, 1, 64);
    }
    throw new RuntimeException('PHP nema dostupnu Scrypt podršku.');
}
function inicijalizuj(): void {
    static $done = false;
    if ($done) return;
    db_exec("CREATE TABLE IF NOT EXISTS mackica_sessions (token TEXT PRIMARY KEY, user_id INTEGER NOT NULL, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP, last_seen TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)");
    $done = true;
}
function telo(): array {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw ?: '{}', true);
    return is_array($data) ? $data : [];
}
function tekst($v): string { return is_string($v) ? trim($v) : ''; }
function ulen(string $s): int { return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : strlen($s); }
function nick_key(string $nick): string {
    if (class_exists('Normalizer')) $nick = Normalizer::normalize($nick, Normalizer::FORM_C) ?: $nick;
    return function_exists('mb_strtolower') ? mb_strtolower($nick, 'UTF-8') : strtolower($nick);
}
function auth_user(): ?array {
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (!$header && function_exists('getallheaders')) {
        $all = getallheaders();
        $header = $all['Authorization'] ?? $all['authorization'] ?? '';
    }
    if (!preg_match('/^Bearer\s+(.+)$/i', $header, $m)) return null;
    $r = db_exec("SELECT u.id, u.nick FROM mackica_sessions s JOIN users u ON u.id=s.user_id WHERE s.token=? AND s.created_at >= datetime('now','-30 days')", [hash('sha256', $m[1])]);
    if (!$r['rows']) return null;
    db_exec('UPDATE mackica_sessions SET last_seen=CURRENT_TIMESTAMP WHERE user_id=?', [(int)$r['rows'][0]['id']]);
    return $r['rows'][0];
}
function zahtev_prijavu(): array {
    $u = auth_user();
    if (!$u) odgovor(['greska' => 'Prijavite se ponovo.'], 401);
    return $u;
}
function provera_nicka(string $nick): ?string {
    if (ulen($nick) < 2 || ulen($nick) > 20) return 'Nick mora imati od 2 do 20 znakova.';
    if (preg_match('/^\d+$/', $nick)) return 'Nick ne može biti samo broj (brojevi su rezervisani za ID).';
    return null;
}
try {
    // Tabele su napravljene pri prvom pokretanju; ne proveravaj ih na svakom API pozivu.
    $action = (string)($_GET['action'] ?? '');
    $body = telo();
    $meseci = ['Januar','Februar','Mart','April','Maj','Jun','Jul','Avgust','Septembar','Oktobar','Novembar','Decembar'];

    if ($action === 'nick' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        $nick = tekst($_GET['nick'] ?? '');
        $error = provera_nicka($nick);
        if ($error) odgovor(['slobodan' => false, 'poruka' => $error]);
        $r = db_exec('SELECT 1 FROM users WHERE nick_key=?', [nick_key($nick)]);
        $free = !$r['rows'];
        odgovor(['slobodan' => $free, 'poruka' => $free ? 'Nick je slobodan.' : 'Nick je zauzet.']);
    }

    if ($action === 'register' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $nick = tekst($body['nick'] ?? '');
        $password = is_string($body['password'] ?? null) ? $body['password'] : '';
        $ime = tekst($body['name'] ?? '');
        $about = tekst($body['o-sebi'] ?? '');
        $day = (int)($body['dan'] ?? 0);
        $month = array_search($body['mesec'] ?? '', $meseci, true);
        $year = (int)($body['godina'] ?? 0);
        if ($e = provera_nicka($nick)) odgovor(['greska' => $e], 400);
        if (strlen($password) < 6 || strlen($password) > 100) odgovor(['greska' => 'Password mora imati od 6 do 100 znakova.'], 400);
        if ($password !== ($body['password-again'] ?? null)) odgovor(['greska' => 'Passwordi se ne poklapaju.'], 400);
        if ($ime === '' || ulen($ime) > 50) odgovor(['greska' => 'Upišite ime (najviše 50 znakova).'], 400);
        if (!in_array($body['pol'] ?? '', ['muski','zenski'], true)) odgovor(['greska' => 'Izaberite pol.'], 400);
        if ($month === false || $year < 1960 || $year > 2014 || !checkdate($month + 1, $day, $year)) odgovor(['greska' => 'Izaberite ispravan datum rođenja.'], 400);
        if (!in_array($body['drzava'] ?? '', ['Srbija','Bosna','Crna Gora','Hrvatska'], true)) odgovor(['greska' => 'Izaberite državu.'], 400);
        if (ulen($about) > 500) odgovor(['greska' => 'Polje "O sebi" može imati najviše 500 znakova.'], 400);
        $salt = bin2hex(random_bytes(16));
        $hash = bin2hex(mackica_scrypt($password, $salt));
        try {
            $r = db_exec('INSERT INTO users (nick,nick_key,password_hash,salt,ime,pol,datum_rodjenja,drzava,o_sebi) VALUES (?,?,?,?,?,?,?,?,?) RETURNING id', [
                $nick,nick_key($nick),$hash,$salt,$ime,$body['pol'],sprintf('%04d-%02d-%02d',$year,$month+1,$day),$body['drzava'],$about
            ]);
            $newId = (int)($r['rows'][0]['id'] ?? 0);
            db_exec('INSERT INTO inbox_messages (sender_id,sender_nick,recipient_id,body) VALUES (1,?,?,?)', ['Stefan',$newId,'Dobrodosli na www.mackicachat.iz.rs. Uzivajte u chatovima i ostalim igrama. Ukoliko bude nekih nedoumica, slobodno odgovorite na ovu poruku sta imate.']);
            odgovor(['id' => $newId, 'nick' => $nick], 201);
        } catch (Throwable $e) {
            if (stripos($e->getMessage(), 'unique') !== false) odgovor(['greska' => 'Nick je zauzet.'], 409);
            throw $e;
        }
    }

    if ($action === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        // Tabele sesija/prisustva kreiraj pri prvom pokušaju prijave.
        inicijalizuj();
        $input = tekst($body['nickIliId'] ?? '');
        $password = is_string($body['password'] ?? null) ? $body['password'] : '';
        if ($input === '' || $password === '' || strlen($password) > 100) odgovor(['greska' => 'Upišite nick ili ID i password.'], 400);
        $byId = preg_match('/^\d+$/', $input);
        $r = db_exec('SELECT id,nick,pol,password_hash,salt FROM users WHERE ' . ($byId ? 'id' : 'nick_key') . '=?', [$byId ? (int)$input : nick_key($input)]);
        $user = $r['rows'][0] ?? null;
        $valid = false;
        if ($user) {
            $computed = mackica_scrypt($password, (string)$user['salt']);
            $stored = (string)$user['password_hash'];
            // Podržava stare Node naloge (hex) i ranije PHP naloge (raw).
            $valid = hash_equals($stored, bin2hex($computed)) || hash_equals($stored, $computed);
        }
        if (!$valid) odgovor(['greska' => 'Pogrešan nick/ID ili password.'], 401);
        $token = bin2hex(random_bytes(32));
        db_exec('INSERT INTO mackica_sessions (token,user_id,last_seen) VALUES (?,?,CURRENT_TIMESTAMP)', [hash('sha256', $token),(int)$user['id']]);
        session_regenerate_id(true);
        $_SESSION['mackica_id'] = (int)$user['id'];
        $_SESSION['mackica_nick'] = (string)$user['nick'];
        $_SESSION['mackica_pol'] = (string)$user['pol'];
        db_exec("CREATE TABLE IF NOT EXISTS mackica_user_settings (user_id INTEGER PRIMARY KEY, theme TEXT NOT NULL DEFAULT 'klasik', updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)");
        $savedTheme = db_exec('SELECT theme FROM mackica_user_settings WHERE user_id=?', [(int)$user['id']])['rows'][0]['theme'] ?? 'klasik';
        $allowedThemes = ['klasik','bombona','menta','lavanda','nebo','zalazak'];
        $_SESSION['mackica_theme'] = in_array($savedTheme, $allowedThemes, true) ? $savedTheme : 'klasik';
        odgovor(['id' => (int)$user['id'], 'nick' => $user['nick'], 'pol' => $user['pol'], 'token' => $token]);
    }

    if ($action === 'setup' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        inicijalizuj();
        odgovor(['uspesno' => true]);
    }

    if ($action === 'public_images' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        $images = db_exec("SELECT id,sender_nick,substr(body, length('MACKICA_PHOTO:') + 1) AS slika,created_at FROM inbox_messages WHERE is_public=1 AND body LIKE 'MACKICA_PHOTO:data:image/%' ORDER BY RANDOM() LIMIT 3");
        odgovor(['slike' => $images['rows']]);
    }

    if ($action === 'stats' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        $all = db_exec("SELECT COUNT(*) AS ukupno, SUM(CASE WHEN pol='muski' THEN 1 ELSE 0 END) AS muski, SUM(CASE WHEN pol='zenski' THEN 1 ELSE 0 END) AS zenski FROM users")['rows'][0] ?? [];
        $active = db_exec("SELECT COUNT(DISTINCT user_id) AS broj FROM mackica_sessions WHERE last_seen >= datetime('now','-45 seconds')")['rows'][0]['broj'] ?? 0;
        odgovor(['ukupno' => (int)($all['ukupno'] ?? 0), 'aktivni' => (int)$active, 'muski' => (int)($all['muski'] ?? 0), 'zenski' => (int)($all['zenski'] ?? 0)]);
    }

    if ($action === 'razglasi' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        db_exec("CREATE TABLE IF NOT EXISTS mackica_nick_styles (user_id INTEGER PRIMARY KEY, style TEXT NOT NULL DEFAULT 'default', updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)");
        $r = db_exec("SELECT b.id,b.message,b.author_id,b.author_nick,b.created_at,COALESCE(n.style,'default') AS nick_style FROM chat_broadcasts b LEFT JOIN mackica_nick_styles n ON n.user_id=b.author_id ORDER BY b.id DESC LIMIT 100");
        odgovor(['razglasi' => $r['rows']]);
    }

    if ($action === 'presence' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $u = zahtev_prijavu();
        odgovor(['uspesno' => true]);
    }

    $u = zahtev_prijavu();

    if ($action === 'nick_style_get' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        db_exec("CREATE TABLE IF NOT EXISTS mackica_nick_styles (user_id INTEGER PRIMARY KEY, style TEXT NOT NULL DEFAULT 'default', updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)");
        $style = db_exec('SELECT style FROM mackica_nick_styles WHERE user_id=?', [(int)$u['id']])['rows'][0]['style'] ?? 'default';
        odgovor(['stil' => $style]);
    }
    if ($action === 'nick_style_set' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $style = tekst($body['stil'] ?? '');
        $allowedStyles = ['default','crvena','plava','zelena','ljubicasta','roze','narandzasta','tirkizna','zlatna','gradient'];
        if (!in_array($style, $allowedStyles, true)) odgovor(['greska' => 'Nepoznata boja nicka.'], 400);
        db_exec("CREATE TABLE IF NOT EXISTS mackica_nick_styles (user_id INTEGER PRIMARY KEY, style TEXT NOT NULL DEFAULT 'default', updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)");
        db_exec("INSERT INTO mackica_nick_styles (user_id,style) VALUES (?,?) ON CONFLICT(user_id) DO UPDATE SET style=excluded.style, updated_at=CURRENT_TIMESTAMP", [(int)$u['id'],$style]);
        odgovor(['uspesno' => true, 'stil' => $style]);
    }

    if ($action === 'tema_get' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        db_exec("CREATE TABLE IF NOT EXISTS mackica_user_settings (user_id INTEGER PRIMARY KEY, theme TEXT NOT NULL DEFAULT 'klasik', updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)");
        $setting = db_exec('SELECT theme FROM mackica_user_settings WHERE user_id=?', [(int)$u['id']])['rows'][0] ?? [];
        odgovor(['tema' => (string)($setting['theme'] ?? 'klasik')]);
    }
    if ($action === 'tema_set' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $theme = tekst($body['tema'] ?? '');
        if (!in_array($theme, ['klasik','bombona','menta','lavanda','nebo','zalazak'], true)) odgovor(['greska' => 'Nepoznata tema.'], 400);
        db_exec("CREATE TABLE IF NOT EXISTS mackica_user_settings (user_id INTEGER PRIMARY KEY, theme TEXT NOT NULL DEFAULT 'klasik', updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)");
        db_exec("INSERT INTO mackica_user_settings (user_id,theme) VALUES (?,?) ON CONFLICT(user_id) DO UPDATE SET theme=excluded.theme, updated_at=CURRENT_TIMESTAMP", [(int)$u['id'],$theme]);
        $_SESSION['mackica_theme'] = $theme;
        odgovor(['uspesno' => true, 'tema' => $theme]);
    }

    if ($action === 'razglas_create' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        if ((int)$u['id'] !== 1) odgovor(['greska' => 'Samo vlasnik chata može objavljivati razglase.'], 403);
        $message = tekst($body['poruka'] ?? '');
        if ($message === '' || ulen($message) > 1000) odgovor(['greska' => 'Razglas mora imati od 1 do 1000 znakova.'], 400);
        db_exec('INSERT INTO chat_broadcasts (message,author_id,author_nick) VALUES (?,?,?)', [$message,(int)$u['id'],$u['nick']]);
        odgovor(['uspesno' => true], 201);
    }

    if ($action === 'razglas_update' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        if ((int)$u['id'] !== 1) odgovor(['greska' => 'Samo vlasnik chata može menjati razglase.'], 403);
        $id = (int)($body['id'] ?? 0);
        $message = tekst($body['poruka'] ?? '');
        if ($id < 1 || $message === '' || ulen($message) > 1000) odgovor(['greska' => 'Unesite ispravan razglas (najviše 1000 znakova).'], 400);
        $updated = db_exec('UPDATE chat_broadcasts SET message=? WHERE id=?', [$message,$id]);
        if ($updated['affected_row_count'] < 1) odgovor(['greska' => 'Razglas nije pronađen.'], 404);
        odgovor(['uspesno' => true]);
    }

    if ($action === 'razglas_delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        if ((int)$u['id'] !== 1) odgovor(['greska' => 'Samo vlasnik chata može brisati razglase.'], 403);
        $id = (int)($body['id'] ?? 0);
        if ($id < 1) odgovor(['greska' => 'Neispravan ID razglasa.'], 400);
        $deleted = db_exec('DELETE FROM chat_broadcasts WHERE id=?', [$id]);
        if ($deleted['affected_row_count'] < 1) odgovor(['greska' => 'Razglas nije pronađen.'], 404);
        odgovor(['uspesno' => true]);
    }


    if ($action === 'obavestenja' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        $r = db_exec("SELECT a.id,a.title,a.body,a.created_at,a.author_nick,CASE WHEN EXISTS (SELECT 1 FROM announcement_reads ar WHERE ar.announcement_id=a.id AND ar.user_id=?) THEN 1 ELSE 0 END AS procitano FROM announcements a WHERE a.audience='all' OR EXISTS (SELECT 1 FROM announcement_recipients ap WHERE ap.announcement_id=a.id AND ap.user_id=?) ORDER BY a.id DESC", [(int)$u['id'],(int)$u['id']]);
        odgovor(['obavestenja' => $r['rows']]);
    }
    if ($action === 'obavestenja_korisnici' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        if ((int)$u['id'] !== 1) odgovor(['greska' => 'Nemate dozvolu.'], 403);
        odgovor(['korisnici' => db_exec('SELECT id,nick FROM users ORDER BY nick COLLATE NOCASE')['rows']]);
    }
    if ($action === 'obavestenja_create' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        if ((int)$u['id'] !== 1) odgovor(['greska' => 'Samo vlasnik chata može objavljivati obaveštenja.'], 403);
        $title = tekst($body['naslov'] ?? '');
        $content = tekst($body['sadrzaj'] ?? '');
        $audience = ($body['publika'] ?? '') === 'izabrani' ? 'selected' : 'all';
        $ids = array_values(array_unique(array_filter(array_map('intval', is_array($body['korisnici'] ?? null) ? $body['korisnici'] : []), fn($n) => $n > 0)));
        if ($title === '' || ulen($title) > 120 || $content === '' || ulen($content) > 10000) odgovor(['greska' => 'Unesite naslov i tekst obaveštenja.'], 400);
        if ($audience === 'selected' && !$ids) odgovor(['greska' => 'Izaberite bar jednog korisnika.'], 400);
        if ($audience === 'selected') {
            $marks = implode(',', array_fill(0, count($ids), '?'));
            $check = db_exec("SELECT id FROM users WHERE id IN ($marks)", $ids);
            if (count($check['rows']) !== count($ids)) odgovor(['greska' => 'Neki izabrani korisnici ne postoje.'], 400);
        }
        $r = db_exec('INSERT INTO announcements (title,body,author_id,author_nick,audience) VALUES (?,?,?,?,?) RETURNING id', [$title,$content,(int)$u['id'],$u['nick'],$audience]);
        $announcementId = (int)$r['rows'][0]['id'];
        foreach ($ids as $id) if ($audience === 'selected') db_exec('INSERT INTO announcement_recipients (announcement_id,user_id) VALUES (?,?)', [$announcementId,$id]);
        odgovor(['uspesno' => true], 201);
    }
    if ($action === 'obavestenja_read_all' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $uid = (int)$u['id'];
        $marked = db_exec("INSERT INTO announcement_reads (announcement_id,user_id) SELECT a.id,? FROM announcements a WHERE (a.audience='all' OR EXISTS (SELECT 1 FROM announcement_recipients ap WHERE ap.announcement_id=a.id AND ap.user_id=?)) AND NOT EXISTS (SELECT 1 FROM announcement_reads ar WHERE ar.announcement_id=a.id AND ar.user_id=?)", [$uid,$uid,$uid]);
        odgovor(['uspesno' => true, 'oznaceno' => $marked['affected_row_count']]);
    }
    if ($action === 'obavestenja_read' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        db_exec('INSERT OR IGNORE INTO announcement_reads (announcement_id,user_id) VALUES (?,?)', [(int)($_GET['id'] ?? 0),(int)$u['id']]);
        odgovor(['uspesno' => true]);
    }
    if ($action === 'inbox' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        // Vlasnik chata (ID 1) može da pregleda sve poruke; ostali samo svoje.
        if ((int)$u['id'] === 1) {
            $r = db_exec('SELECT m.id,m.sender_id,m.sender_nick,m.recipient_id,m.body,m.created_at,m.read_at,m.is_public,COALESCE(recipient.nick, CAST(m.recipient_id AS TEXT)) AS recipient_nick FROM inbox_messages m LEFT JOIN users recipient ON recipient.id=m.recipient_id ORDER BY m.id DESC');
        } else {
            $r = db_exec('SELECT id,sender_id,sender_nick,recipient_id,body,created_at,read_at,is_public FROM inbox_messages WHERE recipient_id=? OR sender_id=? ORDER BY id DESC', [(int)$u['id'],(int)$u['id']]);
        }
        odgovor(['poruke' => $r['rows'], 'vlasnik' => (int)$u['id'] === 1]);
    }
    if ($action === 'photo_visibility' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $messageId = (int)($body['id'] ?? 0);
        $isPublic = !empty($body['javno']) ? 1 : 0;
        if ($messageId < 1) odgovor(['greska' => 'Neispravan ID fotografije.'], 400);
        $updated = db_exec("UPDATE inbox_messages SET is_public=? WHERE id=? AND sender_id=? AND body LIKE 'MACKICA_PHOTO:%'", [$isPublic,$messageId,(int)$u['id']]);
        if ($updated['affected_row_count'] < 1) odgovor(['greska' => 'Fotografija nije pronađena ili niste njen pošiljalac.'], 404);
        odgovor(['uspesno' => true, 'javno' => (bool)$isPublic]);
    }
    if ($action === 'inbox_delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        if ((int)$u['id'] !== 1) odgovor(['greska' => 'Samo vlasnik chata može da briše poruke.'], 403);
        $messageId = (int)($body['id'] ?? 0);
        if ($messageId < 1) odgovor(['greska' => 'Neispravan ID poruke.'], 400);
        $deleted = db_exec('DELETE FROM inbox_messages WHERE id=?', [$messageId]);
        if ($deleted['affected_row_count'] < 1) odgovor(['greska' => 'Poruka nije pronađena.'], 404);
        odgovor(['uspesno' => true]);
    }
    if ($action === 'inbox_photo_create' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $to = tekst($body['kome'] ?? '');
        $photo = tekst($body['slika'] ?? '');
        if ($to === '' || $photo === '') odgovor(['greska' => 'Unesite primaoca i izaberite fotografiju.'], 400);
        if (!preg_match('/^data:image\/(jpeg|png|gif|webp);base64,([A-Za-z0-9+\/=]+)$/', $photo, $match)) odgovor(['greska' => 'Dozvoljene su JPG, PNG, GIF i WEBP slike.'], 400);
        $binary = base64_decode($match[2], true);
        if ($binary === false || strlen($binary) > 1024 * 1024) odgovor(['greska' => 'Slika može imati najviše 1 MB.'], 400);
        $detected = (new finfo(FILEINFO_MIME_TYPE))->buffer($binary);
        $mimeMap = ['image/jpeg' => 'jpeg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
        if (!isset($mimeMap[$detected]) || $mimeMap[$detected] !== $match[1]) odgovor(['greska' => 'Datoteka nije ispravna slika.'], 400);
        $photoBody = 'MACKICA_PHOTO:' . $photo;
        $byId = preg_match('/^\\d+$/', $to);
        $recipient = db_exec('SELECT id,nick FROM users WHERE ' . ($byId ? 'id' : 'nick_key') . '=?', [$byId ? (int)$to : nick_key($to)])['rows'][0] ?? null;
        if (!$recipient) odgovor(['greska' => 'Korisnik nije pronađen.'], 404);
        db_exec('INSERT INTO inbox_messages (sender_id,sender_nick,recipient_id,body) VALUES (?,?,?,?)', [(int)$u['id'],$u['nick'],(int)$recipient['id'],$photoBody]);
        odgovor(['uspesno' => true], 201);
    }
    if ($action === 'inbox_create' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $to = tekst($body['kome'] ?? '');
        $message = tekst($body['poruka'] ?? '');
        if ($to === '' || $message === '' || ulen($message) > 5000) odgovor(['greska' => 'Unesite primaoca i tekst poruke (najviše 5000 znakova).'], 400);
        if ($to === '@') {
            $users = db_exec('SELECT id FROM users WHERE id<>?', [(int)$u['id']])['rows'];
            foreach ($users as $recipient) db_exec('INSERT INTO inbox_messages (sender_id,sender_nick,recipient_id,body) VALUES (?,?,?,?)', [(int)$u['id'],$u['nick'],(int)$recipient['id'],$message]);
            odgovor(['uspesno' => true,'svima' => true,'broj' => count($users)], 201);
        }
        $byId = preg_match('/^\d+$/', $to);
        $recipient = db_exec('SELECT id,nick FROM users WHERE ' . ($byId ? 'id' : 'nick_key') . '=?', [$byId ? (int)$to : nick_key($to)])['rows'][0] ?? null;
        if (!$recipient) odgovor(['greska' => 'Korisnik nije pronađen.'], 404);
        db_exec('INSERT INTO inbox_messages (sender_id,sender_nick,recipient_id,body) VALUES (?,?,?,?)', [(int)$u['id'],$u['nick'],(int)$recipient['id'],$message]);
        odgovor(['uspesno' => true], 201);
    }
    if ($action === 'inbox_read_all' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $marked = db_exec('UPDATE inbox_messages SET read_at=CURRENT_TIMESTAMP WHERE recipient_id=? AND read_at IS NULL', [(int)$u['id']]);
        odgovor(['uspesno' => true, 'oznaceno' => $marked['affected_row_count']]);
    }
    if ($action === 'inbox_read' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        db_exec('UPDATE inbox_messages SET read_at=CURRENT_TIMESTAMP WHERE id=? AND recipient_id=?', [(int)($_GET['id'] ?? 0),(int)$u['id']]);
        odgovor(['uspesno' => true]);
    }

    odgovor(['greska' => 'Nepoznata API ruta.'], 404);
} catch (Throwable $e) {
    error_log('Mackica API: ' . $e->getMessage());
    odgovor(['greska' => 'Greška na serveru. Proverite PHP/Turso podešavanja.'], 500);
}
