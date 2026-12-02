<?php
defined('CSH_ADMIN') || exit('No direct access.');

/* ---------- halaman: fasilitas ---------- */
function page_fasilitas() {
if (is_post()) {
    check_csrf();

    $old = [];

    /* delete one tile */
    if (isset($_POST['delete_tile'])) {
        $id = (int)$_POST['delete_tile'];

        $total = (int)db()->query(
            "SELECT COUNT(*) FROM house_tiles"
        )->fetchColumn();

        if ($total <= 1) {
            flash('At least one tile must remain.', 'err');
        } else {
            $p = db()->prepare(
                "SELECT image FROM house_tiles WHERE id = ?"
            );
            $p->execute([$id]);
            $img = $p->fetchColumn();

            db()->prepare(
                "DELETE FROM house_tiles WHERE id = ?"
            )->execute([$id]);

            if ($img) {
                delete_upload($img);
            }

            flash('Tile deleted.');
        }

        redirect('admin.php?p=fasilitas');
    }

    try {
        foreach ((array)($_POST['tile'] ?? []) as $id => $t) {
            $id = (int)$id;

            $vals = [
                trim((string)($t['title'] ?? '')),
                trim((string)($t['subtitle'] ?? '')),
                trim((string)($t['alt'] ?? ''))
            ];

            db()->prepare(
                "UPDATE house_tiles
                 SET title=?, subtitle=?, alt=?
                 WHERE id=?"
            )->execute([...$vals, $id]);

            tr_save("tile[$id][title]", $vals[0]);
            tr_save("tile[$id][subtitle]", $vals[1]);
            tr_save("tile[$id][alt]", $vals[2]);

            if ($path = save_upload(
                file_at('tile_img', $id),
                'house'
            )) {
                $p = db()->prepare(
                    "SELECT image
                     FROM house_tiles
                     WHERE id = ?"
                );

                $p->execute([$id]);

                $old[] = $p->fetchColumn();

                db()->prepare(
                    "UPDATE house_tiles
                     SET image = ?
                     WHERE id = ?"
                )->execute([$path, $id]);
            }
        }

        foreach ($old as $o) {
            delete_upload($o);
        }

        /* add a new tile (only when a photo is chosen) */
        $new = (array)($_POST['new'] ?? []);
        $newTitle = trim((string)($new['title'] ?? ''));
        $newSub = trim((string)($new['subtitle'] ?? ''));
        $newAlt = trim((string)($new['alt'] ?? ''));

        $newPath = save_upload(file_at('new_img'), 'house');

        if ($newPath) {
            $next = db()->query(
                "SELECT COALESCE(MAX(id), 0) + 1 AS id,
                        COALESCE(MAX(sort_order), 0) + 1 AS so
                 FROM house_tiles"
            )->fetch();

            db()->prepare(
                "INSERT INTO house_tiles
                 (id, image, alt, title, subtitle, sort_order)
                 VALUES (?, ?, ?, ?, ?, ?)"
            )->execute([
                (int)$next['id'],
                $newPath,
                $newAlt,
                $newTitle,
                $newSub,
                (int)$next['so']
            ]);

            tr_save('new[title]', $newTitle);
            tr_save('new[subtitle]', $newSub);
            tr_save('new[alt]', $newAlt);

            flash('Facilities saved. New tile added.');
        } elseif ($newTitle !== '' || $newSub !== '' || $newAlt !== '') {
            flash(
                'Facilities saved, but the new tile was not added: please choose a photo for it.',
                'err'
            );
        } else {
            flash('Facilities saved.');
        }

    } catch (Exception $ex) {
        flash($ex->getMessage(), 'err');
    }

    redirect('admin.php?p=fasilitas');
}

$tiles = db()->query(
    "SELECT *
     FROM house_tiles
     ORDER BY sort_order, id"
)->fetchAll();

layout_start(
    'Facilities (The House)',
    'fasilitas'
);
?>

<p
    class="hint"
    style="margin-top:-6px"
>
    Photo tiles in the “The House” section (currently <?= count($tiles) ?>).
    Tile 1 is displayed as the largest tile.
    Use “Add New Tile” at the bottom to add more.
    Fill in English (EN) and Bahasa Indonesia (ID); an empty ID field shows the English text.
</p>

<form
    method="post"
    enctype="multipart/form-data"
>

    <?= csrf_field() ?>

    <div class="grid cols-2">

    <?php foreach ($tiles as $n => $t): ?>

        <div class="card">

            <div style="display:flex;align-items:center;justify-content:space-between;gap:12px">

                <h2>
                    Tile <?= $n + 1 ?>
                    <?= $n === 0 ? ' (large)' : '' ?>
                </h2>

                <?php if (count($tiles) > 1): ?>
                    <button
                        class="btn danger sm"
                        type="submit"
                        form="delTile<?= $t['id'] ?>"
                    >
                        Delete
                    </button>
                <?php endif; ?>

            </div>

            <div
                class="img-field"
                style="margin-top:12px"
            >

                <img
                    id="prev<?= $t['id'] ?>"
                    src="<?= e(img_url($t['image'])) ?>"
                    alt=""
                >

                <div class="col">

                    <span>Replace Photo</span>

                    <input
                        type="file"
                        name="tile_img[<?= $t['id'] ?>]"
                        accept="image/*"
                        data-preview="prev<?= $t['id'] ?>"
                    >

                    <small class="muted">
                        Leave empty if you do not want to replace the photo.
                    </small>

                </div>

            </div>

            <?= bi_field('Title', "tile[{$t['id']}][title]", $t['title']) ?>
            <?= bi_field('Subtitle', "tile[{$t['id']}][subtitle]", $t['subtitle']) ?>
            <?= bi_field('Photo Description (Accessibility)', "tile[{$t['id']}][alt]", $t['alt']) ?>

        </div>

    <?php endforeach; ?>

        <div class="card" style="border-style:dashed">

            <h2>Add New Tile</h2>

            <div
                class="img-field"
                style="margin-top:12px"
            >

                <img
                    id="prevNew"
                    src="data:image/gif;base64,R0lGODlhAQABAAAAACH5BAEKAAEALAAAAAABAAEAAAICTAEAOw=="
                    alt=""
                >

                <div class="col">

                    <span>Photo</span>

                    <input
                        type="file"
                        name="new_img"
                        accept="image/*"
                        data-preview="prevNew"
                    >

                    <small class="muted">
                        Choose a photo, fill in the text, then click “Save Facilities”.
                    </small>

                </div>

            </div>

            <?= bi_field('Title', 'new[title]', '', ['maxlength' => 100]) ?>
            <?= bi_field('Subtitle', 'new[subtitle]', '') ?>
            <?= bi_field('Photo Description (Accessibility)', 'new[alt]', '') ?>

        </div>

    </div>

    <div class="savebar actions">

        <button
            class="btn"
            type="submit"
        >
            Save Facilities
        </button>

    </div>

</form>

<?php foreach ($tiles as $n => $t): ?>
    <form
        method="post"
        id="delTile<?= $t['id'] ?>"
        data-confirm="Delete tile <?= $n + 1 ?><?= $t['title'] !== '' ? ' “' . e($t['title']) . '”' : '' ?> and its photo?"
    >
        <?= csrf_field() ?>
        <input type="hidden" name="delete_tile" value="<?= $t['id'] ?>">
    </form>
<?php endforeach; ?>

<?php layout_end(); ?>
<?php
}
