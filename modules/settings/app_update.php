<?php
require_once '../../includes/config.php';
require_once '../../includes/lang_helper.php';
require_once '../../includes/update_channel.php';
require_once '../../includes/software_update.php';
admin_only();

$en = function_exists('current_lang') && current_lang() === 'en';
$t = static function (string $bn, string $enText) use ($en): string {
    return $en ? $enText : $bn;
};

$current = ame_update_current_version();
$latest = ame_update_latest_package();
$status = ame_update_status($latest, $current);
$latestVer = (string) ($latest['version'] ?? '');
$latestFile = (string) ($latest['file'] ?? '');
$latestBytes = (int) ($latest['bytes'] ?? 0);
$sizeLabel = $latestBytes > 0
    ? ($latestBytes >= 1048576
        ? (number_format($latestBytes / 1048576, 2) . ' MB')
        : (max(1, (int) ceil($latestBytes / 1024)) . ' KB'))
    : '—';
$catalog = ame_update_read_catalog();
$notes = $en
    ? (string) ($catalog['notes_en'] ?? '')
    : (string) ($catalog['notes_bn'] ?? '');

$flash = (string) ($_SESSION['software_update_flash'] ?? '');
$flashOk = !empty($_SESSION['software_update_flash_ok']);
unset($_SESSION['software_update_flash'], $_SESSION['software_update_flash_ok']);

