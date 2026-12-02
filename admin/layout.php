<?php
defined('CSH_ADMIN') || exit('No direct access.');

/* Admin page layout (sidebar menu + header). */
function layout_start(string $title, string $active = '') {
    $menu = [
        'index' => ['Dashboard', 'admin.php'],
        'booking' => ['Bookings', 'admin.php?p=booking'],
        'kamar' => ['Rooms', 'admin.php?p=kamar'],
        'paket' => ['Packages', 'admin.php?p=paket'],
        'aktivitas' => ['Activities', 'admin.php?p=aktivitas'],
        'fasilitas' => ['Facilities', 'admin.php?p=fasilitas'],
        'pengaturan' => ['Website Settings', 'admin.php?p=pengaturan'],
        'beds24' => ['Beds24', 'admin.php?p=beds24'],
        'akun' => ['My Account', 'admin.php?p=akun'],
    ];

    $baru = 0;
    try {
        $baru = (int)db()->query("SELECT COUNT(*) FROM bookings WHERE status = 'baru'")->fetchColumn();
    } catch (Throwable $e) {}

    $admin = current_admin();
    ?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($title) ?> · Canggu Social House Admin</title>
<?php if ($icon = site_icon('admin')): ?>
<link rel="icon" href="<?= e($icon) ?>">
<?php endif; ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,300..800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/admin.css">
</head>

<body>

<input type="checkbox" id="navToggle" class="nav-toggle" aria-label="Open menu">

<aside class="side">

  <a class="side-brand" href="admin.php">
    <img src="<?= e(img_url(settings_all()['logo'] ?? '')) ?>" alt="">
    <span>
      Admin
      <small>Canggu Social House</small>
    </span>
  </a>

  <nav>
    <?php foreach ($menu as $k => [$label, $href]): ?>
      <a href="<?= $href ?>"<?= $k === $active ? ' class="on" aria-current="page"' : '' ?>>
        <?= e($label) ?>
        <?php if ($k === 'booking' && $baru): ?>
          <span class="pill"><?= $baru ?></span>
        <?php endif; ?>
      </a>
    <?php endforeach; ?>
  </nav>

  <div class="side-foot">

    <a class="btn ghost sm" href="index.php" target="_blank" rel="noopener">
      View Customer Website ↗
    </a>

    <form method="post" action="admin.php?p=logout">
      <?= csrf_field() ?>
      <button class="linkish" type="submit">
        Log Out (<?= e($admin['username'] ?? '') ?>)
      </button>
    </form>

  </div>

</aside>

<main class="content">

  <header class="topbar">
    <label for="navToggle" class="burger" aria-hidden="true">☰</label>
    <h1><?= e($title) ?></h1>
  </header>

  <?php foreach (take_flash() as [$type, $msg]): ?>
    <div class="flash <?= e($type) ?>" role="status">
      <?= e($msg) ?>
    </div>
  <?php endforeach; ?>

<?php
}

function layout_end() {
    ?>
</main>

<script>

/* Delete button: ask for confirmation */
document.addEventListener("submit", e => {
  const msg = e.target.dataset.confirm;
  if (msg && !confirm(msg)) e.preventDefault();
});

/* Preview image before saving */
document.addEventListener("change", e => {
  const i = e.target;

  if (i.type !== "file" || !i.dataset.preview || !i.files[0]) return;

  const img = document.getElementById(i.dataset.preview);

  if (img) img.src = URL.createObjectURL(i.files[0]);
});

</script>

</body>
</html>

<?php
}
