<?php
/**
 * সাবডোমেইন টেস্ট ফাইল — এই লিংক সাবডোমেইনে খুলুন।
 * টোকেন ছাড়া শুধু লগইন করা ইউজার। টোকেন থাকলে স্ট্যাটাস প্যানেল খোলে (গোপন ডাটা নয়)।
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';

$labOn = function_exists('ame_is_lab_host') && ame_is_lab_host();
$stagingOn = function_exists('ame_is_staging_app') && ame_is_staging_app();
$host = function_exists('ame_request_host') ? ame_request_host() : (string)($_SERVER['HTTP_HOST'] ?? '');
$tokenOk = function_exists('ame_subdomain_lab_token_ok')
    && ame_subdomain_lab_token_ok((string)($_GET['k'] ?? ''));
$loggedIn = !empty($_SESSION['user_id']);
$role = (string)($_SESSION['role'] ?? '');
$roleKey = function_exists('ame_role_key') ? ame_role_key($role) : strtolower($role);
$isAdmin = function_exists('ame_role_is_full_access') && ame_role_is_full_access($role);

$wantJson = strtolower((string)($_GET['format'] ?? '')) === 'json';
if (!$loggedIn && !$tokenOk) {
    if ($wantJson) {
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store');
        http_response_code(401);
        echo json_encode(['ok' => false, 'message' => 'টোকেন বা লগইন লাগবে।'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    header('Location: /login.php?next=' . rawurlencode('/subdomain_test.php'));
    exit;
}

$https = function_exists('ame_is_https') ? ame_is_https() : (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
$version = defined('AME_ASSET_VERSION') ? AME_ASSET_VERSION : (defined('AME_APP_VERSION') ? AME_APP_VERSION : '?');
$sessionName = session_name();
$dbOk = isset($db) && $db instanceof mysqli;
$canSales = $loggedIn && isset($db) && $db instanceof mysqli && function_exists('has_permission') && has_permission($db, 'm-sales');

$checks = [
    [
        'ok' => $https,
        'title' => 'HTTPS চালু',
        'hint' => $https ? 'সাবডোমেইনে সার্টিফিকেট ঠিক আছে।' : 'cPanel → SSL/TLS দিয়ে এই হোস্টে সার্টিফিকেট দিন।',
    ],
    [
        'ok' => $labOn || $stagingOn,
        'title' => 'ল্যাব মোড আলাদা',
        'hint' => ($labOn || $stagingOn)
            ? 'লাইভ সেশন কুকির সাথে মেশে না (' . $sessionName . ')।'
            : 'হোস্ট test./lab. দিয়ে শুরু করুন, অথবা সেটিংসে এই ডোমেন যোগ করুন।',
    ],
    [
        'ok' => $dbOk,
        'title' => 'ডাটাবেজ সংযোগ',
        'hint' => $dbOk ? 'অ্যাপ ডাটাবেজ পড়তে পারছে।' : '.env বা .env.staging পরীক্ষা করুন।',
    ],
    [
        'ok' => $loggedIn,
        'title' => 'লগইন',
        'hint' => $loggedIn
            ? ('রোল: ' . ($role !== '' ? $role : '—') . ($roleKey !== '' ? ' → ' . $roleKey : ''))
            : 'টোকেন দিয়ে শুধু স্ট্যাটাস দেখা যাচ্ছে। পুরো টেস্টে লগইন করুন।',
    ],
];

header('Cache-Control: no-store, no-cache, must-revalidate, private');
if ($wantJson && function_exists('ame_subdomain_lab_status_payload')) {
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(ame_subdomain_lab_status_payload(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
$e = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>সাবডোমেইন টেস্ট</title>
    <style>
        :root { --ink:#0B1E4D; --ok:#0E8F52; --bad:#C62828; --line:#D7DEE8; --bg:#F4F7FC; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, sans-serif; background: var(--bg); color: var(--ink); }
        .wrap { max-width: 720px; margin: 0 auto; padding: 16px 14px 40px; }
        h1 { margin: 0 0 6px; font-size: 1.45rem; }
        .sub { margin: 0 0 16px; color: #45607E; font-weight: 650; line-height: 1.5; }
        .card { background: #fff; border: 1px solid var(--line); border-radius: 16px; padding: 14px; margin-bottom: 12px; }
        .host { font-family: ui-monospace, monospace; font-size: 0.95rem; word-break: break-all; }
        .pill { display: inline-block; border-radius: 999px; padding: 4px 10px; font-size: 12px; font-weight: 800; }
        .pill.ok { background: #E8F8EF; color: var(--ok); }
        .pill.bad { background: #FDECEA; color: var(--bad); }
        .row { display: flex; justify-content: space-between; gap: 10px; padding: 8px 0; border-bottom: 1px dashed var(--line); font-size: 14px; }
        .row:last-child { border-bottom: 0; }
        .check { display: grid; grid-template-columns: 28px 1fr; gap: 8px; padding: 10px 0; border-bottom: 1px solid var(--line); }
        .check:last-child { border-bottom: 0; }
        .dot { width: 18px; height: 18px; border-radius: 50%; margin-top: 2px; }
        .dot.ok { background: var(--ok); }
        .dot.bad { background: var(--bad); }
        ol { margin: 8px 0 0; padding-left: 20px; line-height: 1.65; }
        .btns { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 12px; }
        a.btn { display: inline-block; text-decoration: none; background: var(--ink); color: #fff; font-weight: 800; border-radius: 10px; padding: 10px 14px; }
        a.btn.alt { background: #fff; color: var(--ink); border: 2px solid var(--ink); }
        @media (max-width: 640px) { h1 { font-size: 1.25rem; } }
    </style>
</head>
<body>
<div class="wrap">
    <h1>সাবডোমেইন টেস্ট প্যানেল</h1>
    <p class="sub">এই ফাইল সাবডোমেইনে খুলে ল্যাব আলাদা কি না, HTTPS ও ডাটাবেজ ঠিক কি না দেখুন। লাইভ দোকানের হিসাব এখানে বদলাবেন না যতক্ষণ নিশ্চিত না হন।</p>

    <div class="card">
        <div class="host"><?php echo $e($host !== '' ? $host : 'হোস্ট পাওয়া যায়নি'); ?></div>
        <p style="margin:8px 0 0;">
            <span class="pill <?php echo ($labOn || $stagingOn) ? 'ok' : 'bad'; ?>"><?php echo ($labOn || $stagingOn) ? 'ল্যাব মোড' : 'লাইভ মোড'; ?></span>
            <span class="pill <?php echo $https ? 'ok' : 'bad'; ?>"><?php echo $https ? 'HTTPS' : 'HTTP'; ?></span>
        </p>
        <div class="row"><span>ভার্সন</span><b><?php echo $e((string)$version); ?></b></div>
        <div class="row"><span>সেশন কুকি</span><b><?php echo $e($sessionName); ?></b></div>
        <div class="row"><span>PHP</span><b><?php echo $e(PHP_VERSION); ?></b></div>
        <div class="row"><span>ডকুমেন্ট রুট</span><b><?php echo $e((string)($_SERVER['DOCUMENT_ROOT'] ?? '—')); ?></b></div>
    </div>

    <div class="card">
        <strong>আপডেটের নিয়ম</strong>
        <ol>
            <li>নতুন ZIP <b>আগে এই সাবডোমেইন প্রজেক্টে</b> সহজ আপডেট দিয়ে বসান।</li>
            <li>এই পেজে ভার্সন বদলেছে কি না দেখুন, তারপর ফিচার টেস্ট করুন।</li>
            <li>সব ঠিক থাকলে <b>লাইভ সহজ আপডেটে</b> একই ZIP দিন।</li>
        </ol>
        <?php if ($isAdmin): ?>
        <div class="btns"><a class="btn" href="/modules/settings/easy_update.php">এখানে সহজ আপডেট</a></div>
        <?php endif; ?>
    </div>

    <div class="card">
        <strong>স্বয়ংক্রিয় যাচাই</strong>
        <?php foreach ($checks as $item): ?>
            <div class="check">
                <span class="dot <?php echo !empty($item['ok']) ? 'ok' : 'bad'; ?>"></span>
                <div>
                    <b><?php echo $e($item['title']); ?></b>
                    <div class="sub" style="margin:2px 0 0;"><?php echo $e($item['hint']); ?></div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="card">
        <strong>বিক্রয় মেমো ড্রাফট — ম্যানুয়াল ধাপ</strong>
        <ol>
            <li>ক্যাশিয়ার দিয়ে লগইন করুন (অ্যাডমিন নয়)।</li>
            <li><a href="/modules/sales/pos.php">বিক্রয় পেজ</a> খুলুন।</li>
            <li>একটি পণ্য যোগ করুন → মোড <b>ড্রাফট</b> → সেভ করুন। এরর আসা উচিত নয়।</li>
            <li>স্টক ও কাস্টমার বকেয়া আগের মতোই থাকবে।</li>
            <li>ড্রাফট লোড করে এডিট করুন, তারপর চূড়ান্ত বিক্রয় করুন — তখনই হিসাব পোস্ট হবে।</li>
            <li>ভিউয়ার রোলে ড্রাফট সেভ ব্লক থাকবে।</li>
        </ol>
        <div class="btns">
            <?php if ($canSales): ?>
                <a class="btn" href="/modules/sales/pos.php">বিক্রয় পেজ</a>
            <?php endif; ?>
            <?php if ($isAdmin): ?>
                <a class="btn alt" href="/modules/settings/subdomain_lab.php">ল্যাব সেটিংস</a>
            <?php endif; ?>
            <a class="btn alt" href="/index.php">ড্যাশবোর্ড</a>
        </div>
    </div>
</div>
</body>
</html>
