<?php
defined('CSH_ADMIN') || exit('No direct access.');

/* ---------- halaman: paket ---------- */
function page_paket() {
$labels = [
    'daily' => 'Daily Package',
    'weekly' => 'Weekly Package',
    'monthly' => 'Monthly Package'
];

if (is_post()) {
    check_csrf();

    $st = db()->prepare("
        UPDATE plans
        SET name=?, len_label=?, headline=?, sub=?, blurb=?, inherit_text=?,
            perks=?, discount=?, unit=?, unit_plural=?, nights_per=?, options=?
        WHERE code=?
    ");

    foreach (PLAN_CODES as $c) {
        $p = $_POST['plan'][$c] ?? [];

        $g = fn($k) => trim((string)($p[$k] ?? ''));

        $opts = implode(',', int_list($g('options')));

        $v = [
            'name' => $g('name') ?: ucfirst($c),
            'len_label' => $g('len_label'),
            'headline' => $g('headline'),
            'sub' => $g('sub'),
            'blurb' => $g('blurb'),
            'inherit_text' => $g('inherit_text'),
            'perks' => implode("\n", lines($g('perks'))),
            'unit' => $g('unit') ?: 'night',
            'unit_plural' => $g('unit_plural') ?: 'nights',
        ];

        $st->execute([
            $v['name'],
            $v['len_label'],
            $v['headline'],
            $v['sub'],
            $v['blurb'],
            $v['inherit_text'],
            $v['perks'],
            min(100, max(0, (float)str_replace(',', '.', $g('discount')))),
            $v['unit'],
            $v['unit_plural'],
            max(1, (int)$g('nights_per')),
            $opts,
            $c,
        ]);

        // Bahasa Indonesia
        foreach ($v as $k => $text) {
            tr_save("plan[$c][$k]", $text, $k === 'perks');
        }
    }

    save_settings([
        'featured_plan' => in_array(
            $_POST['featured'] ?? '',
            PLAN_CODES,
            true
        ) ? $_POST['featured'] : 'monthly',

        'tag_free' => post('tag_free'),
        'tag_week' => post('tag_week'),
        'tag_month' => post('tag_month'),
    ]);

    foreach (['tag_free', 'tag_week', 'tag_month'] as $k) {
        tr_save($k, post($k));
    }

    flash('Stay packages saved.');
    redirect('admin.php?p=paket');
}

$rows = [];

foreach (db()->query("SELECT * FROM plans") as $p) {
    $rows[$p['code']] = $p;
}

$s = settings_all();

layout_start('Stay Packages', 'paket');
?>

<form method="post">

    <?= csrf_field() ?>

    <div class="card">

        <h2>General Display</h2>

        <p class="hint">
            The featured package is displayed with a dark-colored card on the website.
        </p>

        <label class="field" style="max-width:320px">
            <span>Featured Package</span>

            <select name="featured">
                <?php foreach ($labels as $c => $l): ?>
                    <option
                        value="<?= $c ?>"
                        <?= ($s['featured_plan'] ?? '') === $c ? ' selected' : '' ?>
                    >
                        <?= e($rows[$c]['name'] ?? $l) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <h2 style="margin-top:8px">
            Activity Type Labels
        </h2>

        <p class="hint">
            Labels displayed on the activity board. Fill in English (EN) and Bahasa Indonesia (ID);
            an empty ID field shows the English text.
        </p>

        <?= bi_field('Free for Everyone', 'tag_free', $s['tag_free'] ?? '') ?>
        <?= bi_field('Free for Weekly & Monthly', 'tag_week', $s['tag_week'] ?? '') ?>
        <?= bi_field('Free for Monthly', 'tag_month', $s['tag_month'] ?? '') ?>
    </div>


    <?php foreach ($labels as $c => $label): $p = $rows[$c]; $n = "plan[$c]"; ?>

        <div class="card">

            <h2><?= $label ?></h2>

            <p class="hint">
                <?= $c === 'daily'
                    ? 'Base price, usually without a discount.'
                    : 'The discount applies to each night.'
                ?>
            </p>

            <div class="grid cols-3">

                <label class="field">
                    <span>Discount (%)</span>
                    <input
                        type="number"
                        name="<?= $n ?>[discount]"
                        min="0"
                        max="100"
                        step="0.5"
                        value="<?= e(rtrim(rtrim($p['discount'], '0'), '.')) ?>"
                    >
                </label>

                <label class="field">
                    <span>Nights per Unit</span>
                    <input
                        type="number"
                        name="<?= $n ?>[nights_per]"
                        min="1"
                        value="<?= (int)$p['nights_per'] ?>"
                    >
                    <small>
                        Daily 1, Weekly 7, Monthly 30
                    </small>
                </label>

                <label class="field">
                    <span>Stay Duration Options</span>
                    <input
                        type="text"
                        name="<?= $n ?>[options]"
                        value="<?= e($p['options']) ?>"
                    >
                    <small>
                        Separate with commas, e.g. 1,2,3
                    </small>
                </label>

            </div>

            <?= bi_field('Package Name', $n . '[name]', $p['name']) ?>
            <?= bi_field('Unit', $n . '[unit]', $p['unit'], ['placeholder' => 'night']) ?>
            <?= bi_field('Unit (Plural)', $n . '[unit_plural]', $p['unit_plural'], ['placeholder' => 'nights']) ?>
            <?= bi_field('Headline (Before Discount)', $n . '[headline]', $p['headline'], ['hint' => 'If a discount applies, −xx% is added automatically.']) ?>
            <?= bi_field('Small Text Below', $n . '[sub]', $p['sub']) ?>
            <?= bi_field('Duration Description', $n . '[len_label]', $p['len_label']) ?>
            <?= bi_field('Short Description', $n . '[blurb]', $p['blurb']) ?>
            <?= bi_field('Introductory Line (Italic)', $n . '[inherit_text]', $p['inherit_text'], ['placeholder' => 'e.g. Everything in Daily', 'hint' => 'Can be left empty.']) ?>
            <?= bi_field('Package Perks', $n . '[perks]', $p['perks'], ['list' => true, 'rows' => 6, 'hint' => 'One perk per line.']) ?>

        </div>

    <?php endforeach; ?>

    <div class="savebar actions">
        <button class="btn" type="submit">
            Save Packages
        </button>
    </div>

</form>

<?php layout_end(); ?>
<?php
}
