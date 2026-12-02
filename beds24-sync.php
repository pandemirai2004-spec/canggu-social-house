<?php
/* =====================================================================
   SINKRON STATUS BOOKING: Beds24 → website (arah balik)
   ---------------------------------------------------------------------
   Dipakai oleh admin.php (otomatis saat Dashboard/Bookings dibuka)
   dan oleh beds24-webhook.php (dipanggil langsung oleh Beds24).
   Aturan:
     - Beds24 confirmed            → Confirmed
     - Beds24 new / request        → New
     - Beds24 cancelled (semua)    → Cancelled
     - Booking berstatus Completed di website tidak pernah ditimpa.
     - Booking yang perubahan terakhirnya gagal terkirim ke Beds24
       (ada beds24_note) dilewati, supaya perubahan admin tidak hilang.
   ===================================================================== */

/* Kunci rahasia untuk alamat webhook. Dibuat sekali, lalu disimpan di settings. */
function b24_webhook_key(): string {
    static $key = null;
    if ($key !== null) return $key;

    $key = (string)(settings_all()['beds24_webhook_key'] ?? '');
    if ($key === '') {
        $key = bin2hex(random_bytes(16));
        save_settings(['beds24_webhook_key' => $key]);
    }
    return $key;
}

/* Ambil status terbaru dari Beds24 dan samakan ke tabel bookings.
   $force = false → paling sering sekali per 30 detik.
   Mengembalikan jumlah booking yang statusnya berubah. */
function b24_pull_statuses(bool $force = false): int {
    if (!b24_enabled()) return 0;

    $s = settings_all();
    if (!$force && time() - (int)($s['beds24_last_pull'] ?? 0) < 30) return 0;
    save_settings(['beds24_last_pull' => time()]);

    $local = db()->query(
        "SELECT id, status, beds24_ids, beds24_note
         FROM bookings
         WHERE beds24_ids IS NOT NULL AND beds24_ids <> '' AND status <> 'selesai'"
    )->fetchAll();
    if (!$local) return 0;

    // Booking Beds24 untuk properti ini, termasuk yang sudah lewat 60 hari terakhir
    $q = ['departureFrom' => date('Y-m-d', strtotime('-60 days'))];
    if (($s['beds24_property_id'] ?? '') !== '') $q['propertyId'] = $s['beds24_property_id'];

    $remote = [];
    for ($page = 1; $page <= 20; $page++) {
        $res = b24_api('GET', '/bookings', $q + ['page' => $page]);
        foreach ((array)($res['data'] ?? []) as $b) {
            if (isset($b['id'])) {
                $remote[(int)$b['id']] = strtolower((string)($b['status'] ?? ''));
            }
        }
        if (empty($res['pages']['nextPageExists'])) break;
    }

    $upd = db()->prepare("UPDATE bookings SET status = ? WHERE id = ?");
    $changed = 0;

    foreach ($local as $b) {
        if (!empty($b['beds24_note'])) continue;

        $sts = [];
        foreach (array_filter(array_map('intval', explode(',', (string)$b['beds24_ids']))) as $bid) {
            if (isset($remote[$bid])) $sts[] = $remote[$bid];
        }
        if (!$sts) continue;

        if (in_array('confirmed', $sts, true)) {
            $new = 'dikonfirmasi';
        } elseif (array_unique($sts) === ['cancelled']) {
            $new = 'dibatalkan';
        } elseif (array_intersect($sts, ['new', 'request'])) {
            $new = 'baru';
        } else {
            continue;
        }

        if ($new !== $b['status']) {
            $upd->execute([$new, $b['id']]);
            $changed++;
        }
    }

    return $changed;
}
