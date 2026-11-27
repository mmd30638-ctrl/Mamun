<?php
/**
 * লাইভ কোড থেকে সাবডোমেইন প্রজেক্টের ZIP — নতুন ফোল্ডারে এক্সট্রাক্ট করতে।
 */
require_once '../../includes/config.php';
require_once '../../includes/pack_zip.php';
admin_only();

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Location: /modules/settings/subdomain_lab.php');
    exit;
}
csrf_verify();

@set_time_limit(180);
@ini_set('memory_limit', '512M');

try {
    $packed = ame_pack_public_html_zip(null, true);
} catch (Throwable $e) {
    $_SESSION['error'] = 'ল্যাব ZIP তৈরি হয়নি: ' . $e->getMessage();
    header('Location: /modules/settings/subdomain_lab.php');
    exit;
}

$src = (string)($packed['path'] ?? '');
if ($src === '' || !is_file($src)) {
    $_SESSION['error'] = 'ল্যাব ZIP ফাইল পাওয়া যায়নি।';
    header('Location: /modules/settings/subdomain_lab.php');
    exit;
}

$path = sys_get_temp_dir() . '/Aponshop_LAB_PROJECT_' . getmypid() . '.zip';
if (!@copy($src, $path)) {
    $path = $src;
} elseif (class_exists('ZipArchive')) {
    $zip = new ZipArchive();
    if ($zip->open($path) === true) {
        $guide = "APONSHOP সাবডোমেইন প্রজেক্ট\n"
            . "============================\n"
            . "১) Hostinger-এ subdomain test তৈরি করুন। Document Root লাইভ public_html নয়।\n"
            . "২) এই ZIP সেই নতুন ফোল্ডারে আপলোড করে Extract করুন (public_html/ ভিতরের ফাইল যেন রুটে বসে)।\n"
            . "৩) লাইভ File Manager থেকে .env কপি করে এখানে .env.staging নামে রাখুন।\n"
            . "৪) https://test.mavo12.online/subdomain_test.php খুলুন।\n"
            . "৫) লাইভ সেটিংস → সাবডোমেইন ল্যাব → হোস্ট সেভ + «ল্যাব চালু হয়েছে»।\n";
        $zip->addFromString('public_html/LAB_SETUP_BN.txt', $guide);
        $zip->addFromString(
            'public_html/.env.staging.example',
            "APP_ENV=staging\nFORCE_HTTPS=1\n# লাইভ .env থেকে DB_HOST, DB_NAME, DB_USER, DB_PASS কপি করুন।\n"
        );
        $zip->close();
    }
}

$ver = defined('AME_APP_VERSION') ? AME_APP_VERSION : 'lab';
ame_stream_zip_file($path, 'Aponshop_' . $ver . '_LAB_PROJECT.zip');
