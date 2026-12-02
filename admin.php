<?php
/* =====================================================================
   CANGGU SOCIAL HOUSE — WEBSITE ADMIN  (admin.php)
   ---------------------------------------------------------------------
   Alamat semua halaman admin tetap: admin.php?p=NAMA
   File ini hanya memuat bagian-bagian admin lalu memilih halamannya:

     admin/core.php            fungsi bersama (login, CSRF, upload foto, Beds24 status)
     admin/layout.php          tampilan sidebar + header admin
     admin/pages/dashboard.php Dashboard              (admin.php)
     admin/pages/booking.php   Bookings               (?p=booking)
     admin/pages/kamar.php     Rooms                  (?p=kamar)
     admin/pages/kamar-form.php Add / Edit Room       (?p=kamar-form)
     admin/pages/paket.php     Packages               (?p=paket)
     admin/pages/aktivitas.php Activities             (?p=aktivitas)
     admin/pages/fasilitas.php Facilities             (?p=fasilitas)
     admin/pages/pengaturan.php Website Settings      (?p=pengaturan)
     admin/pages/beds24.php    Beds24                 (?p=beds24)
     admin/pages/akun.php      My Account             (?p=akun)
     admin/pages/login.php     Login                  (?p=login)
     admin/pages/logout.php    Logout                 (?p=logout)

   Pengaturan database + fungsi database & API Beds24 diambil dari index.php.
   Login awal: username = admin, password = admin123 (segera ganti di My Account).
   ===================================================================== */
const CSH_ADMIN = true;
const CSH_ROOT = __DIR__;   // folder website (tempat admin.php, index.php dan uploads/)

require_once __DIR__ . '/index.php';
require_once __DIR__ . '/beds24-sync.php';
require_once __DIR__ . '/admin/core.php';
require_once __DIR__ . '/admin/layout.php';

/* ---------- router: memilih halaman dari admin.php?p=... ---------- */
$CSH_PAGES = [
    'index'      => 'dashboard',
    'booking'    => 'booking',
    'kamar'      => 'kamar',
    'kamar-form' => 'kamar-form',
    'paket'      => 'paket',
    'aktivitas'  => 'aktivitas',
    'fasilitas'  => 'fasilitas',
    'pengaturan' => 'pengaturan',
    'beds24'     => 'beds24',
    'akun'       => 'akun',
    'login'      => 'login',
    'logout'     => 'logout',
];
$p = (string)($_GET['p'] ?? 'index');
if (!isset($CSH_PAGES[$p])) $p = 'index';

if ($p !== 'login' && $p !== 'logout') {
    require_login();
    try { ensure_schema(); } catch (Throwable $e) {}
}

require __DIR__ . '/admin/pages/' . $CSH_PAGES[$p] . '.php';
('page_' . str_replace('-', '_', $p))();
