<?php
defined('CSH_ADMIN') || exit('No direct access.');

/* Fungsi bersama semua halaman admin: sesi login, keamanan form (CSRF),
   tampilan angka/tanggal, upload foto, dan sinkron status booking ke Beds24. */

const STATUSES = [
    'baru' => 'New',
    'dikonfirmasi' => 'Confirmed',
    'selesai' => 'Completed',
    'dibatalkan' => 'Cancelled'
];

/* Called at the beginning of every admin page: database connection, login session, form security, and helper functions. */
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS'])
]);

session_name('csh_admin');
session_start();

/* ---------- display ---------- */
function e($s): string {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function rupiah($n): string {
    return 'Rp ' . number_format((float)$n, 0, ',', '.');
}

function tgl(?string $d, bool $withTime = false): string {
    if (!$d) return '-';

    $bulan = [
        1=>'Jan',
        'Feb',
        'Mar',
        'Apr',
        'May',
        'Jun',
        'Jul',
        'Aug',
        'Sep',
        'Oct',
        'Nov',
        'Dec'
    ];

    $t = strtotime($d);

    return date('j', $t) . ' ' .
           $bulan[(int)date('n', $t)] . ' ' .
           date('Y', $t) .
           ($withTime ? ', ' . date('H:i', $t) : '');
}

/* Photo paths in the database are relative to the website folder (same folder as admin.php). */
function img_url(?string $path): string {
    return $path ? ltrim($path, '/') : '';
}

/* ---------- page flow ---------- */
function redirect(string $url) {
    header('Location: ' . $url);
    exit;
}

function flash(string $msg, string $type = 'ok') {
    $_SESSION['flash'][] = [$type, $msg];
}

function take_flash(): array {
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function is_post(): bool {
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

/* ---------- login ---------- */
function current_admin(): ?array {
    return $_SESSION['admin'] ?? null;
}

function require_login() {
    if (!current_admin()) redirect('admin.php?p=login');

    // Automatically log out after 2 hours of inactivity
    if (time() - ($_SESSION['last_seen'] ?? 0) > 7200) {
        session_unset();
        flash('Your session has expired. Please log in again.', 'warn');
        redirect('admin.php?p=login');
    }

    $_SESSION['last_seen'] = time();
}

/* ---------- CSRF protection for all forms ---------- */
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf" value="' .
           e(csrf_token()) .
           '">';
}

function check_csrf() {
    if (
        empty($_POST) &&
        (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0
    ) {
        http_response_code(413);

        exit(
            'The total photo upload size is too large for the server. ' .
            'Upload fewer photos at once, or increase post_max_size in php.ini. ' .
            '<a href="javascript:history.back()">Go Back</a>'
        );
    }

    if (
        !hash_equals(
            csrf_token(),
            (string)($_POST['csrf'] ?? '')
        )
    ) {
        http_response_code(400);

        exit(
            'The form has expired. Please go back and reload the page.'
        );
    }
}


function post(string $k, string $default = ''): string {
    return trim((string)($_POST[$k] ?? $default));
}

/* ---------- photo upload ---------- */

/* Get a single file from $_FILES, including array inputs
   such as name="photo[]" or name="photo[3]". */
function file_at(string $field, $key = null): ?array {
    if (!isset($_FILES[$field])) return null;

    $f = $_FILES[$field];

    if ($key === null) {
        return is_array($f['name']) ? null : $f;
    }

    if (!isset($f['name'][$key])) return null;

    return [
        'name' => $f['name'][$key],
        'tmp_name' => $f['tmp_name'][$key],
        'error' => $f['error'][$key],
        'size' => $f['size'][$key]
    ];
}

function files_multi(string $field): array {
    if (
        !isset($_FILES[$field]) ||
        !is_array($_FILES[$field]['name'])
    ) {
        return [];
    }

    $out = [];

    foreach (array_keys($_FILES[$field]['name']) as $k) {
        $out[] = file_at($field, $k);
    }

    return $out;
}

/* Save a photo to the uploads/ folder and return its path,
   or null when no file was uploaded.
   Throws an Exception when the file is invalid. */
function save_upload(?array $f, string $prefix = 'img'): ?string {

    if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if (
        $f['error'] === UPLOAD_ERR_INI_SIZE ||
        $f['error'] === UPLOAD_ERR_FORM_SIZE
    ) {
        throw new Exception(
            "Photo \"{$f['name']}\" is too large."
        );
    }

    if ($f['error'] !== UPLOAD_ERR_OK) {
        throw new Exception(
            "Upload of \"{$f['name']}\" failed (error code {$f['error']})."
        );
    }

    $maxMb = (int)config('max_upload_mb');

    if ($f['size'] > $maxMb * 1024 * 1024) {
        throw new Exception(
            "Photo \"{$f['name']}\" is larger than {$maxMb} MB."
        );
    }

    $info = @getimagesize($f['tmp_name']);

    $types = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG => 'png',
        IMAGETYPE_WEBP => 'webp',
        IMAGETYPE_GIF => 'gif'
    ];

    if (!$info || !isset($types[$info[2]])) {
        throw new Exception(
            "\"{$f['name']}\" is not a valid image. " .
            "Please use JPG, PNG, WEBP, or GIF."
        );
    }

    $ext = $types[$info[2]];

    $rel =
        'uploads/' .
        preg_replace('/[^a-z0-9-]/', '', $prefix) .
        '-' .
        date('Ymd') .
        '-' .
        bin2hex(random_bytes(5)) .
        '.' .
        $ext;

    $abs = CSH_ROOT . '/' . $rel;

    if (
        !resize_image($f['tmp_name'], $abs, $info, $ext) &&
        !move_uploaded_file($f['tmp_name'], $abs)
    ) {
        throw new Exception(
            'The uploads/ folder is not writable.'
        );
    }

    return $rel;
}

/* Resize large photos (requires the GD extension).
   Returns false when resizing is not required or unavailable. */
function resize_image(
    string $src,
    string $dest,
    array $info,
    string $ext
): bool {

    $max = (int)config('max_image_px');

    [$w, $h] = $info;

    if (
        max($w, $h) <= $max ||
        !function_exists('imagecreatetruecolor') ||
        $ext === 'gif'
    ) {
        return false;
    }

    $load = [
        'jpg' => 'imagecreatefromjpeg',
        'png' => 'imagecreatefrompng',
        'webp' => 'imagecreatefromwebp'
    ][$ext];

    if (
        !function_exists($load) ||
        !($im = @$load($src))
    ) {
        return false;
    }

    $k = $max / max($w, $h);

    $nw = (int)round($w * $k);
    $nh = (int)round($h * $k);

    $out = imagecreatetruecolor($nw, $nh);

    if ($ext !== 'jpg') {
        imagealphablending($out, false);
        imagesavealpha($out, true);
    }

    imagecopyresampled(
        $out,
        $im,
        0,
        0,
        0,
        0,
        $nw,
        $nh,
        $w,
        $h
    );

    $ok =
        $ext === 'jpg'
            ? imagejpeg($out, $dest, 85)
            : (
                $ext === 'png'
                    ? imagepng($out, $dest, 6)
                    : imagewebp($out, $dest, 85)
            );

    imagedestroy($im);
    imagedestroy($out);

    return $ok;
}

/* Delete an old photo file (only inside the uploads/ folder). */
function delete_upload(?string $rel) {

    if (
        !$rel ||
        !preg_match(
            '#^uploads/[A-Za-z0-9._-]+$#',
            $rel
        )
    ) {
        return;
    }

    $abs = CSH_ROOT . '/' . $rel;

    if (is_file($abs)) {
        @unlink($abs);
    }
}

/* ---------- booking ↔ Beds24 ---------- */
function booking_row(int $id): ?array {
    $st = db()->prepare("SELECT * FROM bookings WHERE id = ?");
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

/* Menyamakan status sebuah booking di Beds24 (hanya kalau booking itu memang sudah ada di Beds24). */
function booking_sync_status(array $b, string $status) {
    $ids = array_filter(array_map('intval', explode(',', (string)($b['beds24_ids'] ?? ''))));
    if (!$ids || !b24_enabled()) return;
    try {
        b24_update_status($ids, $status);
        db()->prepare("UPDATE bookings SET beds24_note = NULL WHERE id = ?")->execute([$b['id']]);
        flash('Beds24 updated: booking is now “' . b24_status_for($status) . '”.');
    } catch (Throwable $ex) {
        db()->prepare("UPDATE bookings SET beds24_note = ? WHERE id = ?")->execute([mb_substr($ex->getMessage(), 0, 250), $b['id']]);
        flash('Saved here, but Beds24 was not updated: ' . $ex->getMessage(), 'warn');
    }
}

/* ---------- Bahasa Indonesia: kolom EN + ID berdampingan ----------
   Setiap teks website diisi dua kali di form-nya sendiri: kiri English, kanan Bahasa Indonesia.
   Terjemahan disimpan di tabel `translations` (kunci = sha1 teks English), jadi website tetap
   membaca terjemahan dengan cara yang sama. Kolom ID kosong = website menampilkan teks English. */

function tr_map(bool $fresh = false): array {
    static $m = null;
    if ($m === null || $fresh) $m = i18n_map();
    return $m;
}

/* "plan[daily][name]" -> "plan.daily.name" (kunci untuk idn[...]) */
function tr_key(string $name): string {
    return trim(str_replace(['][', '[', ']'], ['.', '.', ''], $name), '.');
}

/* Terjemahan sebuah teks. $list = teks satu-per-baris (fitur, perks): diterjemahkan per baris. */
function tr_lookup(?string $en, bool $list = false): string {
    $m = tr_map();
    $one = fn(string $s) => $s === '' ? '' : trim((string)($m[sha1($s)] ?? ''));
    if (!$list) return $one((string)$en);
    $out = array_map($one, lines($en));
    return implode('', $out) === '' ? '' : implode("\n", $out);
}

/* Menampilkan satu field dua bahasa. Opsi: rows (textarea), list, required, placeholder, hint, maxlength, type. */
function bi_field(string $label, string $name, ?string $en, array $o = []): string {
    $key  = tr_key($name);
    $list = !empty($o['list']);
    $area = $list || !empty($o['rows']);
    $rows = (int)($o['rows'] ?? 4);
    $was  = is_post() && isset($_POST['idn_was'][$key]) ? (string)$_POST['idn_was'][$key] : tr_lookup($en, $list);
    $id   = is_post() && isset($_POST['idn'][$key])     ? (string)$_POST['idn'][$key]     : $was;

    $box = function (string $n, string $v, string $extra) use ($area, $rows, $o) {
        if ($area) return '<textarea name="' . e($n) . '" rows="' . $rows . '"' . $extra . ">\n" . e($v) . '</textarea>';
        return '<input type="' . e($o['type'] ?? 'text') . '" name="' . e($n) . '" value="' . e($v) . '"' . $extra . '>';
    };
    $enExtra = (!empty($o['required']) ? ' required' : '')
             . (isset($o['maxlength']) ? ' maxlength="' . (int)$o['maxlength'] . '"' : '')
             . (isset($o['placeholder']) ? ' placeholder="' . e($o['placeholder']) . '"' : '');
    $idExtra = ' lang="id" placeholder="Empty = English text is shown"';

    $hint = $o['hint'] ?? ($list ? 'One item per line.' : '');

    return '<div class="bi">'
        . '<label class="field"><span>' . e($label) . ' <em class="lang">EN</em></span>'
        .   $box($name, (string)$en, $enExtra)
        .   ($hint !== '' ? '<small>' . e($hint) . '</small>' : '')
        . '</label>'
        . '<label class="field"><span>' . e($label) . ' <em class="lang id">ID</em></span>'
        .   $box('idn[' . $key . ']', $id, $idExtra)
        .   '<input type="hidden" name="idn_was[' . e($key) . ']" value="' . e($was) . '">'
        .   ($list ? '<small>Same order as the English list, one per line.</small>' : '')
        . '</label>'
        . '</div>';
}

/* Menyimpan isi kolom ID dari form untuk teks English $en (nilai English persis seperti disimpan di database). */
function tr_save(string $name, ?string $en, bool $list = false): void {
    $key = tr_key($name);
    if (!isset($_POST['idn'][$key])) return;
    $id  = (string)$_POST['idn'][$key];
    $was = (string)($_POST['idn_was'][$key] ?? '');

    if (!$list) {
        tr_put((string)$en, trim($id), trim($was) !== '');
        return;
    }
    $split = fn(string $s) => array_map('trim', preg_split('/\R/', rtrim($s)));
    $idL = $split(preg_replace('/^\R/', '', $id));
    $wasL = $split($was);
    foreach (lines($en) as $i => $line) {
        tr_put($line, $idL[$i] ?? '', ($wasL[$i] ?? '') !== '');
    }
}

/* $clear: kolom ID dulu berisi lalu dikosongkan admin -> hapus terjemahannya. */
function tr_put(string $en, string $id, bool $clear): void {
    if (trim($en) === '') return;
    if ($id === '') {
        if ($clear) db()->prepare("DELETE FROM translations WHERE hash = ?")->execute([sha1($en)]);
        return;
    }
    db()->prepare(
        "INSERT INTO translations (hash, src, id_text) VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE src = VALUES(src), id_text = VALUES(id_text)"
    )->execute([sha1($en), $en, $id]);
}
