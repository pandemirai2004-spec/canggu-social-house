<?php
defined('CSH_ADMIN') || exit('No direct access.');

/* ---------- halaman: kamar ---------- */
function page_kamar() {
if (is_post()) {
    check_csrf();

    $id = (int)($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($action === 'toggle') {

        db()->prepare(
            "UPDATE rooms
             SET is_active = 1 - is_active
             WHERE id = ?"
        )->execute([$id]);

        flash('Room display status updated.');

    } elseif ($action === 'up' || $action === 'down') {

        $ids = db()->query(
            "SELECT id
             FROM rooms
             ORDER BY sort_order, id"
        )->fetchAll(PDO::FETCH_COLUMN);

        $i = array_search(
            $id,
            array_map('intval', $ids),
            true
        );

        $j = $action === 'up'
            ? $i - 1
            : $i + 1;

        if (
            $i !== false &&
            isset($ids[$j])
        ) {
            [$ids[$i], $ids[$j]] = [
                $ids[$j],
                $ids[$i]
            ];
        }

        $st = db()->prepare(
            "UPDATE rooms
             SET sort_order = ?
             WHERE id = ?"
        );

        foreach ($ids as $n => $rid) {
            $st->execute([
                $n + 1,
                $rid
            ]);
        }

    } elseif ($action === 'delete') {

        $paths = db()->prepare(
            "SELECT path
             FROM room_images
             WHERE room_id = ?"
        );

        $paths->execute([$id]);

        $files = $paths->fetchAll(
            PDO::FETCH_COLUMN
        );

        db()->prepare(
            "DELETE FROM rooms
             WHERE id = ?"
        )->execute([$id]);

        foreach ($files as $f) {
            delete_upload($f);
        }

        flash('Room deleted.');
    }

    redirect('admin.php?p=kamar');
}

$rooms = get_rooms(false);

$active = array_column(
    db()->query(
        "SELECT id, is_active
         FROM rooms"
    )->fetchAll(),
    'is_active',
    'id'
);

$plans = get_plans();

layout_start('Rooms', 'kamar');
?>

<div
    class="actions"
    style="justify-content:space-between;margin:-6px 0 16px"
>

    <p
        class="hint"
        style="margin:0"
    >
        The order below determines how rooms are displayed
        on the website. Weekly and Monthly prices are
        automatically calculated based on package discounts.
    </p>

    <a
        class="btn"
        href="admin.php?p=kamar-form"
    >
        + Add Room
    </a>

</div>

<div class="table-wrap">

<table>

    <thead>

        <tr>
            <th>Photo</th>
            <th>Room</th>
            <th class="num">Price / Night</th>

            <th class="num">
                <?= e($plans['weekly']['name']) ?>
            </th>

            <th class="num">
                <?= e($plans['monthly']['name']) ?>
            </th>

            <th>Capacity</th>
            <th>Visibility</th>
            <th>Actions</th>
        </tr>

    </thead>

    <tbody>

    <?php foreach ($rooms as $n => $r): ?>

        <tr>

            <td>

                <?php if ($r['imgs']): ?>

                    <img
                        class="thumb"
                        src="<?= e(
                            img_url(
                                $r['imgs'][0]['src']
                            )
                        ) ?>"
                        alt=""
                    >

                <?php else: ?>

                    <div class="thumb"></div>

                <?php endif; ?>

            </td>


            <td style="min-width:200px">

                <a
                    href="admin.php?p=kamar-form&id=<?= $r['id'] ?>"
                >
                    <b><?= e($r['name']) ?></b>
                </a>

                <div class="muted">

                    <?= e($r['kind']) ?>

                    ·

                    <?= count($r['imgs']) ?>

                    photos

                </div>

            </td>


            <td class="num">

                <?= rupiah($r['rate']) ?>

                <div class="muted">

                    <?= $r['perBed']
                        ? 'per bed'
                        : 'per room' ?>

                </div>

            </td>


            <td class="num">

                <?= rupiah(
                    $r['rate'] *
                    (1 - $plans['weekly']['discount'])
                ) ?>

            </td>


            <td class="num">

                <?= rupiah(
                    $r['rate'] *
                    (1 - $plans['monthly']['discount'])
                ) ?>

            </td>


            <td>

                <?= $r['max'] ?>

                <?= $r['perBed']
                    ? 'bed'
                    : 'guests' ?>

            </td>


            <td>

                <form
                    method="post"
                    class="inline"
                >

                    <?= csrf_field() ?>

                    <input
                        type="hidden"
                        name="id"
                        value="<?= $r['id'] ?>"
                    >

                    <input
                        type="hidden"
                        name="action"
                        value="toggle"
                    >

                    <button
                        class="badge <?= $active[$r['id']]
                            ? 'dikonfirmasi'
                            : 'off' ?>"
                        style="border:0;cursor:pointer"
                        title="Click to change visibility"
                    >

                        <?= $active[$r['id']]
                            ? 'Visible'
                            : 'Hidden' ?>

                    </button>

                </form>

            </td>


            <td>

                <div
                    class="actions"
                    style="gap:6px;flex-wrap:nowrap"
                >

                    <a
                        class="btn ghost sm"
                        href="admin.php?p=kamar-form&id=<?= $r['id'] ?>"
                    >
                        Edit
                    </a>


                    <form
                        method="post"
                        class="inline"
                    >

                        <?= csrf_field() ?>

                        <input
                            type="hidden"
                            name="id"
                            value="<?= $r['id'] ?>"
                        >

                        <button
                            class="btn ghost sm"
                            name="action"
                            value="up"
                            title="Move up"
                            <?= $n === 0
                                ? ' disabled'
                                : '' ?>
                        >
                            ↑
                        </button>

                        <button
                            class="btn ghost sm"
                            name="action"
                            value="down"
                            title="Move down"
                            <?= $n === count($rooms) - 1
                                ? ' disabled'
                                : '' ?>
                        >
                            ↓
                        </button>

                    </form>


                    <form
                        method="post"
                        class="inline"
                        data-confirm="Delete room “<?= e($r['name']) ?>” and all of its photos?"
                    >

                        <?= csrf_field() ?>

                        <input
                            type="hidden"
                            name="id"
                            value="<?= $r['id'] ?>"
                        >

                        <button
                            class="btn danger sm"
                            name="action"
                            value="delete"
                        >
                            Delete
                        </button>

                    </form>

                </div>

            </td>

        </tr>

    <?php endforeach; ?>


    <?php if (!$rooms): ?>

        <tr>

            <td
                colspan="8"
                class="muted"
            >
                No rooms available.
            </td>

        </tr>

    <?php endif; ?>

    </tbody>

</table>

</div>

<?php layout_end(); ?>
<?php
}
