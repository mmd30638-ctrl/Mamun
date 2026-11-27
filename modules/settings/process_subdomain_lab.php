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
} elseif ($action === 'mark_ready') {
    $lines = preg_split("/\r\n|\n|\r/", (string)($_POST['hosts'] ?? '')) ?: [];
    $cfg['hosts'] = $lines;
    if (($cfg['hosts'] ?? []) === [] || implode('', $cfg['hosts']) === '') {
        $cfg['hosts'] = ['test.mavo12.online'];
    }
    $cfg['label'] = (string)($_POST['label'] ?? 'ল্যাব');
    if (($cfg['token'] ?? '') === '') {
        $cfg['token'] = ame_subdomain_lab_new_token();
    }
    $cfg['lab_ready'] = true;
} elseif ($action === 'mark_not_ready') {
    $cfg['lab_ready'] = false;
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
    if ($action === 'rotate') {
        $_SESSION['success'] = 'নতুন টেস্ট টোকেন তৈরি হয়েছে।';
    } elseif ($action === 'mark_ready') {
        $_SESSION['success'] = 'সাবডোমেইন প্রজেক্ট চালু ধরা হলো। এখন থেকে আপডেট আগে সেখানে যাবে।';
    } elseif ($action === 'mark_not_ready') {
        $_SESSION['success'] = 'ল্যাব আটকানো খুলে দেওয়া হয়েছে — সাবডোমেইন না থাকলে লাইভ আপডেট চলবে।';
    } else {
        $_SESSION['success'] = 'ল্যাব হোস্ট তালিকা সেভ হয়েছে।';
    }
}

header('Location: /modules/settings/subdomain_lab.php');
exit;
