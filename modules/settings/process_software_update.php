<?php
require_once '../../includes/config.php';
require_once '../../includes/easy_update_functions.php';
require_once '../../includes/update_channel.php';
require_once '../../includes/software_update.php';
admin_only();

$ajax = (($_POST['ajax'] ?? '') === '1') || (str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json') && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST');
$action = strtolower(trim((string) ($_POST['action'] ?? $_GET['action'] ?? '')));

function ame_su_fail(string $message, bool $ajax, int $code = 400): void
{
    if ($ajax) {
        http_response_code($code);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['ok' => false, 'message' => $message], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $_SESSION['software_update_flash'] = $message;
    $_SESSION['software_update_flash_ok'] = 0;
    header('Location: app_update.php');
    exit;
}

function ame_su_ok(array $payload, bool $ajax): void
{
    $_SESSION['software_update_flash'] = (string) ($payload['message'] ?? 'Updated.');
    $_SESSION['software_update_flash_ok'] = 1;
    if ($ajax) {
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($payload + ['ok' => true], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $_SESSION['software_update_flash'] = (string) ($payload['message'] ?? 'Updated.');
    $_SESSION['software_update_flash_ok'] = 1;
    header('Location: app_update.php?done=1');
    exit;
}

if ($action === 'download') {
    $pkg = ame_update_latest_package();
    if (!$pkg) {
        ame_su_fail('কোনো আপডেট প্যাকেজ পাওয়া যায়নি।', false, 404);
    }
    $got = ame_update_materialize_package($pkg);
    if (empty($got['ok'])) {
        ame_su_fail((string) ($got['message'] ?? 'ডাউনলোড হয়নি।'), false, 502);
    }
    if (is_file(__DIR__ . '/../../includes/pack_zip.php')) {
        require_once __DIR__ . '/../../includes/pack_zip.php';
    }
    if (function_exists('log_activity')) {
        try {
            log_activity('Software update download', 'Settings', (string) $pkg['file']);
        } catch (Throwable $e) {
        }
    }
    if (function_exists('ame_stream_zip_file')) {
        ame_stream_zip_file((string) $got['path'], (string) $pkg['file']);
    }
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . basename((string) $pkg['file']) . '"');
    readfile((string) $got['path']);
    exit;
}

if ($action !== 'install') {
    ame_su_fail('অজানা অনুরোধ।', $ajax, 400);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    ame_su_fail('শুধু POST চলবে।', $ajax, 405);
}
if (function_exists('csrf_verify')) {
    csrf_verify();
} else {
    $csrf = (string) ($_POST['csrf_token'] ?? '');
    if ($csrf === '' || empty($_SESSION['csrf_token']) || !hash_equals((string) $_SESSION['csrf_token'], $csrf)) {
        ame_su_fail('নিরাপত্তা যাচাই ব্যর্থ। পেজ রিফ্রেশ করুন।', $ajax, 403);
    }
}

$pkg = ame_update_latest_package();
if (!$pkg) {
    ame_su_fail('কোনো আপডেট প্যাকেজ পাওয়া যায়নি।', $ajax, 404);
}
$got = ame_update_materialize_package($pkg);
if (empty($got['ok'])) {
    ame_su_fail((string) ($got['message'] ?? 'প্যাকেজ নামানো যায়নি।'), $ajax, 502);
}

$dbConn = (isset($db) && $db instanceof mysqli) ? $db : null;
$applied = ame_update_apply_package_file((string) $got['path'], $dbConn);
if (empty($applied['ok'])) {
    ame_su_fail((string) ($applied['message'] ?? 'ফাইল লাগানো যায়নি।'), $ajax, 500);
}
if (function_exists('log_activity')) {
    try {
        log_activity('Software update applied', 'Settings', (string) ($applied['message'] ?? $pkg['file']));
    } catch (Throwable $e) {
    }
}
ame_su_ok([
    'message' => (string) $applied['message'],
    'version' => $applied['version'] ?? null,
    'file' => $pkg['file'],
], $ajax);
