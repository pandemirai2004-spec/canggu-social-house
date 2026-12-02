<?php
/* =====================================================================
   CANGGU SOCIAL HOUSE — WEBSITE PELANGGAN  (index.php)
   ---------------------------------------------------------------------
   Seluruh website sekarang hanya terdiri dari 2 file PHP:
     1. index.php  → website pelanggan (file ini)
     2. admin.php  → website admin
   File ini juga menyimpan pengaturan database + fungsi bersama
   (database & API Beds24) yang ikut dipakai oleh admin.php.
   ===================================================================== */

/* ---------- 1. PENGATURAN DATABASE (ubah di sini saja) ----------
   Default cocok untuk XAMPP (user root, tanpa password).
   Saat di-upload ke hosting, ganti sesuai data database dari hosting. */
const CSH_CONFIG = [
    'db_host' => 'localhost',
    'db_port' => 3306,
    'db_name' => 'canggu_social_house',
    'db_user' => 'root',
    'db_pass' => '',

    // Batas ukuran foto yang di-upload admin (MB)
    'max_upload_mb' => 8,
    // Foto yang lebih besar dari ini (piksel, sisi terpanjang) akan diperkecil otomatis
    'max_image_px' => 1920,
];

/* Token & pengaturan Beds24 TIDAK ditulis di file ini.
   Isi lewat website admin → menu "Beds24" (tersimpan di database). */

/* ---------- 2. DATABASE ---------- */
function config(?string $key = null) {
    return $key === null ? CSH_CONFIG : (CSH_CONFIG[$key] ?? null);
}

