<?php
defined('CSH_ADMIN') || exit('No direct access.');

/* ---------- halaman: Beds24 (koneksi API, pemetaan kamar, daftar booking Beds24) ---------- */
function page_beds24() {
    $mask = fn(string $t) => $t === '' ? '' : '••••••' . substr($t, -6);

    if (is_post()) {
        check_csrf();
        $action = $_POST['action'] ?? '';
        try {
            if ($action === 'connect') {
                $pairs = [
                    'beds24_property_id' => preg_replace('/\D/', '', post('property_id')),
                    'beds24_enabled' => isset($_POST['enabled']) ? '1' : '0',
                    'beds24_prices' => isset($_POST['prices']) ? '1' : '0',
                    'beds24_new_status' => in_array(post('new_status'), B24_NEW_STATUSES, true) ? post('new_status') : 'request',
                ];
                save_settings($pairs);
                if (post('long_token') !== '') {
                    save_settings(['beds24_long_token' => post('long_token'), 'beds24_refresh_token' => '', 'beds24_token' => '', 'beds24_token_exp' => 0]);
                }
                if (post('invite_code') !== '') {
                    b24_setup_from_invite(post('invite_code'));
                    flash('Invite code accepted. Beds24 is now connected.');
                } else {
                    flash('Beds24 settings saved.');
                }
            } elseif ($action === 'disconnect') {
                save_settings(['beds24_long_token' => '', 'beds24_refresh_token' => '', 'beds24_token' => '', 'beds24_token_exp' => 0, 'beds24_enabled' => '0']);
                flash('Beds24 disconnected. Saved tokens were removed from this website.', 'warn');
            } elseif ($action === 'test') {
                $dbg = [];
                $rooms = b24_rooms($dbg);
                flash('Connection OK. Beds24 returned ' . count($rooms) . ' room type(s) for this property.');
                if (!$rooms) flash('Room list details (send this to your developer): ' . implode(' | ', $dbg), 'warn');
                // Coba juga membaca harga besok (1 malam) untuk tiap kamar yang sudah dipetakan.
                $in = date('Y-m-d', strtotime('+1 day')); $out = date('Y-m-d', strtotime('+2 day'));
                $parts = [];
                foreach (db()->query("SELECT * FROM rooms WHERE beds24_room_id IS NOT NULL ORDER BY sort_order, id") as $r) {
                    try {
                        $t = b24_stay_total($r, $in, $out, 1);
                        $parts[] = $r['name'] . ': ' . ($t ? 'IDR ' . number_format($t, 0, ',', '.') : 'no price in Beds24');
                    } catch (Throwable $ex) {
                        $parts[] = $r['name'] . ': ' . $ex->getMessage();
                    }
                }
                if ($parts) flash('Beds24 price for tomorrow (1 night) — ' . implode(' · ', $parts), 'warn');
            } elseif ($action === 'map') {
                $st = db()->prepare("UPDATE rooms SET beds24_room_id = ? WHERE id = ?");
                foreach ((array)($_POST['map'] ?? []) as $rid => $bid) {
                    $bid = (int)preg_replace('/\D/', '', (string)$bid);
                    $st->execute([$bid ?: null, (int)$rid]);
                }
                flash('Room mapping saved.');
            }
        } catch (Throwable $ex) {
            flash($ex->getMessage(), 'err');
        }
        redirect('admin.php?p=beds24');
    }

    $connected = b24_has_credentials();
    $s = settings_all();
    $newStatus = in_array($s['beds24_new_status'] ?? '', B24_NEW_STATUSES, true) ? $s['beds24_new_status'] : 'request';
    $localRooms = db()->query("SELECT id, name, kind, beds24_room_id FROM rooms ORDER BY sort_order, id")->fetchAll();

    $b24Rooms = []; $b24Bookings = []; $apiError = '';
    if ($connected) {
        try {
            $b24Rooms = b24_rooms();
            $q = ['departureFrom' => date('Y-m-d')];
            if (($s['beds24_property_id'] ?? '') !== '') $q['propertyId'] = $s['beds24_property_id'];
            $b24Bookings = (array)(b24_api('GET', '/bookings', $q)['data'] ?? []);
            usort($b24Bookings, fn($a, $b) => strcmp((string)($a['arrival'] ?? ''), (string)($b['arrival'] ?? '')));
        } catch (Throwable $ex) {
            $apiError = $ex->getMessage();
        }
    }
    $roomNames = array_column($b24Rooms, 'name', 'id');

    layout_start('Beds24', 'beds24');
?>

<p class="hint" style="margin-top:-6px">
    Beds24 is the channel manager that holds the real room calendar (Booking.com, Airbnb, walk-ins).
    When connected, the customer website checks live availability there, and every website booking is sent to the Beds24 calendar.
</p>

<?php if ($apiError): ?>
    <div class="flash err"><?= e($apiError) ?></div>
<?php endif; ?>

<div class="card">
    <h2>
        Connection
        <span class="badge <?= $connected ? (($s['beds24_enabled'] ?? '') === '1' ? 'dikonfirmasi' : 'baru') : 'off' ?>">
            <?= $connected ? (($s['beds24_enabled'] ?? '') === '1' ? 'Connected & active' : 'Connected, switched off') : 'Not connected' ?>
        </span>
    </h2>

    <p class="hint">
        In Beds24 open <b>Marketplace → API</b>, click <b>Generate invite code</b>, tick the scopes
        <b>bookings</b> (read + write), <b>inventory</b> (read) and <b>properties</b> (read), then paste the code below.
        An invite code only works once and expires after 24 hours; this website then keeps its own token and renews it automatically.
    </p>

    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="connect">

        <div class="grid cols-2">
            <label class="field">
                <span>Invite Code</span>
                <input type="text" name="invite_code" autocomplete="off" placeholder="<?= $connected ? 'Leave empty to keep the current connection' : 'Paste the invite code from Beds24' ?>">
                <?php if (($s['beds24_refresh_token'] ?? '') !== ''): ?>
                    <small>Refresh token saved: <?= e($mask($s['beds24_refresh_token'])) ?></small>
                <?php endif; ?>
            </label>

            <label class="field">
                <span>Property ID</span>
                <input type="text" name="property_id" inputmode="numeric" value="<?= e($s['beds24_property_id'] ?? '') ?>" placeholder="e.g. 358046">
                <small>Shown in Beds24 → Properties, column “Property Id”.</small>
            </label>

            <label class="field">
                <span>Or: Long Life Token (optional)</span>
                <input type="text" name="long_token" autocomplete="off" placeholder="Only if you prefer a long life token instead of an invite code">
                <?php if (($s['beds24_long_token'] ?? '') !== ''): ?>
                    <small>Long life token saved: <?= e($mask($s['beds24_long_token'])) ?></small>
                <?php endif; ?>
            </label>

            <label class="field">
                <span>Status of New Website Bookings in Beds24</span>
                <select name="new_status">
                    <option value="request"<?= $newStatus === 'request' ? ' selected' : '' ?>>Request (waiting for your confirmation)</option>
                    <option value="new"<?= $newStatus === 'new' ? ' selected' : '' ?>>New</option>
                    <option value="confirmed"<?= $newStatus === 'confirmed' ? ' selected' : '' ?>>Confirmed (blocks the room immediately)</option>
                </select>
                <small>When you set a booking to Confirmed or Cancelled here, Beds24 is updated to match.</small>
            </label>
        </div>

        <label class="check">
            <input type="checkbox" name="enabled" <?= ($s['beds24_enabled'] ?? '') === '1' ? 'checked' : '' ?>>
            Use Beds24 on the customer website (live availability + send bookings to Beds24)
        </label>

        <label class="check">
            <input type="checkbox" name="prices" <?= ($s['beds24_prices'] ?? '1') !== '0' ? 'checked' : '' ?>>
            Take prices from Beds24 (rates and length-of-stay discounts set in Beds24 → Prices replace the rates in Rooms and the discounts in Packages)
        </label>

        <div class="actions" style="margin-top:14px">
            <button class="btn" type="submit">Save Connection</button>
        </div>
    </form>

    <?php if ($connected): ?>
    <div class="actions" style="margin-top:14px">
        <form method="post" class="inline">
            <?= csrf_field() ?>
            <button class="btn ghost sm" name="action" value="test">Test Connection</button>
        </form>
        <form method="post" class="inline" data-confirm="Remove the saved Beds24 token from this website?">
            <?= csrf_field() ?>
            <button class="btn danger sm" name="action" value="disconnect">Disconnect</button>
        </form>
    </div>
    <?php endif; ?>
</div>

<?php if ($connected):
    $hookUrl = (!empty($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST']
        . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\') . '/beds24-webhook.php?key=' . b24_webhook_key();
    $lastPull = (int)(settings_all()['beds24_last_pull'] ?? 0);
?>
<div class="card">
    <h2>Status Sync from Beds24</h2>
    <p class="hint">
        Status changes made in Beds24 (or from Radha Dashboard) are copied here automatically when Dashboard or Bookings is opened.
        For instant updates, paste this URL into Beds24 as the Booking Webhook.
    </p>
    <input type="text" readonly value="<?= e($hookUrl) ?>" onclick="this.select()" style="width:100%">
    <small class="muted">Last sync: <?= $lastPull ? e(date('j M Y, H:i', $lastPull)) : 'never' ?></small>
</div>
<?php endif; ?>

<div class="card">
    <h2>Room Mapping</h2>
    <p class="hint">
        Link each room on this website to its room in Beds24. Rooms that are not linked are never checked against or sent to Beds24.
    </p>

    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="map">

        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Room on This Website</th><th>Room in Beds24</th></tr>
                </thead>
                <tbody>
                <?php foreach ($localRooms as $r): $cur = (int)$r['beds24_room_id']; ?>
                    <tr>
                        <td>
                            <b><?= e($r['name']) ?></b>
                            <div class="muted"><?= e($r['kind']) ?></div>
                        </td>
                        <td>
                            <?php if ($b24Rooms): ?>
                                <select name="map[<?= (int)$r['id'] ?>]" aria-label="Beds24 room for <?= e($r['name']) ?>">
                                    <option value="">— Not linked —</option>
                                    <?php foreach ($b24Rooms as $br): ?>
                                        <option value="<?= $br['id'] ?>"<?= $br['id'] === $cur ? ' selected' : '' ?>>
                                            <?= $br['id'] ?> · <?= e($br['name']) ?><?= $br['qty'] !== null ? ' (' . (int)$br['qty'] . ' unit)' : '' ?>
                                        </option>
                                    <?php endforeach; ?>
                                    <?php if ($cur && !isset($roomNames[$cur])): ?>
                                        <option value="<?= $cur ?>" selected><?= $cur ?> · (not found in this property)</option>
                                    <?php endif; ?>
                                </select>
                            <?php else: ?>
                                <input type="text" name="map[<?= (int)$r['id'] ?>]" inputmode="numeric" value="<?= $cur ?: '' ?>" placeholder="Beds24 room ID, e.g. 738133" aria-label="Beds24 room ID for <?= e($r['name']) ?>">
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="actions" style="margin-top:14px">
            <button class="btn" type="submit">Save Mapping</button>
        </div>
    </form>
</div>

<div class="card">
    <h2>Current & Upcoming Bookings in Beds24</h2>
    <p class="hint">
        Read live from Beds24, including bookings from Booking.com, Airbnb and other channels. Manage them in Beds24.
    </p>

    <?php if (!$connected): ?>
        <p class="muted" style="margin:0">Connect Beds24 first to see its bookings here.</p>
    <?php elseif (!$b24Bookings): ?>
        <p class="muted" style="margin:0">No current or upcoming bookings were returned.</p>
    <?php else: ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>Beds24 #</th><th>Guest</th><th>Room</th><th>Stay Dates</th><th>Source</th><th class="num">Price</th><th>Status</th></tr>
            </thead>
            <tbody>
            <?php foreach (array_slice($b24Bookings, 0, 100) as $b):
                $st = (string)($b['status'] ?? '');
                $cls = ['confirmed' => 'dikonfirmasi', 'new' => 'baru', 'request' => 'baru', 'cancelled' => 'dibatalkan'][$st] ?? 'off';
                $src = $b['channel'] ?? $b['referer'] ?? $b['apiSource'] ?? '';
            ?>
                <tr>
                    <td><?= (int)($b['id'] ?? 0) ?></td>
                    <td>
                        <?= e(trim(($b['firstName'] ?? '') . ' ' . ($b['lastName'] ?? '')) ?: '-') ?>
                        <div class="muted"><?= (int)($b['numAdult'] ?? 0) + (int)($b['numChild'] ?? 0) ?> guests</div>
                    </td>
                    <td><?= e($roomNames[(int)($b['roomId'] ?? 0)] ?? ('Room ' . (int)($b['roomId'] ?? 0))) ?></td>
                    <td><?= tgl($b['arrival'] ?? null) ?> – <?= tgl($b['departure'] ?? null) ?></td>
                    <td class="muted"><?= e(is_scalar($src) ? $src : '') ?></td>
                    <td class="num"><?= isset($b['price']) && is_numeric($b['price']) ? rupiah($b['price']) : '-' ?></td>
                    <td><span class="badge <?= $cls ?>"><?= e(ucfirst($st ?: '-')) ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php layout_end();
}
