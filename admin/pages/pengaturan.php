<?php
defined('CSH_ADMIN') || exit('No direct access.');

/* ---------- halaman: pengaturan ---------- */
function page_pengaturan() {
$textKeys = [
    'title',
    'brand_name',
    'brand_tag',
    'hero_title',
    'hero_text',
    'hero_alt',
    'footer_text',
    'whatsapp',
    'email',
    'instagram',
    'stay_title',
    'stay_lede',
    'rooms_title',
    'rooms_lede',
    'house_title',
    'house_lede',
    'life_title',
    'life_lede',
    'book_title',
    'book_lede'
];

$imageKeys = [
    'logo' => 'logo',
    'logo_footer' => 'logo',
    'favicon' => 'icon',
    'favicon_admin' => 'icon',
    'hero_img' => 'hero'
];

if (is_post()) {
    check_csrf();

    try {
        $s = settings_all();
        $pairs = [];

        foreach ($textKeys as $k) {
            $pairs[$k] = post($k);
        }

        $pairs['whatsapp'] = preg_replace('/\D/', '', $pairs['whatsapp']);

        if (str_starts_with($pairs['whatsapp'], '0')) {
            $pairs['whatsapp'] = '62' . substr($pairs['whatsapp'], 1);
        }

        if (
            $pairs['email'] !== '' &&
            !filter_var($pairs['email'], FILTER_VALIDATE_EMAIL)
        ) {
            throw new Exception('Invalid email format.');
        }

        $old = [];

        foreach ($imageKeys as $k => $prefix) {
            if ($path = save_upload(file_at($k), $prefix)) {
                $pairs[$k] = $path;
                $old[] = $s[$k] ?? null;
            } elseif (isset($_POST['remove_' . $k]) && in_array($k, ['favicon', 'favicon_admin'], true)) {
                // Ikon dihapus: kosongkan supaya kembali memakai cadangannya
                $pairs[$k] = '';
                $old[] = $s[$k] ?? null;
            }
        }

        save_settings($pairs);

        // Bahasa Indonesia
        foreach ($textKeys as $k) {
            if (!in_array($k, ['brand_name', 'whatsapp', 'email', 'instagram'], true)) {
                tr_save($k, $pairs[$k]);
            }
        }

        foreach ($old as $o) {
            delete_upload($o);
        }

        flash('Website settings saved.');

    } catch (Exception $ex) {
        flash($ex->getMessage(), 'err');
    }

    redirect('admin.php?p=pengaturan');
}

$s = settings_all();
$v = fn($k) => e($s[$k] ?? '');

function img_input(
    string $key,
    string $label,
    array $s,
    bool $logo = false,
    string $hint = ''
) {
?>
    <div class="img-field<?= $logo ? ' logo' : '' ?>">

        <img
            id="prev-<?= $key ?>"
            src="<?= e(img_url($s[$key] ?? '') ?: 'data:image/gif;base64,R0lGODlhAQABAAAAACH5BAEKAAEALAAAAAABAAEAAAICTAEAOw==') ?>"
            alt=""
        >

        <div class="col">
            <span><?= e($label) ?></span>

            <input
                type="file"
                name="<?= $key ?>"
                accept="image/*"
                data-preview="prev-<?= $key ?>"
            >

            <small class="muted">
                <?= e($hint ?: 'Leave empty if you do not want to replace the image.') ?>
            </small>
        </div>

    </div>
<?php
}

layout_start('Website Settings', 'pengaturan');
?>

<p class="hint" style="margin-top:-6px">
    Website texts have two fields: English (EN) and Bahasa Indonesia (ID).
    Guests who switch the website to ID see the ID text; an empty ID field shows the English text.
</p>

<form method="post" enctype="multipart/form-data">

    <?= csrf_field() ?>

    <div class="card">

        <h2>Branding & Logo</h2>

        <label class="field" style="margin-top:14px;max-width:420px">
            <span>Property Name</span>
            <input
                type="text"
                name="brand_name"
                value="<?= $v('brand_name') ?>"
            >
            <small>Same in both languages.</small>
        </label>

        <?= bi_field('Small Tagline', 'brand_tag', $s['brand_tag'] ?? '') ?>
        <?= bi_field('Browser Tab Title', 'title', $s['title'] ?? '') ?>

        <div class="grid cols-2">

            <?php
            img_input(
                'logo',
                'Header Logo',
                $s,
                true,
                'A transparent PNG works best.'
            );
            ?>

            <?php
            img_input(
                'logo_footer',
                'Footer Logo',
                $s,
                true
            );
            ?>

        </div>

    </div>


    <div class="card">

        <h2>Browser Tab Icons</h2>

        <p class="hint">
            The small icon shown in the browser tab. Use a square PNG, e.g. 512×512 px.
            The customer website and the admin pages each have their own icon.
        </p>

        <div class="grid cols-2">

            <div>
                <?php
                img_input(
                    'favicon',
                    'Customer Website Icon',
                    $s,
                    true,
                    'If empty, the Header Logo is used.'
                );
                ?>

                <?php if (!empty($s['favicon'])): ?>
                    <label class="check">
                        <input type="checkbox" name="remove_favicon" value="1">
                        Remove this icon (use the Header Logo)
                    </label>
                <?php endif; ?>
            </div>

            <div>
                <?php
                img_input(
                    'favicon_admin',
                    'Admin Icon',
                    $s,
                    true,
                    'If empty, the Customer Website Icon is used.'
                );
                ?>

                <?php if (!empty($s['favicon_admin'])): ?>
                    <label class="check">
                        <input type="checkbox" name="remove_favicon_admin" value="1">
                        Remove this icon (use the Customer Website Icon)
                    </label>
                <?php endif; ?>
            </div>

        </div>

    </div>


    <div class="card">

        <h2>Contact</h2>

        <p class="hint">
            This WhatsApp number and email address receive booking requests from guests.
        </p>

        <div class="grid cols-3">

            <label class="field">
                <span>WhatsApp Number</span>

                <input
                    type="text"
                    name="whatsapp"
                    value="<?= $v('whatsapp') ?>"
                    inputmode="numeric"
                >

                <small>
                    Example: 6281234567890.
                    A leading 0 will automatically be converted to 62.
                </small>
            </label>

            <label class="field">
                <span>Email</span>

                <input
                    type="email"
                    name="email"
                    value="<?= $v('email') ?>"
                >
            </label>

            <label class="field">
                <span>Instagram Link</span>

                <input
                    type="url"
                    name="instagram"
                    value="<?= $v('instagram') ?>"
                    placeholder="https://instagram.com/..."
                >
            </label>

        </div>

        <?= bi_field('Address / Footer Text', 'footer_text', $s['footer_text'] ?? '', ['rows' => 2]) ?>

    </div>


    <div class="card">

        <h2>Hero Section</h2>

        <?php
        img_input(
            'hero_img',
            'Main Photo',
            $s,
            false,
            'A wide landscape photo works best.'
        );
        ?>

        <?= bi_field('Main Heading', 'hero_title', $s['hero_title'] ?? '') ?>
        <?= bi_field('Text Below Heading', 'hero_text', $s['hero_text'] ?? '', ['rows' => 2]) ?>
        <?= bi_field('Photo Description (Accessibility)', 'hero_alt', $s['hero_alt'] ?? '') ?>

    </div>


    <div class="card">

        <h2>Section Titles & Text</h2>

        <p class="hint">
            Press Enter in a title to create a new line.
        </p>

        <?php
        foreach (
            [
                'stay' => 'Stay Packages',
                'rooms' => 'Rooms',
                'house' => 'Facilities',
                'life' => 'Activities',
                'book' => 'Booking'
            ] as $k => $l
        ):
        ?>

            <h3 class="bi-head"><?= e($l) ?> Section</h3>
            <?= bi_field('Title', $k . '_title', $s[$k . '_title'] ?? '', ['rows' => 2]) ?>
            <?= bi_field('Text', $k . '_lede', $s[$k . '_lede'] ?? '', ['rows' => 2]) ?>

        <?php endforeach; ?>

    </div>


    <div class="savebar actions">

        <button class="btn" type="submit">
            Save Settings
        </button>

        <a
            class="btn ghost"
            href="index.php"
            target="_blank"
            rel="noopener"
        >
            View Website ↗
        </a>

    </div>

</form>

<?php layout_end(); ?>
<?php
}
