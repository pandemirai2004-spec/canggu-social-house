<?php
defined('CSH_ADMIN') || exit('No direct access.');

/* ---------- halaman: aktivitas ---------- */
function page_aktivitas() {
$dayLabels = [
    0 => 'Every day',
    1 => 'Monday',
    2 => 'Tuesday',
    3 => 'Wednesday',
    4 => 'Thursday',
    5 => 'Friday',
    6 => 'Saturday',
    7 => 'Sunday'
];

$s = settings_all();

$tags = [
    'free' => $s['tag_free'] ?? 'Free for all',
    'week' => $s['tag_week'] ?? 'Free on Weekly & Monthly',
    'month' => $s['tag_month'] ?? 'Free on Monthly'
];

$day = isset($_GET['day'])
    ? max(0, min(7, (int)$_GET['day']))
    : 0;

if (is_post()) {
    check_csrf();

    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'delete') {

        db()->prepare(
            "DELETE FROM activities WHERE id = ?"
        )->execute([$id]);

        flash('Activity deleted.');

    } else {

        $d = max(
            0,
            min(7, (int)($_POST['day'] ?? 0))
        );

        $time = preg_match(
            '/^\d{2}:\d{2}$/',
            post('time_label')
        )
            ? post('time_label')
            : '09:00';

        $tag = isset($tags[$_POST['tag'] ?? ''])
            ? $_POST['tag']
            : 'free';

        $vals = [
            $d,
            $time,
            post('name'),
            post('description'),
            $tag,
            post('price')
        ];

        if (post('name') === '') {
            flash('Activity name is required.', 'err');
            redirect("admin.php?p=aktivitas&day=$day");
        }

        if ($id) {

            db()->prepare(
                "UPDATE activities
                 SET day = ?,
                     time_label = ?,
                     name = ?,
                     description = ?,
                     tag = ?,
                     price = ?
                 WHERE id = ?"
            )->execute([...$vals, $id]);

            flash('Activity updated.');

        } else {

            db()->prepare(
                "INSERT INTO activities
                (day, time_label, name, description, tag, price)
                VALUES (?, ?, ?, ?, ?, ?)"
            )->execute($vals);

            flash('Activity added.');
        }

        // Bahasa Indonesia
        tr_save('name', post('name'));
        tr_save('description', post('description'));
        tr_save('price', post('price'));

        $day = $d;
    }

    redirect("admin.php?p=aktivitas&day=$day");
}

$counts = array_column(
    db()->query(
        "SELECT day, COUNT(*) n
         FROM activities
         GROUP BY day"
    )->fetchAll(),
    'n',
    'day'
);

$st = db()->prepare(
    "SELECT *
     FROM activities
     WHERE day = ?
     ORDER BY time_label, id"
);

$st->execute([$day]);
$items = $st->fetchAll();

$edit = null;

if (isset($_GET['edit'])) {

    $e = db()->prepare(
        "SELECT *
         FROM activities
         WHERE id = ?"
    );

    $e->execute([(int)$_GET['edit']]);
    $edit = $e->fetch() ?: null;
}

$f = $edit ?? [
    'id' => 0,
    'day' => $day,
    'time_label' => '09:00',
    'name' => '',
    'description' => '',
    'tag' => 'free',
    'price' => ''
];

layout_start('Activity Schedule', 'aktivitas');
?>

<p class="hint" style="margin-top:-6px">
    “Every day” activities appear on all days.
    Specific activities only appear on the selected day.
    Activities are automatically sorted by time.
</p>

<div class="tabs">

  <?php foreach ($dayLabels as $n => $label): ?>

    <a
      href="admin.php?p=aktivitas&day=<?= $n ?>"
      <?= $n === $day ? ' class="on"' : '' ?>
    >
      <?= $label ?>
      <span class="n"><?= (int)($counts[$n] ?? 0) ?></span>
    </a>

  <?php endforeach; ?>

</div>

