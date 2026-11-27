<?php
require_once '../../includes/config.php';
admin_only();
require_post();
csrf_verify();

if (!function_exists('ame_subdomain_lab_save')) {
    $_SESSION['error'] = 'ল্যাব মডিউল লোড হয়নি।';
    header('Location: /modules/settings/subdomain_lab.php');
    exit;
}

$cfg = ame_subdomain_lab_config();
$action = (string)($_POST['action'] ?? 'save');

if ($action === 'rotate') {
    $cfg['token'] = ame_subdomain_lab_new_token();
} else {
    $lines = preg_split("/\r\n|\n|\r/", (string)($_POST['hosts'] ?? '')) ?: [];
    $cfg['hosts'] = $lines;
    $cfg['label'] = (string)($_POST['label'] ?? 'ল্যাব');
    if (($cfg['token'] ?? '') === '') {
        $cfg['token'] = ame_subdomain_lab_new_token();
    }
}

if (!ame_subdomain_lab_save($cfg)) {
    $_SESSION['error'] = 'storage/subdomain_lab.json লেখা যায়নি। ফোল্ডার পারমিশন দেখুন।';
} else {
    $_SESSION['success'] = $action === 'rotate' ? 'নতুন টেস্ট টোকেন তৈরি হয়েছে।' : 'ল্যাব হোস্ট তালিকা সেভ হয়েছে।';
}

header('Location: /modules/settings/subdomain_lab.php');
exit;
