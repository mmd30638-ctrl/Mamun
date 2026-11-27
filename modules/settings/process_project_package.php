<?php
require_once '../../includes/config.php';
require_once '../../includes/product_package.php';
admin_only();

$ajax = (($_POST['ajax'] ?? '') === '1');
$action = strtolower(trim((string) ($_POST['action'] ?? $_GET['action'] ?? '')));

function ame_pp_fail(string $message, bool $ajax, int $code = 400): void
{
    if ($ajax) {
        http_response_code($code);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['ok' => false, 'message' => $message], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $_SESSION['product_package_flash'] = $message;
    $_SESSION['product_package_flash_ok'] = 0;
    header('Location: project_package.php');
    exit;
}

if ($action === 'download') {
    $name = basename((string) ($_SESSION['product_package_file'] ?? ame_product_package_filename()));
    $path = ame_product_package_dir() . '/' . $name;
    if (!is_file($path)) {
        ame_pp_fail('প্যাকেজ এখনো তৈরি হয়নি। আগে তৈরি করুন।', false, 404);
    }
    if (is_file(__DIR__ . '/../../includes/pack_zip.php')) {
        require_once __DIR__ . '/../../includes/pack_zip.php';
    }
    if (function_exists('log_activity')) {
        try {
            log_activity('Complete project download', 'Settings', $name);
        } catch (Throwable $e) {
        }
    }
    if (function_exists('ame_stream_zip_file')) {
        ame_stream_zip_file($path, $name);
    }
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . $name . '"');
    header('Content-Length: ' . (string) filesize($path));
    readfile($path);
    exit;
}

if ($action !== 'build') {
    header('Location: project_package.php');
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    ame_pp_fail('শুধু POST চলবে।', $ajax, 405);
}
$csrf = (string) ($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
if ($csrf === '' || empty($_SESSION['csrf_token']) || !hash_equals((string) $_SESSION['csrf_token'], $csrf)) {
    ame_pp_fail('নিরাপত্তা যাচাই ব্যর্থ। পেজ রিফ্রেশ করুন।', $ajax, 403);
}

$dbConn = (isset($db) && $db instanceof mysqli) ? $db : null;
$force = (string) ($_POST['force'] ?? '') === '1';
$result = ame_product_package_build($dbConn, $force);
if (empty($result['ok'])) {
    ame_pp_fail((string) ($result['message'] ?? 'প্যাকেজ তৈরি হয়নি।'), $ajax, 500);
}
$_SESSION['product_package_file'] = basename((string) $result['filename']);
$_SESSION['product_package_flash'] = (string) $result['message'];
$_SESSION['product_package_flash_ok'] = 1;
if (function_exists('log_activity')) {
    try {
        log_activity('Complete project build', 'Settings', (string) $result['filename']);
    } catch (Throwable $e) {
    }
}
if ($ajax) {
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode([
        'ok' => true,
        'message' => $result['message'],
        'filename' => $result['filename'],
        'bytes' => $result['bytes'] ?? 0,
        'tables' => $result['tables'] ?? 0,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}
header('Location: process_project_package.php?action=download');
exit;
