<?php
/* =====================================================================
   WEBHOOK BEDS24 (beds24-webhook.php)
   Beds24 memanggil alamat ini setiap ada booking baru/berubah/batal.
   Alamat lengkapnya (dengan ?key=...) ada di admin → menu Beds24.
   ===================================================================== */
const CSH_ADMIN = true;
require_once __DIR__ . '/index.php';
require_once __DIR__ . '/beds24-sync.php';

header('Content-Type: text/plain; charset=utf-8');

if (!hash_equals(b24_webhook_key(), (string)($_GET['key'] ?? ''))) {
    http_response_code(403);
    exit('forbidden');
}

try {
    $n = b24_pull_statuses(true);
    echo "ok, $n booking(s) updated";
} catch (Throwable $e) {
    http_response_code(500);
    echo 'error';
}
