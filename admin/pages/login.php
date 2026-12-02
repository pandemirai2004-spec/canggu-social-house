<?php
defined('CSH_ADMIN') || exit('No direct access.');

/* ---------- halaman: login ---------- */
function page_login() {
if (current_admin()) {
    redirect('admin.php');
}

$error = '';

if (is_post()) {
    check_csrf();

    // Limit login attempts: maximum 5 failed attempts, then wait 5 minutes
    $_SESSION['fails'] = array_filter(
        $_SESSION['fails'] ?? [],
        fn($t) => $t > time() - 300
    );

    if (count($_SESSION['fails']) >= 5) {
        $error = 'Too many attempts. Please try again in 5 minutes.';
    } else {
        $st = db()->prepare("SELECT * FROM admins WHERE username = ?");
        $st->execute([post('username')]);
        $a = $st->fetch();

        if (
            $a &&
            password_verify(
                (string)($_POST['password'] ?? ''),
                $a['password_hash']
            )
        ) {
            session_regenerate_id(true);
            unset($_SESSION['fails']);

            $_SESSION['admin'] = [
                'id' => (int)$a['id'],
                'username' => $a['username'],
                'name' => $a['full_name']
            ];

            $_SESSION['last_seen'] = time();

            redirect('admin.php');
        }

        $_SESSION['fails'][] = time();
        $error = 'Invalid username or password.';
    }
}

try {
    $logo = settings_all()['logo'] ?? '';
} catch (Throwable $ex) {
    $logo = '';
    $error = 'Database is not connected. Check the database settings at the top of admin.php and make sure database.sql has been imported.';
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Admin Login · Canggu Social House</title>
<?php if ($icon = site_icon('admin')): ?>
<link rel="icon" href="<?= e($icon) ?>">
<?php endif; ?>

<link
    href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,300..800&display=swap"
    rel="stylesheet"
>

<link rel="stylesheet" href="assets/admin.css">
</head>

<body>

<div class="login">

    <form class="box" method="post">

        <?php if ($logo): ?>
            <img src="<?= e(img_url($logo)) ?>" alt="">
        <?php endif; ?>

        <h1>Admin Login</h1>

        <p class="hint">
            Manage the Canggu Social House website content and bookings.
        </p>

        <?php foreach (take_flash() as [$t, $m]): ?>
            <div class="flash <?= e($t) ?>">
                <?= e($m) ?>
            </div>
        <?php endforeach; ?>

        <?php if ($error): ?>
            <div class="flash err">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <?= csrf_field() ?>

        <label class="field">
            <span>Username</span>
            <input
                type="text"
                name="username"
                autocomplete="username"
                required
                autofocus
                value="<?= e(post('username')) ?>"
            >
        </label>

        <label class="field">
            <span>Password</span>
            <input
                type="password"
                name="password"
                autocomplete="current-password"
                required
            >
        </label>

        <button
            class="btn"
            type="submit"
            style="width:100%"
        >
            Log In
        </button>

    </form>

</div>

</body>
</html>
<?php
}
