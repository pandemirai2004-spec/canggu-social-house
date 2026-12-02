<?php
defined('CSH_ADMIN') || exit('No direct access.');

/* ---------- halaman: index ---------- */
function page_index() {
// Ambil status terbaru dari Beds24 (paling sering sekali per 30 detik)
try { b24_pull_statuses(); } catch (Throwable $e) {}
$count = fn($sql) => (int)db()->query($sql)->fetchColumn(); 
$baru = $count("SELECT COUNT(*) FROM bookings WHERE status = 'baru'"); 
$akanDatang = $count("SELECT COUNT(*) FROM bookings WHERE status = 'dikonfirmasi' AND checkin >= CURDATE()"); 
$kamarAktif = $count("SELECT COUNT(*) FROM rooms WHERE is_active = 1"); 
$bulanIni = (int)db()->query("SELECT COALESCE(SUM(total),0) FROM bookings WHERE status IN ('dikonfirmasi','selesai') AND DATE_FORMAT(checkin,'%Y-%m') = DATE_FORMAT(CURDATE(),'%Y-%m')")->fetchColumn(); 
$terbaru = db()->query("SELECT * FROM bookings ORDER BY created_at DESC LIMIT 6")->fetchAll(); 
 
layout_start('Dashboard', 'index'); 
?> 

<p class="hint" style="margin-top:-6px">
  Hello, <?= e(current_admin()['name'] ?: current_admin()['username']) ?>. 
  All changes you save here will be displayed directly on the customer website.
</p> 

<div class="stats"> 
  <a class="stat hl" href="admin.php?p=booking&status=baru">
    <small>New Bookings</small>
    <b><?= $baru ?></b>
  </a> 

  <a class="stat" href="admin.php?p=booking&status=dikonfirmasi">
    <small>Confirmed, Upcoming</small>
    <b><?= $akanDatang ?></b>
  </a> 

  <a class="stat" href="admin.php?p=kamar">
    <small>Active Rooms</small>
    <b><?= $kamarAktif ?></b>
  </a> 

  <div class="stat">
    <small>Booking Value This Month</small>
    <b style="font-size:22px;padding-top:8px"><?= rupiah($bulanIni) ?></b>
  </div> 
</div> 
 
<div class="card"> 
  <div class="actions" style="justify-content:space-between;margin-bottom:12px">
    <h2>Recent Bookings</h2>
    <a class="btn ghost sm" href="admin.php?p=booking">View All</a>
  </div> 

  <?php if (!$terbaru): ?> 
    <p class="muted">
      No bookings yet. Bookings from the customer website will appear here.
    </p> 
  <?php else: ?> 

  <div class="table-wrap">
    <table> 
      <thead>
        <tr>
          <th>#</th>
          <th>Guest</th>
          <th>Room & Package</th>
          <th>Check-in</th>
          <th class="num">Total</th>
          <th>Status</th>
        </tr>
      </thead> 

      <tbody> 
      <?php foreach ($terbaru as $b): ?> 
        <tr> 
          <td>
            <a href="admin.php?p=booking&id=<?= $b['id'] ?>">#<?= $b['id'] ?></a>
          </td> 

          <td>
            <?= e($b['guest_name']) ?>
            <div class="muted"><?= e($b['contact']) ?></div>
          </td> 

          <td>
            <?= e($b['room_name']) ?>
            <div class="muted">
              <?= e($b['plan_name']) ?> · <?= $b['nights'] ?> nights
            </div>
          </td> 

          <td><?= tgl($b['checkin']) ?></td> 

          <td class="num"><?= rupiah($b['total']) ?></td> 

          <td>
            <span class="badge <?= e($b['status']) ?>">
              <?= e(STATUSES[$b['status']] ?? ucfirst($b['status'])) ?>
            </span>
          </td> 
        </tr> 
      <?php endforeach; ?> 
      </tbody> 
    </table>
  </div> 

  <?php endif; ?> 
</div> 
 
<div class="card"> 
  <h2>Edit Website Content</h2> 
  <p class="hint">Choose the section you want to edit.</p> 

  <div class="actions"> 
    <a class="btn ghost" href="admin.php?p=kamar">Rooms & Prices</a> 
    <a class="btn ghost" href="admin.php?p=paket">Packages & Discounts</a> 
    <a class="btn ghost" href="admin.php?p=aktivitas">Activity Schedule</a> 
    <a class="btn ghost" href="admin.php?p=fasilitas">Facility Photos</a> 
    <a class="btn ghost" href="admin.php?p=pengaturan">Text, Logo & Contact</a> 
  </div> 
</div> 

<?php layout_end(); ?>
<?php
}