<div class="grid cols-2" style="align-items:start">

  <div>

    <div class="table-wrap">
      <table>

        <thead>
          <tr>
            <th>Time</th>
            <th>Activity</th>
            <th>Available For</th>
            <th>Actions</th>
          </tr>
        </thead>

        <tbody>

        <?php foreach ($items as $a): ?>

          <tr>

            <td>
              <b><?= e($a['time_label']) ?></b>
            </td>

            <td>

              <?= e($a['name']) ?>

              <div class="muted">
                <?= e($a['description']) ?>
              </div>

              <?php if ($a['price'] && $a['tag'] !== 'free'): ?>

                <div class="muted">
                  <?= e($a['price']) ?>
                </div>

              <?php endif; ?>

            </td>

            <td>

              <span class="badge <?= e($a['tag']) ?>">
                <?= e($tags[$a['tag']]) ?>
              </span>

            </td>

            <td>

              <div
                class="actions"
                style="gap:6px;flex-wrap:nowrap"
              >

                <a
                  class="btn ghost sm"
                  href="admin.php?p=aktivitas&day=<?= $day ?>&edit=<?= $a['id'] ?>"
                >
                  Edit
                </a>

                <form
                  method="post"
                  class="inline"
                  data-confirm="Delete activity “<?= e($a['name']) ?>”?"
                >

                  <?= csrf_field() ?>

                  <input
                    type="hidden"
                    name="id"
                    value="<?= $a['id'] ?>"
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

        <?php if (!$items): ?>

          <tr>

            <td colspan="4" class="muted">
              No activities scheduled for
              <?= strtolower($dayLabels[$day]) ?>.
            </td>

          </tr>

        <?php endif; ?>

        </tbody>

      </table>
    </div>

  </div>

  <form method="post" class="card" id="form">

    <h2>
      <?= $edit ? 'Edit Activity' : 'Add Activity' ?>
    </h2>

    <p class="hint">
      Fill in English (EN) and Bahasa Indonesia (ID). An empty ID field shows the English text.
    </p>

    <?= csrf_field() ?>

    <input
      type="hidden"
      name="id"
      value="<?= (int)$f['id'] ?>"
    >

    <input
      type="hidden"
      name="action"
      value="save"
    >

    <div class="grid cols-2">

      <label class="field">

        <span>Day</span>

        <select name="day">

          <?php foreach ($dayLabels as $n => $label): ?>

            <option
              value="<?= $n ?>"
              <?= (int)$f['day'] === $n ? ' selected' : '' ?>
            >
              <?= $label ?>
            </option>

          <?php endforeach; ?>

        </select>

      </label>

      <label class="field">

        <span>Time</span>

        <input
          type="time"
          name="time_label"
          required
          value="<?= e($f['time_label']) ?>"
        >

      </label>

    </div>

    <?= bi_field('Activity Name', 'name', $f['name'], ['required' => true, 'placeholder' => 'e.g. Surf lesson']) ?>
    <?= bi_field('Description', 'description', $f['description']) ?>

    <div class="grid cols-2">

      <label class="field">

        <span>Free For</span>

        <select name="tag">

          <?php foreach ($tags as $k => $label): ?>

            <option
              value="<?= $k ?>"
              <?= $f['tag'] === $k ? ' selected' : '' ?>
            >
              <?= e($label) ?>
            </option>

          <?php endforeach; ?>

        </select>

      </label>

    </div>

    <?= bi_field('Daily Guest Price', 'price', $f['price'], ['placeholder' => 'e.g. IDR 100k', 'hint' => 'Not displayed when the activity is free for everyone.']) ?>

    <div class="actions">

      <button class="btn" type="submit">
        <?= $edit ? 'Save Changes' : 'Add Activity' ?>
      </button>

      <?php if ($edit): ?>

        <a
          class="btn ghost"
          href="admin.php?p=aktivitas&day=<?= $day ?>"
        >
          Cancel
        </a>

      <?php endif; ?>

    </div>

  </form>

</div>

<?php layout_end(); ?>
<?php
}
