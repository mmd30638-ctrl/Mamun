<?php
/**
 * Materialize the latest software package onto disk, then install files.
 */

if (!function_exists('ame_update_latest_package') && is_file(__DIR__ . '/update_channel.php')) {
    require_once __DIR__ . '/update_channel.php';
}
if (!function_exists('ame_easy_update_fetch_remote_zip') && is_file(__DIR__ . '/easy_update_functions.php')) {
    require_once __DIR__ . '/easy_update_functions.php';
}

function ame_update_downloads_dir(): string
{
    $dir = ame_update_site_root() . '/downloads';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    return $dir;
}

/**
 * @param array{file:string,path:?string,url:string} $pkg
 * @return array{ok:bool,path?:string,message:string,bytes?:int}
 */
function ame_update_materialize_package(array $pkg): array
{
    $file = basename((string) ($pkg['file'] ?? ''));
    if ($file === '' || !preg_match('/^[A-Za-z0-9._-]+\.zip$/i', $file)) {
        return ['ok' => false, 'message' => 'Package name is not valid.'];
    }
    $local = (string) ($pkg['path'] ?? '');
    if ($local !== '' && is_file($local) && filesize($local) > 100) {
        return [
            'ok' => true,
            'path' => $local,
            'bytes' => (int) filesize($local),
            'message' => 'Package is on this server.',
        ];
    }
    $dest = ame_update_downloads_dir() . '/' . $file;
    if (is_file($dest) && filesize($dest) > 100) {
        return [
            'ok' => true,
            'path' => $dest,
            'bytes' => (int) filesize($dest),
            'message' => 'Package is on this server.',
        ];
    }
    $url = trim((string) ($pkg['url'] ?? ''));
    if ($url === '' || !function_exists('ame_easy_update_fetch_remote_zip')) {
        return ['ok' => false, 'message' => 'No download source for this package.'];
    }
    $fetched = ame_easy_update_fetch_remote_zip($url);
    if (empty($fetched['ok']) || empty($fetched['path']) || !is_file($fetched['path'])) {
        return [
            'ok' => false,
            'message' => (string) ($fetched['message'] ?? 'Could not download the package.'),
        ];
    }
    if (!@copy($fetched['path'], $dest)) {
        return [
            'ok' => true,
            'path' => (string) $fetched['path'],
            'bytes' => (int) ($fetched['bytes'] ?? filesize($fetched['path'])),
            'message' => 'Package downloaded.',
        ];
    }
    @unlink($fetched['path']);
    return [
        'ok' => true,
        'path' => $dest,
        'bytes' => (int) filesize($dest),
        'message' => 'Package downloaded.',
    ];
}

/**
 * @return array{ok:bool,message:string,version?:?string}
 */
function ame_update_apply_package_file(string $zipPath, ?mysqli $db = null): array
{
    if (!function_exists('ame_easy_update_apply_zip')) {
        return ['ok' => false, 'message' => 'Update engine is not available.'];
    }
    $root = ame_update_site_root();
    $tmp = sys_get_temp_dir() . '/ame_su_' . bin2hex(random_bytes(4)) . '.zip';
    if (!@copy($zipPath, $tmp)) {
        $tmp = $zipPath;
    }
    $result = ame_easy_update_apply_zip($tmp, $root, $db);
    if ($tmp !== $zipPath) {
        @unlink($tmp);
    }
    if (empty($result['ok'])) {
        return $result;
    }
    $newVer = function_exists('ame_easy_update_read_version_from_root')
        ? ame_easy_update_read_version_from_root($root)
        : null;
    $msg = (string) ($result['message'] ?? 'Files updated.');
    if ($newVer) {
        $msg .= ' Version: v' . $newVer;
    }
    return ['ok' => true, 'message' => $msg, 'version' => $newVer];
}
