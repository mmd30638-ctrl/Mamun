<?php
require_once '../../includes/config.php';
require_once '../../includes/lang_helper.php';
require_once '../../includes/product_package.php';
admin_only();

$en = function_exists('current_lang') && current_lang() === 'en';
$t = static function (string $bn, string $enText) use ($en): string {
    return $en ? $enText : $bn;
};
$ver = defined('AME_APP_VERSION') ? AME_APP_VERSION : '';
$flash = (string) ($_SESSION['product_package_flash'] ?? '');
$flashOk = !empty($_SESSION['product_package_flash_ok']);
unset($_SESSION['product_package_flash'], $_SESSION['product_package_flash_ok']);
$ready = (string) ($_SESSION['product_package_file'] ?? '');
$readyPath = $ready !== '' ? (ame_product_package_dir() . '/' . basename($ready)) : '';
if ($readyPath !== '' && !is_file($readyPath)) {
    $ready = '';
    $readyPath = '';
}
$asset = defined('AME_ASSET_VERSION') ? AME_ASSET_VERSION : '1';
include '../../partials/header.php';
?>
<link rel="stylesheet" href="/assets/css/software-update.css?v=<?php echo htmlspecialchars($asset, ENT_QUOTES, 'UTF-8'); ?>">
<div class="su-page">
    <div class="su-hero">
        <p class="su-kicker">APONSHOP · Complete project</p>
        <h1><?php echo htmlspecialchars($t('সম্পূর্ণ প্রজেক্ট প্যাকেজ', 'Complete project package'), ENT_QUOTES, 'UTF-8'); ?></h1>
        <p><?php echo htmlspecialchars($t(
            'এক ক্লিকে পুরো সফটওয়্যার নামবে — কোড + ডাটাবেজ টেবিল। যেকোনো নতুন দোকানে বিক্রি ও ইনস্টল করা যায়।',
            'One click downloads the full software — code plus database tables. Sell it and install it on any new shop.'
        ), ENT_QUOTES, 'UTF-8'); ?></p>
        <div class="su-grid">
            <div class="su-stat">
                <span><?php echo htmlspecialchars($t('ভার্সন', 'Version'), ENT_QUOTES, 'UTF-8'); ?></span>
                <b>v<?php echo htmlspecialchars((string) $ver, ENT_QUOTES, 'UTF-8'); ?></b>
            </div>
            <div class="su-stat">
                <span><?php echo htmlspecialchars($t('প্যাকেজ', 'Package'), ENT_QUOTES, 'UTF-8'); ?></span>
                <b><?php echo htmlspecialchars($t('সম্পূর্ণ', 'Complete'), ENT_QUOTES, 'UTF-8'); ?></b>
            </div>
        </div>
    </div>

    <?php if ($flash !== ''): ?>
    <div class="su-flash <?php echo $flashOk ? 'ok' : 'err'; ?>"><?php echo htmlspecialchars($flash, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>

    <div class="su-card">
        <h2><?php echo htmlspecialchars($t('এই ফাইলে যা থাকে', 'What is inside'), ENT_QUOTES, 'UTF-8'); ?></h2>
        <p><?php echo htmlspecialchars($t(
            'পুরো প্রজেক্ট ফাইল, ইনস্টলার, এবং সব ডাটাবেজ টেবিলের স্ট্রাকচার। লাইভ দোকানের কাস্টমার, বিক্রয় বা পাসওয়ার্ড যায় না। নতুন দোকান খালি টেবিল নিয়ে চালু হয়।',
            'The full project files, the installer, and every database table structure. Live customers, sales and passwords are not included. A new shop starts with empty tables.'
        ), ENT_QUOTES, 'UTF-8'); ?></p>
        <p class="su-note"><?php echo htmlspecialchars($t(
            'নতুন হোস্টে ZIP এক্সট্রাক্ট করুন → install.php খুলুন → ডাটাবেজ দিন। অথবা phpMyAdmin-এ schema.sql ইমপোর্ট করুন।',
            'On the new host, extract the ZIP → open install.php → enter the database. Or import schema.sql in phpMyAdmin.'
        ), ENT_QUOTES, 'UTF-8'); ?></p>
        <div class="su-actions">
            <form method="post" action="process_project_package.php" id="ppBuildForm">
                <?php echo function_exists('csrf_field') ? csrf_field() : ''; ?>
                <input type="hidden" name="action" value="build">
                <button type="submit" class="su-btn" id="ppBuildBtn"><?php echo htmlspecialchars($t(
                    'সম্পূর্ণ প্রজেক্ট তৈরি করুন',
                    'Build complete project'
                ), ENT_QUOTES, 'UTF-8'); ?></button>
            </form>
            <?php if ($ready !== ''): ?>
            <a class="su-btn sec" href="process_project_package.php?action=download"><?php echo htmlspecialchars($t(
                'তৈরি প্যাকেজ ডাউনলোড করুন',
                'Download ready package'
            ), ENT_QUOTES, 'UTF-8'); ?></a>
            <?php endif; ?>
        </div>
        <p class="su-prog" id="ppProg" hidden></p>
        <div class="su-meta"><?php echo htmlspecialchars(ame_product_package_filename(), ENT_QUOTES, 'UTF-8'); ?></div>
    </div>
    <a class="su-back" href="tools.php"><?php echo htmlspecialchars($t('টুলসে ফিরে যান', 'Back to Tools'), ENT_QUOTES, 'UTF-8'); ?></a>
</div>
<script>
(function () {
    var form = document.getElementById('ppBuildForm');
    var btn = document.getElementById('ppBuildBtn');
    var prog = document.getElementById('ppProg');
    if (!form || !btn) return;
    form.addEventListener('submit', function (ev) {
        ev.preventDefault();
        if (btn.disabled) return;
        btn.disabled = true;
        if (prog) {
            prog.hidden = false;
            prog.textContent = <?php echo json_encode($t('প্যাকেজ তৈরি হচ্ছে — কোড ও টেবিল জোড়া লাগছে…', 'Building the package — packing code and tables…')); ?>;
        }
        var fd = new FormData(form);
        fd.append('ajax', '1');
        fetch('process_project_package.php', { method: 'POST', body: fd, credentials: 'same-origin' })
            .then(function (res) {
                return res.text().then(function (text) {
                    var json;
                    try { json = JSON.parse(text); } catch (e) {
                        throw new Error(text || 'Build failed.');
                    }
                    if (!res.ok || !json.ok) throw new Error(json.message || 'Build failed.');
                    return json;
                });
            })
            .then(function () {
                window.location = 'process_project_package.php?action=download';
            })
            .catch(function (err) {
                btn.disabled = false;
                if (prog) prog.hidden = true;
                alert(err && err.message ? err.message : 'Build failed.');
            });
    });
})();
</script>
<?php include '../../partials/footer.php'; ?>
