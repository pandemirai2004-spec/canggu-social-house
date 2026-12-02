<?php
defined('CSH_ADMIN') || exit('No direct access.');

/* ---------- halaman: kamar-form ---------- */
function page_kamar_form() {
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$room = null;

if ($id) {
    $st = db()->prepare("SELECT * FROM rooms WHERE id = ?");
    $st->execute([$id]);
    $room = $st->fetch();

    if (!$room) {
        flash('Room not found.', 'err');
        redirect('admin.php?p=kamar');
    }
}

if (is_post()) {
    check_csrf();

    $data = [
        'name' => post('name'),
        'kind' => post('kind'),
        'rate' => max(0, (int)preg_replace('/\D/', '', post('rate'))),
        'per_bed' => isset($_POST['per_bed']) ? 1 : 0,
        'max_guests' => max(1, (int)post('max_guests', '1')),
        'tall_photo' => isset($_POST['tall_photo']) ? 1 : 0,
        'is_active' => isset($_POST['is_active']) ? 1 : 0,
        'description' => post('description'),
        'features' => implode("\n", lines(post('features'))),
    ];

    if ($data['name'] === '') {
        flash('Room name is required.', 'err');
    } else {
        $pdo = db();
        $pdo->beginTransaction();

        try {
            if ($id) {
                $pdo->prepare("
                    UPDATE rooms
                    SET name=?, kind=?, rate=?, per_bed=?, max_guests=?, tall_photo=?, is_active=?, description=?, features=?
                    WHERE id=?
                ")->execute([...array_values($data), $id]);
            } else {
                $next = (int)$pdo->query("
                    SELECT COALESCE(MAX(sort_order),0)+1 FROM rooms
                ")->fetchColumn();

                $pdo->prepare("
                    INSERT INTO rooms
                    (name, kind, rate, per_bed, max_guests, tall_photo, is_active, description, features, sort_order)
                    VALUES (?,?,?,?,?,?,?,?,?,?)
                ")->execute([...array_values($data), $next]);

                $id = (int)$pdo->lastInsertId();
            }

            // Bahasa Indonesia
            tr_save('name', $data['name']);
            tr_save('kind', $data['kind']);
            tr_save('description', $data['description']);
            tr_save('features', $data['features'], true);

            // Existing photos: update description/order or delete
            $toDelete = [];

            foreach ((array)($_POST['img'] ?? []) as $imgId => $im) {
                $imgId = (int)$imgId;

                if (!empty($im['delete'])) {
                    $p = $pdo->prepare("
                        SELECT path FROM room_images
                        WHERE id = ? AND room_id = ?
                    ");
                    $p->execute([$imgId, $id]);

                    if ($path = $p->fetchColumn()) {
                        $toDelete[] = $path;
                    }

                    $pdo->prepare("
                        DELETE FROM room_images
                        WHERE id = ? AND room_id = ?
                    ")->execute([$imgId, $id]);
                } else {
                    $alt = trim((string)($im['alt'] ?? ''));
                    tr_save("img[$imgId][alt]", $alt);

                    $pdo->prepare("
                        UPDATE room_images
                        SET alt = ?, sort_order = ?
                        WHERE id = ? AND room_id = ?
                    ")->execute([
                        $alt,
                        (int)($im['order'] ?? 0),
                        $imgId,
                        $id
                    ]);
                }
            }

            // New photos
            $next = (int)$pdo->query("
                SELECT COALESCE(MAX(sort_order),0)
                FROM room_images
                WHERE room_id = " . (int)$id
            )->fetchColumn();

            $added = 0;

            foreach (files_multi('new_photos') as $f) {
                if ($path = save_upload($f, 'room')) {
                    $pdo->prepare("
                        INSERT INTO room_images
                        (room_id, path, alt, sort_order)
                        VALUES (?,?,?,?)
                    ")->execute([
                        $id,
                        $path,
                        $data['name'],
                        ++$next
                    ]);

                    $added++;
                }
            }

            $pdo->commit();

            foreach ($toDelete as $p) {
                delete_upload($p);
            }

            flash(
                'Room “' . $data['name'] . '” saved' .
                ($added ? " (+$added photo" . ($added > 1 ? 's' : '') . ")" : '') .
                '.'
            );

            redirect('admin.php?p=kamar-form&id=' . $id);

        } catch (Throwable $ex) {
            $pdo->rollBack();

            flash(
                $ex instanceof Exception && !($ex instanceof PDOException)
                    ? $ex->getMessage()
                    : 'Failed to save: ' . $ex->getMessage(),
                'err'
            );
        }
    }

    $room = array_merge($room ?? [], $data);
}

$r = $room ?? [
    'name' => '',
    'kind' => '',
    'rate' => 500000,
    'per_bed' => 0,
    'max_guests' => 2,
    'tall_photo' => 0,
    'is_active' => 1,
    'description' => '',
    'features' => ''
];

$images = [];

if ($id) {
    $st = db()->prepare("
        SELECT * FROM room_images
        WHERE room_id = ?
        ORDER BY sort_order, id
    ");
    $st->execute([$id]);
    $images = $st->fetchAll();
}

layout_start($id ? 'Edit Room' : 'Add Room', 'kamar');
?>

<p><a href="admin.php?p=kamar">← Back to Room List</a></p>

<form method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>

    <?php if ($id): ?>
        <input type="hidden" name="id" value="<?= $id ?>">
    <?php endif; ?>

    <div class="card">
        <h2>Room Information</h2>

        <p class="hint">
            Fill in English (EN) and Bahasa Indonesia (ID). Guests who switch the website to ID see the ID text;
            if an ID field is empty, the English text is shown.
        </p>

        <?= bi_field('Room Name', 'name', $r['name'], ['required' => true]) ?>
        <?= bi_field('Type / Small Label', 'kind', $r['kind'], ['placeholder' => 'e.g. Private · Rooms 1–4']) ?>

        <div class="grid cols-2">

            <label class="field">
                <span>Price per Night (Rp)</span>
                <input
                    type="number"
                    name="rate"
                    min="0"
                    step="1000"
                    required
                    value="<?= (int)$r['rate'] ?>"
                >
                <small>
                    Daily package price. Weekly and Monthly discounts are calculated automatically.
                </small>
            </label>

            <label class="field">
                <span>Maximum Capacity</span>
                <input
                    type="number"
                    name="max_guests"
                    min="1"
                    max="50"
                    value="<?= (int)$r['max_guests'] ?>"
                >
                <small>
                    Number of guests, or number of beds for dormitories.
                </small>
            </label>

        </div>

        <label class="check">
            <input
                type="checkbox"
                name="per_bed"
                <?= $r['per_bed'] ? 'checked' : '' ?>
            >
            Price is calculated per bed (dormitory)
        </label>

        <label class="check">
            <input
                type="checkbox"
                name="tall_photo"
                <?= $r['tall_photo'] ? 'checked' : '' ?>
            >
            Display the main photo as a tall portrait image
        </label>

        <label class="check">
            <input
                type="checkbox"
                name="is_active"
                <?= $r['is_active'] ? 'checked' : '' ?>
            >
            Display on the customer website
        </label>

        <?= bi_field('Description', 'description', $r['description'], ['rows' => 4]) ?>
        <?= bi_field('Room Features', 'features', $r['features'], ['list' => true, 'rows' => 5]) ?>
    </div>

    <div class="card">
        <h2>Room Photos</h2>

        <p class="hint">
            The photo with the lowest order number becomes the main photo.
            Check “Delete” to remove a photo.
        </p>

        <?php if ($images): ?>

            <div class="photos">

                <?php foreach ($images as $im): ?>

                    <div class="photo">

                        <img
                            src="<?= e(img_url($im['path'])) ?>"
                            alt=""
                        >

                        <div class="meta">

                            <div class="row">
                                <span>Order</span>
                                <input
                                    type="number"
                                    name="img[<?= $im['id'] ?>][order]"
                                    value="<?= (int)$im['sort_order'] ?>"
                                >
                            </div>

                            <div class="row">
                                <span>Desc. <em class="lang">EN</em></span>
                                <input
                                    type="text"
                                    name="img[<?= $im['id'] ?>][alt]"
                                    value="<?= e($im['alt']) ?>"
                                >
                            </div>

                            <?php $ak = 'img.' . $im['id'] . '.alt'; $aw = tr_lookup($im['alt']); ?>
                            <div class="row">
                                <span>Desc. <em class="lang id">ID</em></span>
                                <input
                                    type="text"
                                    lang="id"
                                    name="idn[<?= $ak ?>]"
                                    value="<?= e($aw) ?>"
                                    placeholder="Empty = English"
                                >
                                <input type="hidden" name="idn_was[<?= $ak ?>]" value="<?= e($aw) ?>">
                            </div>

                            <label
                                class="check"
                                style="margin:0;color:var(--danger)"
                            >
                                <input
                                    type="checkbox"
                                    name="img[<?= $im['id'] ?>][delete]"
                                    value="1"
                                >
                                Delete this photo
                            </label>

                        </div>
                    </div>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

        <label class="field">
            <span>Add New Photos</span>

            <input
                type="file"
                name="new_photos[]"
                accept="image/*"
                multiple
            >

            <small>
                You can select multiple photos at once.
                JPG/PNG/WEBP, maximum
                <?= (int)config('max_upload_mb') ?> MB per photo.
            </small>
        </label>
    </div>

    <div class="savebar actions">

        <button class="btn" type="submit">
            Save Room
        </button>

        <a class="btn ghost" href="admin.php?p=kamar">
            Cancel
        </a>

    </div>

</form>

<?php layout_end(); ?>
<?php
}