function db(): PDO {
    static $pdo;
    if ($pdo === null) {
        $c = config();
        $dsn = "mysql:host={$c['db_host']};port={$c['db_port']};dbname={$c['db_name']};charset=utf8mb4";
        $pdo = new PDO($dsn, $c['db_user'], $c['db_pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $pdo;
}

function settings_all(bool $fresh = false): array {
    static $cache;
    if ($cache === null || $fresh) {
        $rows = db()->query("SELECT `key`, `value` FROM settings")->fetchAll();
        $cache = array_column($rows, 'value', 'key');
    }
    return $cache;
}

/* Ikon di tab browser (favicon), diatur di admin → Website Settings → Browser Tab Icons.
   'site'  = website customer: Customer Website Icon → Header Logo.
   'admin' = halaman admin:    Admin Icon → Customer Website Icon → Header Logo.
   Mengembalikan '' kalau database belum bisa diakses. */
function site_icon(string $for = 'site'): string {
    try { $s = settings_all(); } catch (Throwable $e) { return ''; }
    $pick = fn($k) => trim((string)($s[$k] ?? ''));
    $icon = ($for === 'admin' ? $pick('favicon_admin') : '') ?: $pick('favicon') ?: $pick('logo');
    return ltrim($icon, '/');
}

function save_settings(array $pairs) {
    $st = db()->prepare(
        "INSERT INTO settings (`key`, `value`) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)"
    );
    foreach ($pairs as $k => $v) $st->execute([$k, (string)$v]);
    settings_all(true);
}

function lines(?string $s): array {
    return array_values(array_filter(array_map('trim', preg_split('/\R/', (string)$s)), 'strlen'));
}

function int_list(?string $s): array {
    $out = array_values(array_filter(array_map('intval', explode(',', (string)$s)), fn($n) => $n > 0));
    return $out ?: [1];
}

const DAY_NAMES = [1 => ['Mon','Monday'], 2 => ['Tue','Tuesday'], 3 => ['Wed','Wednesday'], 4 => ['Thu','Thursday'], 5 => ['Fri','Friday'], 6 => ['Sat','Saturday'], 7 => ['Sun','Sunday']];
const PLAN_CODES = ['daily', 'weekly', 'monthly'];

/* Menambah kolom Beds24 secara otomatis kalau database lama (sebelum ada Beds24) masih dipakai. */
function ensure_schema() {
    if ((int)(settings_all()['schema_ver'] ?? 0) >= 3) return;
    foreach ([
        "ALTER TABLE rooms ADD COLUMN beds24_room_id INT NULL",
        "ALTER TABLE bookings ADD COLUMN beds24_ids VARCHAR(255) NULL",
        "ALTER TABLE bookings ADD COLUMN beds24_note VARCHAR(255) NULL",
        // Versi 3: terjemahan Bahasa Indonesia untuk isi website (diisi di admin: kolom ID di samping setiap kolom English)
        "CREATE TABLE IF NOT EXISTS translations (
            hash CHAR(40) NOT NULL PRIMARY KEY,
            src TEXT NOT NULL,
            id_text TEXT NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    ] as $sql) {
        try { db()->exec($sql); } catch (Throwable $e) { /* kolom sudah ada */ }
    }
    save_settings(['schema_ver' => 3]);
}

/* ---------- BAHASA (EN / ID) ----------
   Isi website di database ditulis dalam Bahasa Inggris.
   Terjemahan Indonesianya disimpan di tabel `translations` (teks Inggris → teks Indonesia).
   Kalau terjemahan belum diisi, teks Inggris yang tampil. */
const I18N_KEYS = [
    'title','brandTag','heroAlt','heroTitle','heroText','stayTitle','stayLede','roomsTitle','roomsLede',
    'houseTitle','houseLede','lifeTitle','lifeLede','bookTitle','bookLede','footerText',
    'name','lenLabel','headline','sub','blurb','inherit','perks','unit','unitPlural',
    'kind','desc','feat','alt','n','d','price','free','week','month',
];

/* Menjalankan $fn pada setiap teks yang bisa diterjemahkan di dalam isi website. */
function i18n_walk(array $data, callable $fn): array {
    foreach ($data as $k => $v) {
        $isText = is_string($k) && in_array($k, I18N_KEYS, true);
        if (is_array($v) && $isText && $v === array_values($v)) {
            $data[$k] = array_map(fn($x) => is_string($x) ? $fn($x) : $x, $v);
        } elseif (is_array($v)) {
            $data[$k] = i18n_walk($v, $fn);
        } elseif ($isText && is_string($v)) {
            $data[$k] = $fn($v);
        }
    }
    return $data;
}

/* Semua teks unik di isi website (untuk halaman admin Translations). */
function i18n_strings(array $content): array {
    $out = [];
    i18n_walk($content, function ($s) use (&$out) {
        if (trim($s) !== '' && !preg_match('/^[\d\s.,:%+\-]*$/', $s)) $out[sha1($s)] = $s;
        return $s;
    });
    return $out;
}

function i18n_map(): array {
    try {
        return array_column(db()->query("SELECT hash, id_text FROM translations")->fetchAll(), 'id_text', 'hash');
    } catch (Throwable $e) { return []; }
}

function translate_content(array $content, string $lang): array {
    if ($lang !== 'id') return $content;
    $map = i18n_map();
    return i18n_walk($content, fn($s) => ($t = trim($map[sha1($s)] ?? '')) !== '' ? $map[sha1($s)] : $s);
}

/* ---------- 3. ISI WEBSITE (dari database) ---------- */
function plan_row_to_array(array $p): array {
    return [
        'name' => $p['name'],
        'lenLabel' => $p['len_label'],
        'headline' => $p['headline'],
        'sub' => $p['sub'],
        'blurb' => $p['blurb'],
        'inherit' => $p['inherit_text'],
        'perks' => lines($p['perks']),
        'discount' => round((float)$p['discount'] / 100, 4),
        'unit' => $p['unit'],
        'unitPlural' => $p['unit_plural'],
        'nightsPer' => max(1, (int)$p['nights_per']),
        'options' => int_list($p['options']),
    ];
}

function get_plans(): array {
    $plans = [];
    foreach (db()->query("SELECT * FROM plans") as $p) $plans[$p['code']] = plan_row_to_array($p);
    return $plans;
}

function get_rooms(bool $activeOnly = true): array {
    $sql = "SELECT * FROM rooms" . ($activeOnly ? " WHERE is_active = 1" : "") . " ORDER BY sort_order, id";
    $rooms = db()->query($sql)->fetchAll();
    $imgs = db()->query("SELECT * FROM room_images ORDER BY sort_order, id")->fetchAll();
    $byRoom = [];
    foreach ($imgs as $im) $byRoom[$im['room_id']][] = ['src' => $im['path'], 'alt' => $im['alt']];
    return array_map(fn($r) => [
        'id' => (string)$r['id'],
        'kind' => $r['kind'],
        'name' => $r['name'],
        'rate' => (int)$r['rate'],
        'perBed' => (bool)$r['per_bed'],
        'max' => max(1, (int)$r['max_guests']),
        'tall' => (bool)$r['tall_photo'],
        'desc' => $r['description'],
        'feat' => lines($r['features']),
        'imgs' => $byRoom[$r['id']] ?? [],
    ], $rooms);
}

function get_site_content(): array {
    $s = settings_all();
    $g = fn($k) => $s[$k] ?? '';
    $acts = db()->query("SELECT * FROM activities ORDER BY day, time_label, id")->fetchAll();
    $toItem = fn($a) => ['t' => $a['time_label'], 'n' => $a['name'], 'd' => $a['description'], 'tag' => $a['tag'], 'price' => $a['price']];
    $days = [];
    foreach (DAY_NAMES as $n => [$k, $full]) $days[$n] = ['k' => $k, 'full' => $full, 'items' => []];
    $daily = [];
    foreach ($acts as $a) {
        if ((int)$a['day'] === 0) $daily[] = $toItem($a);
        elseif (isset($days[(int)$a['day']])) $days[(int)$a['day']]['items'][] = $toItem($a);
    }
    $house = array_map(fn($t) => ['img' => $t['image'], 'alt' => $t['alt'], 'title' => $t['title'], 'sub' => $t['subtitle']],
        db()->query("SELECT * FROM house_tiles ORDER BY sort_order, id")->fetchAll());

    return [
        'site' => [
            'title' => $g('title'), 'brandName' => $g('brand_name'), 'brandTag' => $g('brand_tag'),
            'logo' => $g('logo'), 'logoFooter' => $g('logo_footer'),
            'heroImg' => $g('hero_img'), 'heroAlt' => $g('hero_alt'), 'heroTitle' => $g('hero_title'), 'heroText' => $g('hero_text'),
            'stayTitle' => $g('stay_title'), 'stayLede' => $g('stay_lede'),
            'roomsTitle' => $g('rooms_title'), 'roomsLede' => $g('rooms_lede'),
            'houseTitle' => $g('house_title'), 'houseLede' => $g('house_lede'),
            'lifeTitle' => $g('life_title'), 'lifeLede' => $g('life_lede'),
            'bookTitle' => $g('book_title'), 'bookLede' => $g('book_lede'),
            'footerText' => $g('footer_text'),
        ],
        'contact' => ['whatsapp' => preg_replace('/\D/', '', $g('whatsapp')), 'email' => $g('email'), 'instagram' => $g('instagram')],
        'featured' => in_array($g('featured_plan'), PLAN_CODES, true) ? $g('featured_plan') : 'monthly',
        'plans' => get_plans(),
        'rooms' => get_rooms(true),
        'house' => $house,
        'tags' => ['free' => $g('tag_free'), 'week' => $g('tag_week'), 'month' => $g('tag_month')],
        'daily' => $daily,
        'days' => array_values($days),
        'liveAvailability' => b24_enabled(),
        'livePrices' => b24_prices_on(),
    ];
}

/* ---------- 4. API BEDS24 (API V2) ----------
   Dokumentasi: https://beds24.com/api/v2
   Alur token:  invite code → refresh token (disimpan) → token akses 24 jam (diperbarui otomatis). */
const B24_BASE = 'https://beds24.com/api/v2';
const B24_NEW_STATUSES = ['request', 'new', 'confirmed'];

function b24_set(string $k): string { return trim((string)(settings_all()['beds24_' . $k] ?? '')); }

function b24_has_credentials(): bool {
    return b24_set('long_token') !== '' || b24_set('refresh_token') !== '';
}

function b24_enabled(): bool {
    try { return b24_set('enabled') === '1' && b24_has_credentials(); }
    catch (Throwable $e) { return false; }
}

/* Satu panggilan HTTP ke Beds24. Mengembalikan [kode HTTP, data JSON, teks mentah]. */
function b24_http(string $method, string $path, array $query = [], $body = null, array $headers = []): array {
    if (!function_exists('curl_init')) {
        throw new RuntimeException('PHP cURL extension is not enabled on this server.');
    }
    $url = B24_BASE . $path . ($query ? '?' . http_build_query($query) : '');
    $h = ['accept: application/json'];
    foreach ($headers as $k => $v) $h[] = "$k: $v";
    $ch = curl_init($url);
    $opt = [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 6,
        CURLOPT_TIMEOUT => 15,
    ];
    if ($body !== null) {
        $h[] = 'Content-Type: application/json';
        $opt[CURLOPT_POSTFIELDS] = json_encode($body, JSON_UNESCAPED_UNICODE);
    }
    $opt[CURLOPT_HTTPHEADER] = $h;
    curl_setopt_array($ch, $opt);
    $raw = curl_exec($ch);
    if ($raw === false) {
        $err = curl_error($ch);
        curl_close($ch);
        throw new RuntimeException('Could not reach Beds24: ' . $err);
    }
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return [$code, json_decode($raw, true), $raw];
}

function b24_error_text(int $code, $json, string $raw): string {
    $msg = is_array($json) ? ($json['error'] ?? $json['message'] ?? '') : '';
    if (is_array($msg)) $msg = json_encode($msg);
    if ($msg === '') $msg = mb_substr(trim(strip_tags($raw)), 0, 200);
    return "Beds24 error (HTTP $code): " . ($msg ?: 'no details');
}

/* Tukar invite code (dibuat di Beds24 → Marketplace → API) menjadi refresh token. Dipakai sekali saja. */
function b24_setup_from_invite(string $code): void {
    [$http, $j, $raw] = b24_http('GET', '/authentication/setup', [], null, ['code' => $code]);
    if ($http >= 400 || empty($j['refreshToken'])) throw new RuntimeException(b24_error_text($http, $j, $raw));
    save_settings([
        'beds24_refresh_token' => $j['refreshToken'],
        'beds24_long_token' => '',
        'beds24_token' => $j['token'] ?? '',
        'beds24_token_exp' => time() + max(60, (int)($j['expiresIn'] ?? 0)) - 300,
    ]);
}

/* Token akses yang masih berlaku. Diperbarui otomatis memakai refresh token. */
function b24_token(bool $forceNew = false): string {
    $long = b24_set('long_token');
    if ($long !== '') return $long;
    if (!$forceNew && b24_set('token') !== '' && (int)b24_set('token_exp') > time()) return b24_set('token');
    $refresh = b24_set('refresh_token');
    if ($refresh === '') throw new RuntimeException('Beds24 is not connected yet (no token saved).');
    [$http, $j, $raw] = b24_http('GET', '/authentication/token', [], null, ['refreshToken' => $refresh]);
    if ($http >= 400 || empty($j['token'])) throw new RuntimeException(b24_error_text($http, $j, $raw));
    save_settings([
        'beds24_token' => $j['token'],
        'beds24_token_exp' => time() + max(60, (int)($j['expiresIn'] ?? 0)) - 300,
    ]);
    return $j['token'];
}

/* Panggilan API yang sudah memakai token. Melempar RuntimeException kalau gagal. */
function b24_api(string $method, string $path, array $query = [], $body = null) {
    [$http, $j, $raw] = b24_http($method, $path, $query, $body, ['token' => b24_token()]);
    if ($http === 401 && b24_set('long_token') === '') {
        [$http, $j, $raw] = b24_http($method, $path, $query, $body, ['token' => b24_token(true)]);
    }
    if ($http >= 400 || !is_array($j) || (isset($j['success']) && $j['success'] === false)) {
        throw new RuntimeException(b24_error_text($http, $j, $raw));
    }
    return $j;
}

/* Daftar tipe kamar di Beds24 untuk properti yang dipilih: [['id'=>738133,'name'=>'Social Dorm','qty'=>6], ...] */
function b24_rooms(?array &$debug = null): array {
    $pid = (int)b24_set('property_id');
    // Beberapa cara memanggil dicoba berurutan, karena filter properti kadang membuat hasilnya kosong.
    $tries = [];
    if ($pid) $tries[] = ['includeAllRooms' => 'true', 'id' => $pid];
    $tries[] = ['includeAllRooms' => 'true'];
    $tries[] = [];
    $out = []; $debug = [];
    foreach ($tries as $q) {
        $j = b24_api('GET', '/properties', $q);
        $props = (array)($j['data'] ?? []);
        $debug[] = ($q ? http_build_query($q) : '(no filter)') . ' → ' . count($props) . ' property(ies)'
            . ($props && is_array($props[0]) ? ', fields: ' . implode(',', array_slice(array_keys($props[0]), 0, 12)) : '');
        $out = b24_rooms_from($props, $pid);
        if ($out) break;
    }
    return $out;
}

function b24_rooms_from(array $props, int $pid): array {
    $out = [];
    foreach ($props as $p) {
        if (!is_array($p)) continue;
        if ($pid && isset($p['id']) && (int)$p['id'] !== $pid) continue;
        foreach ((array)($p['roomTypes'] ?? $p['rooms'] ?? []) as $r) {
            if (!is_array($r)) continue;
            $out[] = ['id' => (int)($r['id'] ?? 0), 'name' => (string)($r['name'] ?? ''), 'qty' => $r['qty'] ?? null, 'property' => (string)($p['name'] ?? '')];
        }
    }
    return $out;
}

/* Cek ketersediaan satu kamar Beds24 untuk semua malam dari $checkin sampai sebelum $checkout.
   Hasil: ['available' => bool, 'left' => int|null]  (left = sisa unit/bed, kalau Beds24 memberikannya) */
function b24_availability(int $roomId, string $checkin, string $checkout, int $units = 1): array {
    $last = (new DateTime($checkout))->modify('-1 day')->format('Y-m-d');
    $q = ['roomId' => $roomId, 'startDate' => $checkin, 'endDate' => $last];

    $j = b24_api('GET', '/inventory/rooms/availability', $q);
    $map = [];
    foreach ((array)($j['data'] ?? []) as $r) {
        if ((int)($r['roomId'] ?? 0) === $roomId) $map = (array)($r['availability'] ?? []);
    }
    if (!$map) throw new RuntimeException('Beds24 returned no availability for room ' . $roomId . '.');
    $available = true;
    for ($d = new DateTime($checkin); $d->format('Y-m-d') <= $last; $d->modify('+1 day')) {
        if (empty($map[$d->format('Y-m-d')])) { $available = false; break; }
    }

    // Sisa unit (penting untuk dormitori: tamu bisa memesan beberapa bed sekaligus).
    $left = null;
    if ($available && $units > 1) {
        try {
            $c = b24_api('GET', '/inventory/rooms/calendar', $q + ['includeNumAvail' => 'true']);
            foreach ((array)($c['data'] ?? []) as $r) {
                if ((int)($r['roomId'] ?? 0) !== $roomId) continue;
                foreach ((array)($r['calendar'] ?? []) as $seg) {
                    if (isset($seg['numAvail'])) $left = $left === null ? (int)$seg['numAvail'] : min($left, (int)$seg['numAvail']);
                }
            }
        } catch (Throwable $e) { /* cukup pakai hasil ya/tidak di atas */ }
        if ($left !== null && $left < $units) $available = false;
    }
    return ['available' => $available, 'left' => $left];
}

/* Sama seperti di atas, tapi hasilnya disimpan 60 detik supaya tidak boros kuota API Beds24. */
function b24_availability_cached(int $roomId, string $checkin, string $checkout, int $units = 1): array {
    $file = sys_get_temp_dir() . '/csh_b24_' . md5("$roomId|$checkin|$checkout|$units") . '.json';
    if (is_file($file) && filemtime($file) > time() - 60) {
        $hit = json_decode((string)@file_get_contents($file), true);
        if (is_array($hit)) return $hit;
    }
    $res = b24_availability($roomId, $checkin, $checkout, $units);
    @file_put_contents($file, json_encode($res));
    return $res;
}

/* ---------- HARGA DARI BEDS24 ----------
   Kalau aktif, harga & diskon lama menginap sepenuhnya mengikuti Beds24 (menu Prices di Beds24).
   Harga di admin → Rooms dan diskon di admin → Packages hanya dipakai sebagai cadangan
   saat Beds24 tidak bisa dihubungi atau belum punya harga untuk tanggal itu. */
function b24_prices_on(): bool {
    try { return b24_enabled() && b24_set('prices') !== '0'; }
    catch (Throwable $e) { return false; }
}

/* Menyimpan hasil sebuah panggilan selama $ttl detik (file sementara) supaya hemat kuota API. */
function b24_cached(string $key, int $ttl, callable $fn) {
    $file = sys_get_temp_dir() . '/csh_b24_' . md5($key) . '.json';
    if (is_file($file) && filemtime($file) > time() - $ttl) {
        $hit = json_decode((string)@file_get_contents($file), true);
        if (is_array($hit) && array_key_exists('v', $hit)) return $hit['v'];
    }
    $v = $fn();
    @file_put_contents($file, json_encode(['v' => $v]));
    return $v;
}

/* Penawaran termurah dari Beds24 untuk satu kamar & rentang tanggal (harga TOTAL seluruh malam,
   sudah termasuk aturan harga/diskon di Beds24). null = Beds24 tidak punya harga untuk tanggal itu. */
function b24_offer(int $roomId, string $checkin, string $checkout, int $adults = 1): ?array {
    $j = b24_api('GET', '/inventory/rooms/offers', [
        'roomId' => $roomId, 'arrival' => $checkin, 'departure' => $checkout, 'numAdults' => max(1, $adults),
    ]);
    $best = null;
    foreach ((array)($j['data'] ?? []) as $r) {
        if (!is_array($r)) continue;
        if (isset($r['roomId']) && (int)$r['roomId'] !== $roomId) continue;
        foreach ((array)($r['offers'] ?? []) as $o) {
            $p = (float)($o['price'] ?? 0);
            if ($p <= 0) continue;
            if ($best === null || $p < $best['price']) {
                $best = ['price' => $p, 'name' => (string)($o['offerName'] ?? ''), 'left' => isset($o['unitsAvailable']) ? (int)$o['unitsAvailable'] : null];
            }
        }
    }
    return $best;
}

/* Total harga menginap menurut Beds24 (IDR). Dormitori: harga 1 bed × jumlah bed. null = tidak ada harga. */
function b24_stay_total(array $room, string $checkin, string $checkout, int $guests): ?int {
    $roomId = (int)($room['beds24_room_id'] ?? 0);
    if (!$roomId) return null;
    $perBed = !empty($room['per_bed']);
    $o = b24_offer($roomId, $checkin, $checkout, $perBed ? 1 : max(1, $guests));
    if (!$o) return null;
    return (int)round($o['price'] * ($perBed ? max(1, $guests) : 1));
}

/* Status booking di website ini → status di Beds24. */
function b24_status_for(string $local): string {
    $new = in_array(b24_set('new_status'), B24_NEW_STATUSES, true) ? b24_set('new_status') : 'request';
    return ['baru' => $new, 'dikonfirmasi' => 'confirmed', 'selesai' => 'confirmed', 'dibatalkan' => 'cancelled'][$local] ?? $new;
}

/* Mengirim satu booking (baris tabel bookings) ke Beds24. Mengembalikan daftar ID booking Beds24.
   Kamar dormitori (harga per bed) dikirim sebagai 1 booking per bed, digabung dalam satu grup. */
function b24_create_booking(array $b, int $roomId): array {
    $parts = preg_split('/\s+/', trim($b['guest_name']), 2);
    $isEmail = (bool)filter_var($b['contact'], FILTER_VALIDATE_EMAIL);
    $count = $b['per_bed'] ? max(1, (int)$b['guests']) : 1;
    $one = [
        'roomId' => $roomId,
        'status' => b24_status_for($b['status'] ?? 'baru'),
        'arrival' => $b['checkin'],
        'departure' => $b['checkout'],
        'numAdult' => $b['per_bed'] ? 1 : max(1, (int)$b['guests']),
        'numChild' => 0,
        'firstName' => $parts[0] ?? '',
        'lastName' => $parts[1] ?? '',
        'email' => $isEmail ? $b['contact'] : '',
        'mobile' => $isEmail ? '' : $b['contact'],
        'notes' => trim("Website booking #{$b['id']} · {$b['plan_name']} plan\n" . ($b['note'] ?? '')),
        'price' => round((int)$b['total'] / $count),
        'referer' => 'Website',
    ];
    $payload = array_fill(0, $count, $one);
    if ($count > 1) $payload[0]['actions'] = ['makeGroup' => true];

    $j = b24_api('POST', '/bookings', [], $payload);
    $ids = []; $errors = [];
    foreach ($j as $item) {
        if (!is_array($item)) continue;
        $id = $item['new']['id'] ?? $item['id'] ?? null;
        if ($id) $ids[] = (int)$id;
        if (($item['success'] ?? true) === false) $errors[] = json_encode($item['errors'] ?? $item);
    }
    if (!$ids) throw new RuntimeException('Beds24 did not create the booking: ' . mb_substr(implode('; ', $errors) ?: json_encode($j), 0, 180));
    return $ids;
}

/* Mengubah status booking yang sudah ada di Beds24. */
function b24_update_status(array $ids, string $localStatus): void {
    $status = b24_status_for($localStatus);
    $payload = array_map(fn($id) => ['id' => (int)$id, 'status' => $status], $ids);
    $j = b24_api('POST', '/bookings', [], $payload);
    foreach ($j as $item) {
        if (is_array($item) && ($item['success'] ?? true) === false) {
            throw new RuntimeException('Beds24 rejected the status change: ' . mb_substr(json_encode($item['errors'] ?? $item), 0, 180));
        }
    }
}

/* Kirim booking lokal ke Beds24 dan catat hasilnya (ID atau pesan error) di database. Tidak pernah melempar error. */
function b24_push_booking(int $bookingId): bool {
    try {
        $st = db()->prepare("SELECT b.*, r.beds24_room_id FROM bookings b LEFT JOIN rooms r ON r.id = b.room_id WHERE b.id = ?");
        $st->execute([$bookingId]);
        $b = $st->fetch();
        if (!$b) return false;
        if (empty($b['beds24_room_id'])) throw new RuntimeException('Room is not linked to a Beds24 room yet.');
        $ids = b24_create_booking($b, (int)$b['beds24_room_id']);
        db()->prepare("UPDATE bookings SET beds24_ids = ?, beds24_note = NULL WHERE id = ?")->execute([implode(',', $ids), $bookingId]);
        return true;
    } catch (Throwable $e) {
        try {
            db()->prepare("UPDATE bookings SET beds24_note = ? WHERE id = ?")->execute([mb_substr($e->getMessage(), 0, 250), $bookingId]);
        } catch (Throwable $e2) {}
        return false;
    }
}

/* ---------- admin.php hanya butuh fungsi-fungsi di atas, jadi berhenti di sini ---------- */
if (defined('CSH_ADMIN')) return;


/* =====================================================================
   5. WEBSITE PELANGGAN
   index.php?api=content       → isi website (JSON)
   index.php?api=availability  → cek ketersediaan + harga langsung dari Beds24 (JSON)
   index.php?api=rates         → harga "mulai dari" per malam tiap kamar dari Beds24 (JSON)
   index.php?api=booking       → menyimpan booking + mengirimnya ke Beds24 (POST)
   ===================================================================== */
function json_out($data, int $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
function fail(string $msg, int $code = 400, string $reason = '') {
    json_out(['ok' => false, 'error' => $msg, 'reason' => $reason], $code);
}

/* Membaca & memeriksa pilihan kamar/tanggal yang sama-sama dipakai cek ketersediaan dan booking. */
function read_stay(array $in): array {
    $plans = get_plans();
    $planCode = (string)($in['plan'] ?? '');
    if (!isset($plans[$planCode])) fail('Unknown plan');
    $P = $plans[$planCode];

    $st = db()->prepare("SELECT * FROM rooms WHERE id = ? AND is_active = 1");
    $st->execute([(int)($in['room'] ?? 0)]);
    $room = $st->fetch();
    if (!$room) fail('Unknown room');

    $len = (int)($in['length'] ?? 0);
    if (!in_array($len, $P['options'], true)) fail('Invalid length of stay');
    $guests = min(max(1, (int)$room['max_guests']), max(1, (int)($in['guests'] ?? 1)));
    $units = $room['per_bed'] ? $guests : 1;

    $checkin = DateTime::createFromFormat('!Y-m-d', (string)($in['checkin'] ?? ''));
    if (!$checkin || $checkin < new DateTime('yesterday')) fail('Invalid check-in date');
    $nights = $len * $P['nightsPer'];
    $checkout = (clone $checkin)->modify("+{$nights} days");

    return [
        'planCode' => $planCode, 'P' => $P, 'room' => $room, 'guests' => $guests, 'units' => $units,
        'nights' => $nights, 'checkin' => $checkin->format('Y-m-d'), 'checkout' => $checkout->format('Y-m-d'),
    ];
}

$api = (string)($_GET['api'] ?? '');

if ($api === 'content') {
    try { ensure_schema(); } catch (Throwable $e) {}
    try {
        $lang = ($_GET['lang'] ?? '') === 'id' ? 'id' : 'en';
        json_out(translate_content(get_site_content(), $lang));
    } catch (Throwable $e) {
        json_out(['error' => 'Database tidak dapat diakses. Cek pengaturan database di bagian atas index.php dan pastikan MySQL menyala.'], 500);
    }
}

if ($api === 'availability') {
    try {
        ensure_schema();
        $s = read_stay($_GET);
        $roomId = (int)($s['room']['beds24_room_id'] ?? 0);
        if (!b24_enabled() || !$roomId) json_out(['ok' => true, 'checked' => false]);
        $a = b24_availability_cached($roomId, $s['checkin'], $s['checkout'], $s['units']);
        // Harga total dari Beds24 (kalau fitur harga aktif dan kamarnya tersedia).
        $total = null;
        if ($a['available'] && b24_prices_on()) {
            try {
                $total = b24_cached("price|$roomId|{$s['checkin']}|{$s['checkout']}|{$s['guests']}", 60,
                    fn() => b24_stay_total($s['room'], $s['checkin'], $s['checkout'], $s['guests']));
            } catch (Throwable $e) { $total = null; }
        }
        json_out(['ok' => true, 'checked' => true, 'available' => $a['available'], 'left' => $a['left'], 'total' => $total, 'nights' => $s['nights']]);
    } catch (Throwable $e) {
        // Beds24 sedang tidak bisa dihubungi: jangan menghalangi tamu, admin tetap mengonfirmasi manual.
        json_out(['ok' => true, 'checked' => false]);
    }
}

if ($api === 'rates') {
    // Harga 1 malam (besok) tiap kamar menurut Beds24, untuk tulisan "From ..." di daftar kamar. Disimpan 15 menit.
    try {
        ensure_schema();
        if (!b24_prices_on()) json_out(['ok' => true, 'rates' => new stdClass]);
        $rates = b24_cached('rates|' . date('Y-m-d'), 900, function () {
            $in = date('Y-m-d', strtotime('+1 day')); $out = date('Y-m-d', strtotime('+2 day'));
            $res = [];
            foreach (db()->query("SELECT * FROM rooms WHERE is_active = 1 AND beds24_room_id IS NOT NULL") as $r) {
                try {
                    $t = b24_stay_total($r, $in, $out, 1);
                    if ($t) $res[(string)$r['id']] = $t;
                } catch (Throwable $e) { /* kamar ini memakai harga cadangan */ }
            }
            return $res;
        });
        json_out(['ok' => true, 'rates' => $rates ?: new stdClass]);
    } catch (Throwable $e) {
        json_out(['ok' => true, 'rates' => new stdClass]);
    }
}

if ($api === 'booking') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail('Method not allowed', 405);
    $in = json_decode(file_get_contents('php://input'), true);
    if (!is_array($in)) fail('Invalid request');
    if (!empty($in['website'])) fail('Invalid request'); // honeypot anti-spam

    try {
        ensure_schema();
        $s = read_stay($in);
        $room = $s['room']; $P = $s['P'];

        $name = trim((string)($in['name'] ?? ''));
        $contact = trim((string)($in['contact'] ?? ''));
        $note = trim((string)($in['note'] ?? ''));
        if ($name === '' || $contact === '') fail('Name and contact are required');
        if (mb_strlen($name) > 120 || mb_strlen($contact) > 160 || mb_strlen($note) > 2000) fail('Input too long');
        $channel = ($in['channel'] ?? '') === 'email' ? 'email' : 'whatsapp';

        // Cek sekali lagi ke Beds24 tepat sebelum menyimpan, supaya tidak terjadi double booking.
        $roomId = (int)($room['beds24_room_id'] ?? 0);
        $useB24 = b24_enabled() && $roomId;
        if ($useB24) {
            try {
                $a = b24_availability($roomId, $s['checkin'], $s['checkout'], $s['units']);
            } catch (Throwable $e) { $a = null; }
            if ($a && !$a['available']) fail('Sorry, this room is no longer available for those dates. Please pick other dates or another room.', 409, 'unavailable');
        }

        // Harga dihitung ulang di server dari database, jadi tidak bisa dimanipulasi dari browser.
        $ratePerNight = (int)round($room['rate'] * $s['units'] * (1 - $P['discount']));
        $total = $ratePerNight * $s['nights'];

        // Kalau harga Beds24 aktif, harga Beds24 yang dipakai; hitungan di atas hanya cadangan.
        if ($useB24 && b24_prices_on()) {
            try { $b24Total = b24_stay_total($room, $s['checkin'], $s['checkout'], $s['guests']); }
            catch (Throwable $e) { $b24Total = null; }
            if ($b24Total) {
                $total = $b24Total;
                $ratePerNight = (int)round($total / max(1, $s['nights']));
            }
        }

        $ins = db()->prepare("INSERT INTO bookings
            (room_id, room_name, plan_code, plan_name, checkin, checkout, nights, guests, per_bed, rate_per_night, total, guest_name, contact, note, channel)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
        $ins->execute([$room['id'], $room['name'], $s['planCode'], $P['name'], $s['checkin'], $s['checkout'],
            $s['nights'], $s['guests'], (int)$room['per_bed'], $ratePerNight, $total, $name, $contact, $note, $channel]);
        $id = (int)db()->lastInsertId();

        // Kirim ke Beds24. Kalau gagal, booking tetap tersimpan dan admin bisa mengirim ulang dari admin.php.
        $synced = $useB24 ? b24_push_booking($id) : false;

        json_out(['ok' => true, 'id' => $id, 'total' => $total, 'beds24' => $synced]);
    } catch (Throwable $e) {
        fail('Server error', 500);
    }
}

if ($api !== '') fail('Unknown request', 404);

// Nomor WhatsApp untuk tombol melayang di pojok kanan bawah (diatur di admin → Website Settings).
try { $waNumber = preg_replace('/\D/', '', settings_all()['whatsapp'] ?? ''); }
catch (Throwable $e) { $waNumber = ''; }

// Ikon di tab browser (favicon), diatur di admin → Website Settings → Browser Tab Icon.
$favicon = site_icon();
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Canggu Social House · Hostel in Canggu, Bali</title>
<?php if ($favicon !== ''): ?>
<link rel="icon" href="<?= htmlspecialchars($favicon, ENT_QUOTES, 'UTF-8') ?>">
<link rel="apple-touch-icon" href="<?= htmlspecialchars($favicon, ENT_QUOTES, 'UTF-8') ?>">
<?php endif; ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,300..800&family=Cormorant+Garamond:wght@500;600&family=Caveat:wght@500;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/style.css">
<style>
/* Tombol WhatsApp melayang: tetap di pojok kanan bawah walau halaman di-scroll */
.wa-float{position:fixed;right:max(20px,env(safe-area-inset-right));bottom:max(20px,env(safe-area-inset-bottom));z-index:999;
  width:60px;height:60px;border-radius:50%;background:#25D366;color:#fff;display:flex;align-items:center;justify-content:center;
  box-shadow:0 6px 20px rgba(0,0,0,.3);transition:transform .15s ease}
.wa-float:hover{transform:scale(1.08)}
.wa-float:focus-visible{outline:3px solid #fff;outline-offset:3px}
.wa-float svg{width:32px;height:32px}
@media (max-width:600px){.wa-float{width:54px;height:54px}.wa-float svg{width:28px;height:28px}}
@media (prefers-reduced-motion:reduce){.wa-float{transition:none}}
/* Bagian booking: hanya satu tombol "Book" */
.summary .actions #bookBtn{width:100%}
.summary .msg.ok{color:inherit;font-weight:600}
</style>
</head>
<body>
<div class="site-msg" id="siteMsg" role="status"></div>

<header class="nav" id="siteNav">
  <div class="wrap">
    <a class="brand" href="#top">
      <img class="mark" id="logoNav" alt="" width="40" height="40">
      <span><span id="brandName"></span><small id="brandTag"></small></span>
    </a>
    <nav aria-label="Main">
      <a href="#stay" data-i18n="nav.stay">Stay plans</a><a href="#rooms" data-i18n="nav.rooms">Rooms</a><a href="#house" data-i18n="nav.house">The house</a><a href="#life" data-i18n="nav.life">Daily activities</a>
    </nav>
    <div class="lang" role="group" aria-label="Language">
      <button type="button" data-lang="en">EN</button><button type="button" data-lang="id">ID</button>
    </div>
    <a class="btn nav-book" href="#book" data-i18n="nav.book">Book a stay</a>
    <button class="burger" type="button" id="menuOpen" aria-controls="menu" aria-expanded="false" data-i18n-aria="menu.open" aria-label="Open menu">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
    </button>
  </div>
</header>

<!-- Menu layar penuh (HP) -->
<div class="menu" id="menu" role="dialog" aria-modal="true" aria-label="Menu" hidden>
  <div class="menu-top">
    <div class="lang lang-dark" role="group" aria-label="Language">
      <button type="button" data-lang="en">EN</button><button type="button" data-lang="id">ID</button>
    </div>
    <button class="menu-close" type="button" id="menuClose" data-i18n-aria="menu.close" aria-label="Close menu">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 5l14 14M19 5L5 19"/></svg>
    </button>
  </div>
  <div class="menu-body">
    <div class="menu-logo"><img id="logoMenu" alt=""></div>
    <nav class="menu-links" aria-label="Menu">
      <a href="#top" data-i18n="nav.home">Home</a>
      <a href="#stay" data-i18n="nav.stay">Stay plans</a>
      <a href="#rooms" data-i18n="nav.rooms">Rooms</a>
      <a href="#house" data-i18n="nav.house">The house</a>
      <a href="#life" data-i18n="nav.life">Daily activities</a>
    </nav>
    <a class="menu-book" href="#book"><span data-i18n="nav.book">Book a stay</span>
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
    </a>
  </div>
</div>

<main id="top">
  <section class="hero" aria-label="Welcome" style="padding:0">
    <img id="heroImg" alt="">
    <div class="wrap">
      <h1 id="heroTitle"></h1>
      <span class="hero-line" aria-hidden="true"></span>
      <p id="heroText"></p>
      <a class="hero-cta" href="#rooms"><span data-i18n="hero.explore">Explore the rooms</span>
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
      </a>
      <div class="quick" role="group" aria-label="Quick booking">
        <label><span data-i18n="f.room">Room</span>
          <select id="qRoom"></select>
        </label>
        <label><span data-i18n="f.checkin">Check-in</span>
          <input type="date" id="qDate">
        </label>
        <label><span data-i18n="q.stay">Stay</span>
          <select id="qPlan"></select>
        </label>
        <button class="btn pool" type="button" id="qGo" data-i18n="q.go">Check price</button>
      </div>
    </div>
  </section>

  <section id="stay">
    <div class="wrap">
      <div class="head">
        <h2 id="stayTitle"></h2>
        <p class="lede" id="stayLede"></p>
      </div>
      <div class="plans" id="planGrid"></div>
    </div>
  </section>

  <section id="rooms" style="padding-top:24px">
    <div class="wrap">
      <div class="head">
        <h2 id="roomsTitle"></h2>
        <p class="lede" id="roomsLede"></p>
      </div>
      <div class="rooms" id="roomList"></div>
    </div>
  </section>

  <section id="house" class="house">
    <div class="wrap">
      <div class="head">
        <h2 id="houseTitle"></h2>
        <p class="lede" id="houseLede"></p>
      </div>
      <div class="mosaic" id="mosaic"></div>
    </div>
  </section>

  <section id="life" class="life">
    <div class="wrap">
      <div class="head">
        <h2 id="lifeTitle"></h2>
        <p class="lede" id="lifeLede"></p>
      </div>
      <div class="board">
        <div class="board-top">
          <h3 id="boardTitle" data-i18n="board.week">This week at the house</h3>
          <div class="days" role="tablist" aria-label="Day of the week" id="days"></div>
        </div>
        <div class="sched" id="sched" role="tabpanel" aria-live="polite"></div>
        <div class="legend" id="legend"></div>
      </div>
    </div>
  </section>

  <section id="book">
    <div class="wrap">
      <div class="head">
        <h2 id="bookTitle"></h2>
        <p class="lede" id="bookLede"></p>
      </div>
      <div class="book-grid">
        <form id="bookForm" novalidate>
          <label class="field full"><span data-i18n="f.room">Room</span>
            <select id="bRoom"></select>
          </label>
          <fieldset>
            <legend data-i18n="f.plan">Stay plan</legend>
            <div class="seg" id="seg"></div>
          </fieldset>
          <label class="field"><span data-i18n="f.checkin">Check-in</span>
            <input type="date" id="bDate" required>
          </label>
          <label class="field"><span id="lenLabel">Nights</span>
            <select id="bLen"></select>
          </label>
          <label class="field" id="guestField"><span id="guestLabel">Guests</span>
            <select id="bGuests"></select>
          </label>
          <label class="field"><span data-i18n="f.name">Full name</span>
            <input type="text" id="bName" autocomplete="name" required>
          </label>
          <label class="field full"><span data-i18n="f.contact">WhatsApp or email</span>
            <input type="text" id="bContact" autocomplete="email" required>
          </label>
          <label class="field full"><span><span data-i18n="f.note">Anything we should know?</span> <span style="font-size:13px" data-i18n="f.optional">(optional)</span></span>
            <textarea id="bNote" data-i18n-ph="f.notePh" placeholder="Arrival time, surf level, airport pick-up..."></textarea>
          </label>
          <input type="text" id="bWebsite" name="website" tabindex="-1" autocomplete="off" aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px">
          <p class="note" data-i18n="f.disclaimer">This is a booking request. Nothing is charged until we confirm availability with you.</p>
        </form>

        <aside class="summary" aria-live="polite">
          <h3 id="sRoom"></h3>
          <dl>
            <dt data-i18n="s.dates">Dates</dt><dd id="sDates">—</dd>
            <dt data-i18n="s.nights">Nights</dt><dd id="sNights">—</dd>
            <dt data-i18n="s.rate">Rate per night</dt><dd id="sRate">—</dd>
            <dt data-i18n="s.disc">Plan discount</dt><dd id="sDisc">—</dd>
          </dl>
          <div class="total"><span data-i18n="s.total">Total</span><b id="sTotal">—</b></div>
          <div class="avail" id="sAvail" role="status"></div>
          <div class="save" id="sSave"></div>
          <ul id="sPerks"></ul>
          <div class="actions">
            <button class="btn pool" type="button" id="bookBtn" data-i18n="s.book">Book</button>
          </div>
          <div class="msg" id="msg" role="status"></div>
        </aside>
      </div>
    </div>
  </section>
</main>

<footer>
  <div class="wrap">
    <div>
      <div class="logo-card"><img id="logoFoot" alt="" width="280"></div>
      <p id="footText"></p>
    </div>
    <div>
      <h4 data-i18n="foot.visit">Visit</h4>
      <ul><li><a href="#rooms" data-i18n="nav.rooms">Rooms</a></li><li><a href="#life" data-i18n="nav.life">Daily activities</a></li><li><a href="#stay" data-i18n="nav.stay">Stay plans</a></li></ul>
    </div>
    <div>
      <h4 data-i18n="foot.contact">Contact</h4>
      <ul><li><a id="fWa" href="#">WhatsApp</a></li><li><a id="fMail" href="#">Email</a></li><li><a id="fIg" href="#">Instagram</a></li></ul>
    </div>
  </div>
</footer>

<?php if ($waNumber !== ''): ?>
<a class="wa-float" href="https://wa.me/<?= htmlspecialchars($waNumber, ENT_QUOTES) ?>" target="_blank" rel="noopener" data-i18n-aria="wa.chat" aria-label="Chat with us on WhatsApp" title="Chat with us on WhatsApp">
  <svg viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <path d="M16 4.5a11.5 11.5 0 0 0-9.9 17.3L4.5 27.5l5.9-1.5A11.5 11.5 0 1 0 16 4.5z"/>
    <path d="M12 11.5c0 5 3.5 8.5 8.5 8.5l1.2-2.3-2.7-1.4-1.1 1.1c-1.500-.6-2.7-1.800-3.300-3.300l1.1-1.1-1.4-2.7z" fill="currentColor" stroke="none"/>
  </svg>
</a>
<?php endif; ?>

<script src="assets/app.js"></script>
</body>
</html>
