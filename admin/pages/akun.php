<?php
defined('CSH_ADMIN') || exit('No direct access.');

/* ---------- halaman: akun ---------- */
function page_akun() {
$me = current_admin();

if (is_post()) {
    check_csrf();

    $action = $_POST['action'] ?? '';

    $st = db()->prepare("SELECT * FROM admins WHERE id = ?");
    $st->execute([$me['id']]);
    $a = $st->fetch();

    if ($action === 'profile') {

        $u = post('username');

        if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $u)) {

            flash(
                'Username must be 3–50 characters and may only contain letters, numbers, dots, hyphens, and underscores.',
                'err'
            );

        } else {

            $dup = db()->prepare(
                "SELECT COUNT(*) FROM admins WHERE username = ? AND id <> ?"
            );

            $dup->execute([$u, $me['id']]);

            if ($dup->fetchColumn()) {

                flash('Username is already in use.', 'err');

            } else {

                db()->prepare(
                    "UPDATE admins SET username = ?, full_name = ? WHERE id = ?"
                )->execute([
                    $u,
                    post('full_name'),
                    $me['id']
                ]);

                $_SESSION['admin']['username'] = $u;
                $_SESSION['admin']['name'] = post('full_name');

                flash('Profile saved.');
            }
        }

    } elseif ($action === 'password') {

        $new = (string)($_POST['new'] ?? '');

        if (
            !password_verify(
                (string)($_POST['current'] ?? ''),
                $a['password_hash']
            )
        ) {

            flash('Current password is incorrect.', 'err');

        } elseif (strlen($new) < 8) {

            flash('New password must be at least 8 characters.', 'err');

        } elseif ($new !== ($_POST['confirm'] ?? '')) {

            flash('New password confirmation does not match.', 'err');

        } else {

            db()->prepare(
                "UPDATE admins SET password_hash = ? WHERE id = ?"
            )->execute([
                password_hash($new, PASSWORD_DEFAULT),
                $me['id']
            ]);

            flash('Password changed successfully.');
        }

    } elseif ($action === 'add') {

        $u = post('new_username');
        $pw = (string)($_POST['new_password'] ?? '');

        if (
            !preg_match('/^[A-Za-z0-9._-]{3,50}$/', $u) ||
            strlen($pw) < 8
        ) {

            flash(
                'Username must be at least 3 characters and password must be at least 8 characters.',
                'err'
            );

        } else {

            try {

                db()->prepare(
                    "INSERT INTO admins (username, full_name, password_hash)
                     VALUES (?, ?, ?)"
                )->execute([
                    $u,
                    post('new_full_name'),
                    password_hash($pw, PASSWORD_DEFAULT)
                ]);

                flash("Admin “{$u}” has been added.");

            } catch (PDOException $ex) {

                flash('Username is already in use.', 'err');
            }
        }

    } elseif ($action === 'delete') {

        $id = (int)($_POST['id'] ?? 0);

        if ($id === $me['id']) {

            flash('You cannot delete your own account.', 'err');

        } else {

            db()->prepare(
                "DELETE FROM admins WHERE id = ?"
            )->execute([$id]);

            flash('Admin account deleted.');
        }
    }

    redirect('admin.php?p=akun');
}

$st = db()->prepare(
    "SELECT * FROM admins WHERE id = ?"
);

$st->execute([$me['id']]);
$a = $st->fetch();

$all = db()->query(
    "SELECT id, username, full_name, created_at
     FROM admins
     ORDER BY id"
)->fetchAll();

$defaultPw = password_verify(
    'admin123',
    $a['password_hash']
);

layout_start('My Account', 'akun');
?>

<?php if ($defaultPw): ?>

  <div class="flash warn">
    You are still using the default password
    <b>admin123</b>.
    Please change it immediately below.
  </div>

<?php endif; ?>

<div class="grid cols-2" style="align-items:start">

  <form method="post" class="card">

    <h2>Profile</h2>

    <p class="hint">
      Your name and username used to log in.
    </p>

    <?= csrf_field() ?>

    <input
      type="hidden"
      name="action"
      value="profile"
    >

    <label class="field">
      <span>Full Name</span>

      <input
        type="text"
        name="full_name"
        value="<?= e($a['full_name']) ?>"
      >
    </label>

    <label class="field">
      <span>Username</span>

      <input
        type="text"
        name="username"
        required
        value="<?= e($a['username']) ?>"
      >
    </label>

    <button class="btn" type="submit">
      Save Profile
    </button>

  </form>


  <form method="post" class="card">

    <h2>Change Password</h2>

    <p class="hint">
      Minimum 8 characters.
    </p>

    <?= csrf_field() ?>

    <input
      type="hidden"
      name="action"
      value="password"
    >

    <label class="field">
      <span>Current Password</span>

      <input
        type="password"
        name="current"
        required
        autocomplete="current-password"
      >
    </label>

    <label class="field">
      <span>New Password</span>

      <input
        type="password"
        name="new"
        required
        minlength="8"
        autocomplete="new-password"
      >
    </label>

    <label class="field">
      <span>Confirm New Password</span>

      <input
        type="password"
        name="confirm"
        required
        minlength="8"
        autocomplete="new-password"
      >
    </label>

    <button class="btn" type="submit">
      Change Password
    </button>

  </form>

</div>


<div class="card">

  <h2>Admin Accounts</h2>

  <p class="hint">
    Everyone listed here can log in to the admin website.
  </p>

  <div
    class="table-wrap"
    style="margin-bottom:18px"
  >

    <table>

      <thead>
        <tr>
          <th>Username</th>
          <th>Name</th>
          <th>Created</th>
          <th></th>
        </tr>
      </thead>

      <tbody>

      <?php foreach ($all as $x): ?>

        <tr>

          <td>
            <b><?= e($x['username']) ?></b>

            <?= $x['id'] === $me['id']
                ? ' <span class="muted">(you)</span>'
                : '' ?>
          </td>

          <td>
            <?= e($x['full_name']) ?>
          </td>

          <td class="muted">
            <?= tgl($x['created_at']) ?>
          </td>

          <td>

            <?php if ($x['id'] !== $me['id']): ?>

              <form
                method="post"
                class="inline"
                data-confirm="Delete admin <?= e($x['username']) ?>?"
              >

                <?= csrf_field() ?>

                <input
                  type="hidden"
                  name="action"
                  value="delete"
                >

                <input
                  type="hidden"
                  name="id"
                  value="<?= $x['id'] ?>"
                >

                <button class="btn danger sm">
                  Delete
                </button>

              </form>

            <?php endif; ?>

          </td>

        </tr>

      <?php endforeach; ?>

      </tbody>

    </table>

  </div>


  <form
    method="post"
    class="grid cols-4"
    style="align-items:end"
  >

    <?= csrf_field() ?>

    <input
      type="hidden"
      name="action"
      value="add"
    >

    <label class="field">

      <span>New Username</span>

      <input
        type="text"
        name="new_username"
        required
      >

    </label>

    <label class="field">

      <span>Full Name</span>

      <input
        type="text"
        name="new_full_name"
      >

    </label>

    <label class="field">

      <span>Password</span>

      <input
        type="password"
        name="new_password"
        required
        minlength="8"
        autocomplete="new-password"
      >

    </label>

    <div class="field">

      <button class="btn" type="submit">
        + Add Admin
      </button>

    </div>

  </form>

</div>

<?php layout_end(); ?>
<?php
}
