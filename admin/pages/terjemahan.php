<?php
defined('CSH_ADMIN') || exit('No direct access.');

/* ---------- halaman: Translations (Bahasa Indonesia) ----------
   Daftar semua teks isi website (dari Website Settings, Rooms, Packages, Activities, Facilities).
   Admin mengisi versi Indonesianya. Teks yang dikosongkan akan tampil dalam Bahasa Inggris. */
function page_terjemahan() {
    $strings = i18n_strings(['site' => get_site_content(), 'all_rooms' => get_rooms(false)]);

    if (is_post()) {
        check_csrf();
        $ins = db()->prepare(
            "INSERT INTO translations (hash, src, id_text) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE src = VALUES(src), id_text = VALUES(id_text)"
        );
        $del = db()->prepare("DELETE FROM translations WHERE hash = ?");
        $n = 0;
        foreach ((array)($_POST['tr'] ?? []) as $hash => $text) {
            if (!isset($strings[$hash])) continue;          // teks sudah tidak dipakai
            $text = trim((string)$text);
            if ($text === '') { $del->execute([$hash]); continue; }
            $ins->execute([$hash, $strings[$hash], $text]);
            $n++;
        }
        flash("Translations saved ($n translated).");
        redirect('admin.php?p=terjemahan' . (isset($_GET['todo']) ? '&todo=1' : ''));
    }

    $map = i18n_map();
    $done = count(array_filter(array_keys($strings), fn($h) => trim($map[$h] ?? '') !== ''));
    $todoOnly = isset($_GET['todo']);
    $rows = $todoOnly
        ? array_filter($strings, fn($s, $h) => trim($map[$h] ?? '') === '', ARRAY_FILTER_USE_BOTH)
        : $strings;

    layout_start('Translations (Bahasa Indonesia)', 'terjemahan');
    ?>
<p class="hint" style="margin-top:-6px">
    Website pelanggan punya tombol <b>EN / ID</b>. Teks dari database ditulis dalam Bahasa Inggris;
    isi kolom kanan dengan terjemahan Bahasa Indonesia. Kolom yang dibiarkan kosong tetap tampil dalam Bahasa Inggris.
    Kalau teks Inggrisnya diubah (misalnya nama kamar), terjemahannya perlu diisi lagi.
</p>

<div class="tabs">
  <a href="admin.php?p=terjemahan"<?= $todoOnly ? '' : ' class="on"' ?>>All texts <span class="n"><?= count($strings) ?></span></a>
  <a href="admin.php?p=terjemahan&todo=1"<?= $todoOnly ? ' class="on"' : '' ?>>Not translated yet <span class="n"><?= count($strings) - $done ?></span></a>
</div>

<?php if (!$rows): ?>
  <div class="card"><p class="hint" style="margin:0">All texts are translated. 🎉</p></div>
<?php else: ?>
<form method="post">
  <?= csrf_field() ?>
  <div class="table-wrap">
    <table>
      <thead><tr><th style="width:45%">English</th><th>Bahasa Indonesia</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $hash => $src): $long = mb_strlen($src) > 60 || str_contains($src, "\n"); ?>
        <tr>
          <td><?= nl2br(e($src)) ?></td>
          <td>
            <?php if ($long): ?>
              <textarea name="tr[<?= e($hash) ?>]" rows="3" style="min-height:0" aria-label="Indonesian for: <?= e(mb_substr($src, 0, 60)) ?>"><?= e($map[$hash] ?? '') ?></textarea>
            <?php else: ?>
              <input type="text" name="tr[<?= e($hash) ?>]" value="<?= e($map[$hash] ?? '') ?>" aria-label="Indonesian for: <?= e($src) ?>">
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="savebar actions">
    <button class="btn" type="submit">Save translations</button>
    <a class="btn ghost" href="index.php?lang=id" target="_blank" rel="noopener">Preview website (ID) ↗</a>
  </div>
</form>
<?php endif;
    layout_end();
}
