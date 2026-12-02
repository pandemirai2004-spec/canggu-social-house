<?php
defined('CSH_ADMIN') || exit('No direct access.');

/* ---------- halaman: booking ---------- */
function page_booking() {
if (is_post()) {
    check_csrf();

    $id = (int)($_POST['id'] ?? 0);

    $back = 'admin.php?p=booking' .
        (isset($_POST['back'])
            ? '&' . preg_replace(
                '/[^a-z0-9=&\_%+.-]/i',
                '',
                $_POST['back']
            )
            : '');

    if (
        ($_POST['action'] ?? '') === 'update' &&
        isset(STATUSES[$_POST['status'] ?? ''])
    ) {

        $old = booking_row($id);

        db()->prepare(
            "UPDATE bookings
             SET status = ?, admin_note = ?
             WHERE id = ?"
        )->execute([
            $_POST['status'],
            post('admin_note'),
            $id
        ]);

        flash("Booking #$id updated.");

        // Status berubah → samakan juga di Beds24
        if ($old && $old['status'] !== $_POST['status']) {
            booking_sync_status($old, $_POST['status']);
        }

    } elseif (
        ($_POST['action'] ?? '') === 'push'
    ) {

        if (b24_push_booking($id)) {
            flash("Booking #$id sent to Beds24.");
        } else {
            flash("Booking #$id could not be sent to Beds24: " . (booking_row($id)['beds24_note'] ?? 'unknown error'), 'err');
        }

    } elseif (
        ($_POST['action'] ?? '') === 'delete'
    ) {

        // Booking yang dihapus di sini dibatalkan juga di Beds24 supaya kamarnya kembali tersedia
        if ($old = booking_row($id)) {
            booking_sync_status($old, 'dibatalkan');
        }

        db()->prepare(
            "DELETE FROM bookings WHERE id = ?"
        )->execute([$id]);

        flash("Booking #$id deleted.");

        $back = 'admin.php?p=booking';
    }

    redirect($back);
}


// Ambil status terbaru dari Beds24 (paling sering sekali per 30 detik)
try { b24_pull_statuses(); } catch (Throwable $e) {}

/* ---------- single booking detail ---------- */

if (isset($_GET['id'])) {

    $st = db()->prepare(
        "SELECT * FROM bookings WHERE id = ?"
    );

    $st->execute([(int)$_GET['id']]);

    $b = $st->fetch();

    if (!$b) {
        flash('Booking not found.', 'err');
        redirect('admin.php?p=booking');
    }

    $wa = preg_replace('/\D/', '', $b['contact']);

    $isEmail = filter_var(
        $b['contact'],
        FILTER_VALIDATE_EMAIL
    );

    layout_start(
        'Booking #' . $b['id'],
        'booking'
    );
?>

<p>
    <a href="admin.php?p=booking">
        ← Back to Bookings
    </a>
</p>

<div class="grid cols-2">

    <div class="card">

        <h2>
            <?= e($b['guest_name']) ?>
        </h2>

        <p class="hint">
            Submitted <?= tgl($b['created_at'], true) ?>
            via <?= $b['channel'] === 'email' ? 'email' : 'WhatsApp' ?>
        </p>

        <div class="table-wrap">

            <table>

                <tr>
                    <th>Contact</th>

                    <td>
                        <?= e($b['contact']) ?>

                        <?php if ($isEmail): ?>

                            ·
                            <a href="mailto:<?= e($b['contact']) ?>">
                                Send Email
                            </a>

                        <?php elseif (strlen($wa) >= 8): ?>

                            ·
                            <a
                                href="https://wa.me/<?= e($wa) ?>"
                                target="_blank"
                                rel="noopener"
                            >
                                Chat on WhatsApp
                            </a>

                        <?php endif; ?>

                    </td>
                </tr>

                <tr>
                    <th>Room</th>

                    <td>
                        <?= e($b['room_name']) ?>
                        ·
                        <?= $b['guests'] ?>
                        <?= $b['per_bed'] ? 'bed' : 'guests' ?>
                    </td>
                </tr>

                <tr>
                    <th>Package</th>

                    <td>
                        <?= e($b['plan_name']) ?>
                    </td>
                </tr>

                <tr>
                    <th>Stay Dates</th>

                    <td>
                        <?= tgl($b['checkin']) ?>
                        –
                        <?= tgl($b['checkout']) ?>
                        (<?= $b['nights'] ?> nights)
                    </td>
                </tr>

                <tr>
                    <th>Price / Night</th>

                    <td>
                        <?= rupiah($b['rate_per_night']) ?>
                    </td>
                </tr>

                <tr>
                    <th>Total</th>

                    <td>
                        <b>
                            <?= rupiah($b['total']) ?>
                        </b>
                    </td>
                </tr>

                <tr>
                    <th>Guest Notes</th>

                    <td>
                        <?= nl2br(e($b['note'] ?: '-')) ?>
                    </td>
                </tr>

                <tr>
                    <th>Beds24</th>

                    <td>
                        <?php if (!empty($b['beds24_ids'])): ?>

                            Sent · Beds24 booking #<?= e(str_replace(',', ', #', $b['beds24_ids'])) ?>

                        <?php else: ?>

                            <span class="muted">Not in Beds24</span>

                            <?php if (b24_enabled()): ?>
                                <form method="post" class="inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= $b['id'] ?>">
                                    <input type="hidden" name="back" value="id=<?= $b['id'] ?>">
                                    <button class="btn ghost sm" name="action" value="push">
                                        Send to Beds24
                                    </button>
                                </form>
                            <?php endif; ?>

                        <?php endif; ?>

                        <?php if (!empty($b['beds24_note'])): ?>
                            <div class="muted"><?= e($b['beds24_note']) ?></div>
                        <?php endif; ?>
                    </td>
                </tr>

            </table>

        </div>

    </div>


    <div class="card">

        <h2>Status</h2>

        <p class="hint">
            Update the status after contacting the guest.
        </p>

        <form method="post">

            <?= csrf_field() ?>

            <input
                type="hidden"
                name="id"
                value="<?= $b['id'] ?>"
            >

            <input
                type="hidden"
                name="action"
                value="update"
            >

            <input
                type="hidden"
                name="back"
                value="id=<?= $b['id'] ?>"
            >

            <label class="field">

                <span>Status</span>

                <select name="status">

                    <?php foreach (STATUSES as $k => $v): ?>

                        <option
                            value="<?= $k ?>"
                            <?= $k === $b['status'] ? ' selected' : '' ?>
                        >
                            <?= $v ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </label>

            <label class="field">

                <span>Internal Note</span>

                <textarea
                    name="admin_note"
                    placeholder="e.g. Deposit paid, requested an upper-floor room"
                ><?= e($b['admin_note']) ?></textarea>

                <small>
                    Only visible to admins.
                </small>

            </label>

            <button
                class="btn"
                type="submit"
            >
                Save
            </button>

        </form>


        <form
            method="post"
            data-confirm="Delete booking #<?= $b['id'] ?>? This action cannot be undone."
            style="margin-top:22px"
        >

            <?= csrf_field() ?>

            <input
                type="hidden"
                name="id"
                value="<?= $b['id'] ?>"
            >

            <input
                type="hidden"
                name="action"
                value="delete"
            >

            <button
                class="btn danger sm"
                type="submit"
            >
                Delete Booking
            </button>

        </form>

    </div>

</div>

<?php

    layout_end();
    exit;
}


/* ---------- booking list ---------- */

$status = $_GET['status'] ?? '';

$q = trim(
    (string)($_GET['q'] ?? '')
);

$where = [];
$args = [];

if (isset(STATUSES[$status])) {

    $where[] = 'status = ?';
    $args[] = $status;
}

if ($q !== '') {

    $where[] =
        '(guest_name LIKE ? OR contact LIKE ? OR id = ?)';

    array_push(
        $args,
        "%$q%",
        "%$q%",
        (int)ltrim($q, '#')
    );
}

$st = db()->prepare(
    "SELECT * FROM bookings" .
    ($where
        ? ' WHERE ' . implode(' AND ', $where)
        : '') .
    " ORDER BY created_at DESC LIMIT 300"
);

$st->execute($args);

$rows = $st->fetchAll();

$counts = array_column(
    db()->query(
        "SELECT status, COUNT(*) n
         FROM bookings
         GROUP BY status"
    )->fetchAll(),
    'n',
    'status'
);

layout_start('Bookings', 'booking');

?>

<p
    class="hint"
    style="margin-top:-6px"
>
    Every guest who clicks “Send Request” on the customer website
    is automatically recorded here.
</p>

<div class="tabs">

    <a
        href="admin.php?p=booking"
        <?= $status === '' ? ' class="on"' : '' ?>
    >
        All
        <span class="n">
            <?= array_sum($counts) ?>
        </span>
    </a>

    <?php foreach (STATUSES as $k => $v): ?>

        <a
            href="admin.php?p=booking&status=<?= $k ?>"
            <?= $status === $k ? ' class="on"' : '' ?>
        >
            <?= $v ?>

            <span class="n">
                <?= (int)($counts[$k] ?? 0) ?>
            </span>
        </a>

    <?php endforeach; ?>

</div>


<form
    method="get"
    class="actions"
    style="margin-bottom:16px;max-width:520px"
>

    <input type="hidden" name="p" value="booking">

    <?php if ($status): ?>

        <input
            type="hidden"
            name="status"
            value="<?= e($status) ?>"
        >

    <?php endif; ?>

    <input
        type="text"
        name="q"
        value="<?= e($q) ?>"
        placeholder="Search by name, contact, or booking number"
        style="flex:1"
    >

    <button
        class="btn ghost"
        type="submit"
    >
        Search
    </button>

</form>


<?php if (!$rows): ?>

    <div class="card">

        <p
            class="muted"
            style="margin:0"
        >
            No bookings found.
        </p>

    </div>

<?php else: ?>

<div class="table-wrap">

    <table>

        <thead>

            <tr>
                <th>#</th>
                <th>Submitted</th>
                <th>Guest</th>
                <th>Room & Package</th>
                <th>Stay Dates</th>
                <th class="num">Total</th>
                <th>Status</th>
            </tr>

        </thead>

        <tbody>

        <?php foreach ($rows as $b): ?>

            <tr>

                <td>
                    <a href="admin.php?p=booking&id=<?= $b['id'] ?>">
                        #<?= $b['id'] ?>
                    </a>
                </td>

                <td class="muted">
                    <?= tgl($b['created_at'], true) ?>
                </td>

                <td>

                    <a href="admin.php?p=booking&id=<?= $b['id'] ?>">
                        <?= e($b['guest_name']) ?>
                    </a>

                    <div class="muted">
                        <?= e($b['contact']) ?>
                    </div>

                </td>

                <td>

                    <?= e($b['room_name']) ?>

                    <div class="muted">
                        <?= e($b['plan_name']) ?>
                        ·
                        <?= $b['guests'] ?>
                        <?= $b['per_bed'] ? 'bed' : 'guests' ?>
                    </div>

                </td>

                <td>

                    <?= tgl($b['checkin']) ?>
                    –
                    <?= tgl($b['checkout']) ?>

                    <div class="muted">
                        <?= $b['nights'] ?> nights
                    </div>

                </td>

                <td class="num">
                    <?= rupiah($b['total']) ?>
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
                            value="<?= $b['id'] ?>"
                        >

                        <input
                            type="hidden"
                            name="action"
                            value="update"
                        >

                        <input
                            type="hidden"
                            name="admin_note"
                            value="<?= e($b['admin_note']) ?>"
                        >

                        <input
                            type="hidden"
                            name="back"
                            value="<?= e(
                                http_build_query(
                                    array_filter([
                                        'status' => $status,
                                        'q' => $q
                                    ])
                                )
                            ) ?>"
                        >

                        <select
                            name="status"
                            onchange="this.form.submit()"
                            aria-label="Booking status #<?= $b['id'] ?>"
                            style="padding:5px 8px;font-size:13.5px"
                        >

                            <?php foreach (STATUSES as $k => $v): ?>

                                <option
                                    value="<?= $k ?>"
                                    <?= $k === $b['status']
                                        ? ' selected'
                                        : '' ?>
                                >
                                    <?= $v ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </form>

                </td>

            </tr>

        <?php endforeach; ?>

        </tbody>

    </table>

</div>

<?php endif; ?>

<?php layout_end(); ?>
<?php
}