$asset = defined('AME_ASSET_VERSION') ? AME_ASSET_VERSION : '1';
include '../../partials/header.php';
?>
<link rel="stylesheet" href="/assets/css/software-update.css?v=<?php echo htmlspecialchars($asset, ENT_QUOTES, 'UTF-8'); ?>">
<div class="su-page">
    <div class="su-hero">
        <p class="su-kicker">APONSHOP · Software update</p>
        <h1><?php echo htmlspecialchars($t('সফটওয়্যার আপডেট', 'Software update'), ENT_QUOTES, 'UTF-8'); ?></h1>
        <p><?php echo htmlspecialchars($t(
            'সর্বশেষ ভার্সন নামান, তারপর মূল প্রজেক্ট ফাইলে লাগান। দোকানের হিসাব ও ছবি অক্ষুণ্ণ থাকে।',
            'Download the latest version, then apply it to the live project files. Ledgers and photos stay intact.'
        ), ENT_QUOTES, 'UTF-8'); ?></p>
        <div class="su-grid">
            <div class="su-stat">
                <span><?php echo htmlspecialchars($t('বর্তমান', 'Installed'), ENT_QUOTES, 'UTF-8'); ?></span>
                <b>v<?php echo htmlspecialchars($current !== '' ? $current : '—', ENT_QUOTES, 'UTF-8'); ?></b>
            </div>
            <div class="su-stat">
                <span><?php echo htmlspecialchars($t('সর্বশেষ প্যাকেজ', 'Latest package'), ENT_QUOTES, 'UTF-8'); ?></span>
                <b>v<?php echo htmlspecialchars($latestVer !== '' ? $latestVer : '—', ENT_QUOTES, 'UTF-8'); ?></b>
            </div>
        </div>
    </div>

    <?php if ($flash !== ''): ?>
    <div class="su-flash <?php echo $flashOk ? 'ok' : 'err'; ?>"><?php echo htmlspecialchars($flash, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>

    <div class="su-card">
        <?php if ($status === 'available'): ?>
        <div class="su-pill warn"><?php echo htmlspecialchars($t('নতুন ভার্সন আছে', 'Update available'), ENT_QUOTES, 'UTF-8'); ?></div>
        <?php elseif ($status === 'current'): ?>
        <div class="su-pill ok"><?php echo htmlspecialchars($t('আপনি সর্বশেষ ভার্সনে আছেন', 'You are on the latest version'), ENT_QUOTES, 'UTF-8'); ?></div>
        <?php elseif ($status === 'ahead'): ?>
        <div class="su-pill mute"><?php echo htmlspecialchars($t('ইনস্টল করা ভার্সন ক্যাটালগের চেয়ে নতুন', 'Installed version is newer than the catalog'), ENT_QUOTES, 'UTF-8'); ?></div>
        <?php else: ?>
        <div class="su-pill mute"><?php echo htmlspecialchars($t('প্যাকেজ পাওয়া যায়নি', 'No package found'), ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>

        <h2><?php echo htmlspecialchars($t('এক ক্লিকে নামান ও লাগান', 'Download and apply in one place'), ENT_QUOTES, 'UTF-8'); ?></h2>
        <?php if ($notes !== ''): ?>
        <p><?php echo htmlspecialchars($notes, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>
        <p class="su-note"><?php echo htmlspecialchars($t(
            'ডাটাবেজ রিস্টোর হয় না। শুধু সফটওয়্যার ফাইল বদলায়। .env ও uploads ছবি থাকে।',
            'The database is not restored. Only software files change. .env and photos stay.'
        ), ENT_QUOTES, 'UTF-8'); ?></p>

        <?php if ($latest): ?>
        <div class="su-actions">
            <a class="su-btn" href="process_software_update.php?action=download"><?php echo htmlspecialchars($t(
                'সর্বশেষ ZIP ডাউনলোড করুন',
                'Download latest ZIP'
            ), ENT_QUOTES, 'UTF-8'); ?></a>
            <form method="post" action="process_software_update.php" id="suInstallForm">
                <?php echo function_exists('csrf_field') ? csrf_field() : ''; ?>
                <input type="hidden" name="action" value="install">
                <button type="submit" class="su-btn sec" id="suInstallBtn"><?php echo htmlspecialchars($t(
                    'এখনই মূল ফাইলে লাগান',
                    'Apply to live files now'
                ), ENT_QUOTES, 'UTF-8'); ?></button>
            </form>
            <a class="su-btn ghost" href="easy_update.php"><?php echo htmlspecialchars($t(
                'উন্নত: নিজের ZIP আপলোড',
                'Advanced: upload your own ZIP'
            ), ENT_QUOTES, 'UTF-8'); ?></a>
        </div>
        <p class="su-prog" id="suProg" hidden></p>
        <div class="su-meta">
            <?php echo htmlspecialchars($latestFile, ENT_QUOTES, 'UTF-8'); ?>
            · <?php echo htmlspecialchars($sizeLabel, ENT_QUOTES, 'UTF-8'); ?>
            · <?php echo htmlspecialchars((string) ($latest['source'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>
        </div>
        <?php else: ?>
        <p><?php echo htmlspecialchars($t(
            'কোনো আপডেট প্যাকেজ পাওয়া যায়নি। সহজ আপডেট থেকে ZIP আপলোড করুন।',
            'No update package was found. Upload a ZIP from Easy Update.'
        ), ENT_QUOTES, 'UTF-8'); ?></p>
        <a class="su-btn" href="easy_update.php"><?php echo htmlspecialchars($t('সহজ আপডেট খুলুন', 'Open Easy Update'), ENT_QUOTES, 'UTF-8'); ?></a>
        <?php endif; ?>
    </div>
    <a class="su-back" href="tools.php"><?php echo htmlspecialchars($t('টুলসে ফিরে যান', 'Back to Tools'), ENT_QUOTES, 'UTF-8'); ?></a>
</div>
<script>
(function () {
    var form = document.getElementById('suInstallForm');
    var btn = document.getElementById('suInstallBtn');
    var prog = document.getElementById('suProg');
    if (!form || !btn) return;
    form.addEventListener('submit', function (ev) {
        ev.preventDefault();
        if (btn.disabled) return;
        btn.disabled = true;
        if (prog) {
            prog.hidden = false;
            prog.textContent = <?php echo json_encode($t('প্যাকেজ নামানো হচ্ছে, তারপর ফাইল লাগানো হবে…', 'Downloading the package, then applying files…')); ?>;
        }
        var fd = new FormData(form);
        fd.append('ajax', '1');
        fetch('process_software_update.php', {
            method: 'POST',
            body: fd,
            credentials: 'same-origin'
        }).then(function (res) {
            return res.text().then(function (text) {
                var json;
                try { json = JSON.parse(text); } catch (e) {
                    throw new Error(text || 'Update failed.');
                }
                if (!res.ok || !json.ok) {
                    throw new Error(json.message || 'Update failed.');
                }
                return json;
            });
        }).then(function (json) {
            window.location = 'app_update.php?done=1';
        }).catch(function (err) {
            btn.disabled = false;
            if (prog) prog.hidden = true;
            alert(err && err.message ? err.message : 'Update failed.');
        });
    });
})();
</script>
<?php include '../../partials/footer.php'; ?>
