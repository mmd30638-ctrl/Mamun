<?php
/**
 * One-file recovery apply: admin session, no full database dump.
 * Upload this file into public_html, open /hot_apply.php, then delete it.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';
admin_only();

$zipUrl = 'https://raw.githubusercontent.com/mmd30638-ctrl/Mamun/cursor/sales-draft-rbac-5901/downloads/Aponshop_10.98.1222_PATCH.zip';
$root = __DIR__;
$msg = '';
$ok = false;

function ame_hot_copy(string $source, string $target): int
{
    $n = 0;
    $walk = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS)
    );
    foreach ($walk as $fileinfo) {
        if (!$fileinfo->isFile()) {
            continue;
        }
        $full = $fileinfo->getPathname();
        $rel = ltrim(str_replace('\\', '/', substr($full, strlen($source))), '/');
        if ($rel === '' || str_starts_with($rel, 'uploads/') || str_starts_with($rel, 'logs/')) {
            continue;
        }
        if (in_array(basename($rel), ['.env', '.env.staging'], true)) {
            continue;
        }
        $dest = $target . '/' . $rel;
        $dir = dirname($dest);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        if (@copy($full, $dest)) {
            $n++;
        }
    }
    return $n;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (function_exists('csrf_verify')) {
        csrf_verify();
    }
    @set_time_limit(180);
    $tmp = sys_get_temp_dir() . '/ame_hot_' . bin2hex(random_bytes(4)) . '.zip';
    $data = false;
    if (function_exists('curl_init')) {
        $ch = curl_init($zipUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => 120,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $data = curl_exec($ch);
        curl_close($ch);
    } else {
        $data = @file_get_contents($zipUrl);
    }
    if (!is_string($data) || strlen($data) < 100 || !str_starts_with($data, 'PK')) {
        $msg = 'ZIP নামানো যায়নি। নেটওয়ার্ক বা GitHub লিংক চেক করুন।';
    } else {
        file_put_contents($tmp, $data);
        $zip = new ZipArchive();
        if ($zip->open($tmp) !== true) {
            $msg = 'ZIP খোলা যায়নি।';
        } else {
            $extract = sys_get_temp_dir() . '/ame_hot_ex_' . bin2hex(random_bytes(3));
            @mkdir($extract, 0755, true);
            $zip->extractTo($extract);
            $zip->close();
            $source = is_file($extract . '/public_html/includes/config.php')
                ? ($extract . '/public_html')
                : $extract;
            if (!is_file($source . '/includes/config.php')) {
                $msg = 'ZIP-এ প্রজেক্ট ফাইল পাওয়া যায়নি।';
            } else {
                $n = ame_hot_copy($source, $root);
                $ok = $n > 0;
                $msg = $ok ? ('ফাইল লাগানো হয়েছে: ' . $n . 'টি। VERSION দেখুন, তারপর এই hot_apply.php মুছে ফেলুন।') : 'কোনো ফাইল কপি হয়নি।';
            }
        }
        @unlink($tmp);
    }
}

header('Content-Type: text/html; charset=UTF-8');
?>
<!doctype html>
<html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Hot apply</title>
<style>body{font-family:sans-serif;max-width:440px;margin:24px auto;padding:16px}button{width:100%;padding:14px;font-size:16px;font-weight:800;border:0;border-radius:10px;background:#0f4c81;color:#fff}</style>
</head><body>
<h1>প্যাচ লাগান</h1>
<p>ইঞ্জিন রুম আটকে গেলে এই পেজ ছোট প্যাচ লাগায় — পুরো ডাটাবেজ ডাম্প হয় না।</p>
<?php if ($msg !== ''): ?><p><b><?php echo htmlspecialchars($msg, ENT_QUOTES, 'UTF-8'); ?></b></p><?php endif; ?>
<?php if (!$ok): ?>
<form method="post">
<?php echo function_exists('csrf_field') ? csrf_field() : ''; ?>
<button type="submit">এখন লাগান</button>
</form>
<?php endif; ?>
<p><a href="/modules/settings/project_package.php">সম্পূর্ণ প্রজেক্ট প্যাকেজ</a></p>
</body></html>
