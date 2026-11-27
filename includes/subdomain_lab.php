<?php
/**
 * সাবডোমেইন টেস্টিং ল্যাব — লাইভ কুকি/রিডাইরেক্ট থেকে আলাদা।
 */

function ame_subdomain_lab_storage_path(): string
{
    return dirname(__DIR__) . '/storage/subdomain_lab.json';
}

function ame_subdomain_lab_config(bool $reload = false): array
{
    static $cached = null;
    if ($reload) {
        $cached = null;
    }
    if (is_array($cached)) {
        return $cached;
    }
    $defaults = [
        'hosts' => [],
        'token' => '',
        'label' => 'ল্যাব',
        'require_lab_first' => true,
        'lab_ready' => false,
        'updated_at' => '',
    ];
    $path = ame_subdomain_lab_storage_path();
    if (!is_file($path) || !is_readable($path)) {
        $cached = $defaults;
        return $cached;
    }
    $raw = json_decode((string)file_get_contents($path), true);
    if (!is_array($raw)) {
        $cached = $defaults;
        return $cached;
    }
    $hosts = [];
    foreach ((array)($raw['hosts'] ?? []) as $host) {
        $host = ame_subdomain_lab_normalize_host((string)$host);
        if ($host !== '') {
            $hosts[] = $host;
        }
    }
    $cached = [
        'hosts' => array_values(array_unique($hosts)),
        'token' => preg_replace('/[^a-f0-9]/', '', strtolower((string)($raw['token'] ?? ''))) ?? '',
        'label' => trim((string)($raw['label'] ?? 'ল্যাব')) ?: 'ল্যাব',
        'require_lab_first' => !array_key_exists('require_lab_first', $raw) || !empty($raw['require_lab_first']),
        'lab_ready' => !empty($raw['lab_ready']),
        'updated_at' => (string)($raw['updated_at'] ?? ''),
    ];
    return $cached;
}

function ame_subdomain_lab_normalize_host(string $text): string
{
    $text = strtolower(trim($text));
    if ($text === '') {
        return '';
    }
    $text = preg_replace('#^https?://#', '', $text) ?? $text;
    $text = preg_replace('#/.*$#', '', $text) ?? $text;
    $text = preg_replace('/:\d+$/', '', $text) ?? $text;
    $text = trim($text, '.');
    if ($text === '' || $text === 'localhost' || $text === '127.0.0.1') {
        return '';
    }
    if (!preg_match('/^[a-z0-9][a-z0-9.-]+[a-z0-9]$/', $text)) {
        return '';
    }
    return $text;
}

function ame_subdomain_lab_save(array $config): bool
{
    $dir = dirname(ame_subdomain_lab_storage_path());
    if (!is_dir($dir) && !@mkdir($dir, 0750, true) && !is_dir($dir)) {
        return false;
    }
    $hosts = [];
    foreach ((array)($config['hosts'] ?? []) as $host) {
        $host = ame_subdomain_lab_normalize_host((string)$host);
        if ($host !== '') {
            $hosts[] = $host;
        }
    }
    $payload = [
        'hosts' => array_values(array_unique($hosts)),
        'token' => preg_replace('/[^a-f0-9]/', '', strtolower((string)($config['token'] ?? ''))) ?? '',
        'label' => trim((string)($config['label'] ?? 'ল্যাব')) ?: 'ল্যাব',
        'require_lab_first' => !array_key_exists('require_lab_first', $config) || !empty($config['require_lab_first']),
        'lab_ready' => !empty($config['lab_ready']),
        'updated_at' => gmdate('c'),
    ];
    $ok = (bool)@file_put_contents(
        ame_subdomain_lab_storage_path(),
        json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
        LOCK_EX
    );
    if (function_exists('opcache_invalidate')) {
        @opcache_invalidate(ame_subdomain_lab_storage_path(), true);
    }
    if ($ok) {
        ame_subdomain_lab_config(true);
    }
    return $ok;
}

function ame_subdomain_lab_new_token(): string
{
    return bin2hex(random_bytes(16));
}

function ame_is_lab_host(?string $host = null): bool
{
    if (!function_exists('ame_request_host')) {
        return false;
    }
    $host = ame_subdomain_lab_normalize_host($host ?? ame_request_host());
    if ($host === '') {
        return false;
    }
    foreach (['mavo12.online', 'www.mavo12.online'] as $live) {
        if ($host === $live) {
            return false;
        }
    }
    $liveEnv = '';
    if (function_exists('ame_host_from_text')) {
        $liveEnv = ame_host_from_text((string)(getenv('LIVE_DOMAIN') ?: getenv('APP_URL') ?: ''));
    }
    if ($liveEnv !== '' && ($host === $liveEnv || $host === 'www.' . $liveEnv)) {
        return false;
    }
    foreach (['test.', 'lab.', 'qa.', 'sandbox.'] as $prefix) {
        if (str_starts_with($host, $prefix)) {
            return true;
        }
    }
    foreach (ame_subdomain_lab_config()['hosts'] as $listed) {
        if ($host === $listed || $host === 'www.' . $listed) {
            return true;
        }
    }
    return false;
}

function ame_subdomain_lab_token_ok(string $given): bool
{
    $token = (string)(ame_subdomain_lab_config()['token'] ?? '');
    if ($token === '' || strlen($token) < 16) {
        return false;
    }
    $given = preg_replace('/[^a-f0-9]/', '', strtolower($given)) ?? '';
    return $given !== '' && hash_equals($token, $given);
}

function ame_subdomain_lab_public_url(string $host, string $token = ''): string
{
    $host = ame_subdomain_lab_normalize_host($host);
    if ($host === '') {
        return '';
    }
    $url = 'https://' . $host . '/subdomain_test.php';
    if ($token !== '') {
        $url .= '?k=' . rawurlencode($token);
    }
    return $url;
}

function ame_update_is_lab_lane(): bool
{
    if (function_exists('ame_is_lab_host') && ame_is_lab_host()) {
        return true;
    }
    return function_exists('ame_is_staging_app') && ame_is_staging_app();
}

function ame_lab_update_stamp_path(): string
{
    return dirname(__DIR__) . '/storage/lab_update_stamp.json';
}

function ame_lab_write_update_stamp(?string $version): void
{
    if (!ame_update_is_lab_lane()) {
        return;
    }
    $version = trim((string)$version);
    if ($version === '') {
        return;
    }
    $dir = dirname(ame_lab_update_stamp_path());
    if (!is_dir($dir)) {
        @mkdir($dir, 0750, true);
    }
    @file_put_contents(ame_lab_update_stamp_path(), json_encode([
        'version' => $version,
        'host' => function_exists('ame_request_host') ? ame_request_host() : '',
        'at' => gmdate('c'),
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX);
}

function ame_lab_read_update_stamp(): array
{
    $path = ame_lab_update_stamp_path();
    if (!is_file($path)) {
        return [];
    }
    $raw = json_decode((string)@file_get_contents($path), true);
    return is_array($raw) ? $raw : [];
}

function ame_subdomain_lab_status_payload(): array
{
    $stamp = ame_lab_read_update_stamp();
    $version = defined('AME_APP_VERSION') ? (string)AME_APP_VERSION : '';
    if ($version === '' && defined('AME_ASSET_VERSION')) {
        $version = (string)AME_ASSET_VERSION;
    }
    $verFile = dirname(__DIR__) . '/VERSION.txt';
    if (is_file($verFile)) {
        $fromFile = trim((string)@file_get_contents($verFile));
        if ($fromFile !== '') {
            $version = $fromFile;
        }
    }
    $lab = ame_update_is_lab_lane();
    return [
        'ok' => true,
        'lab' => $lab,
        'host' => function_exists('ame_request_host') ? ame_request_host() : '',
        'version' => $version,
        'stamp_version' => (string)($stamp['version'] ?? ''),
        'document_root' => (string)($_SERVER['DOCUMENT_ROOT'] ?? ''),
        'https' => function_exists('ame_is_https') && ame_is_https(),
        'session' => session_name(),
        'php' => PHP_VERSION,
    ];
}

function ame_subdomain_lab_primary_host(): string
{
    $hosts = ame_subdomain_lab_config()['hosts'] ?? [];
    $first = ame_subdomain_lab_normalize_host((string)($hosts[0] ?? ''));
    if ($first !== '') {
        return $first;
    }
    return 'test.mavo12.online';
}

function ame_subdomain_lab_fetch_remote_status(): array
{
    $cfg = ame_subdomain_lab_config();
    $host = ame_subdomain_lab_primary_host();
    $token = (string)($cfg['token'] ?? '');
    if ($host === '' || $token === '') {
        return [
            'ok' => false,
            'message' => 'লাইভে সাবডোমেইন হোস্ট ও টোকেন সেভ নেই। সেটিংস → সাবডোমেইন ল্যাব খুলুন।',
        ];
    }
    $url = 'https://' . $host . '/subdomain_test.php?format=json&k=' . rawurlencode($token);
    $body = '';
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        if ($ch !== false) {
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_CONNECTTIMEOUT => 6,
                CURLOPT_TIMEOUT => 10,
                CURLOPT_HTTPHEADER => ['Accept: application/json'],
            ]);
            $body = (string)curl_exec($ch);
            curl_close($ch);
        }
    } else {
        $ctx = stream_context_create([
            'http' => ['timeout' => 10, 'header' => "Accept: application/json\r\n"],
            'ssl' => ['verify_peer' => true, 'verify_peer_name' => true],
        ]);
        $body = (string)@file_get_contents($url, false, $ctx);
    }
    $json = json_decode($body, true);
    if (!is_array($json) || empty($json['ok'])) {
        return [
            'ok' => false,
            'message' => 'সাবডোমেইন প্রজেক্ট থেকে স্ট্যাটাস পড়া যায়নি। ' . $host . ' খুলে টোকেন মিলিয়ে নিন।',
            'url' => $url,
        ];
    }
    $json['ok'] = true;
    $json['url'] = $url;
    return $json;
}

function ame_lab_first_is_armed(): bool
{
    $cfg = ame_subdomain_lab_config();
    if (empty($cfg['lab_ready']) || (isset($cfg['require_lab_first']) && $cfg['require_lab_first'] === false)) {
        return false;
    }
    $hosts = (array)($cfg['hosts'] ?? []);
    $token = (string)($cfg['token'] ?? '');
    return $hosts !== [] && strlen($token) >= 16;
}

function ame_easy_update_require_lab_first(string $zipPath, array $post): array
{
    if (ame_update_is_lab_lane()) {
        return ['ok' => true, 'lane' => 'lab'];
    }
    if (!ame_lab_first_is_armed()) {
        return ['ok' => true, 'lane' => 'live', 'lab_missing' => true];
    }
    $cfg = ame_subdomain_lab_config();
    if (isset($cfg['require_lab_first']) && $cfg['require_lab_first'] === false) {
        return ['ok' => true, 'lane' => 'live', 'skipped' => true];
    }
    $force = trim((string)($post['force_live'] ?? ''));
    if ($force === 'লাইভ') {
        return ['ok' => true, 'lane' => 'live', 'forced' => true];
    }
    if (empty($post['lab_tested'])) {
        return [
            'ok' => false,
            'message' => 'আগে সাবডোমেইন প্রজেক্টে এই ZIP চালান। সব ঠিক থাকলে লাইভ সহজ আপডেটে টিক দিন।',
        ];
    }
    $zipVer = function_exists('ame_easy_update_peek_zip_version')
        ? ame_easy_update_peek_zip_version($zipPath)
        : null;
    $lab = ame_subdomain_lab_fetch_remote_status();
    if (empty($lab['ok'])) {
        return [
            'ok' => false,
            'message' => (string)($lab['message'] ?? 'সাবডোমেইন যাচাই হয়নি।'),
        ];
    }
    if (empty($lab['lab'])) {
        return [
            'ok' => false,
            'message' => 'লিস্টে যে হোস্ট আছে সেটি ল্যাব মোডে নেই। আলাদা সাবডোমেইন প্রজেক্ট দিন, লাইভ ডোমেন নয়।',
        ];
    }
    $labVer = trim((string)($lab['stamp_version'] ?? ''));
    if ($labVer === '') {
        $labVer = trim((string)($lab['version'] ?? ''));
    }
    if ($zipVer !== null && $labVer !== '' && version_compare($labVer, $zipVer, '<')) {
        return [
            'ok' => false,
            'message' => 'সাবডোমেইনে এখন v' . $labVer . ', এই ZIP v' . $zipVer . '। আগে সাবডোমেইনের সহজ আপডেটে এই ফাইল দিন, টেস্ট করুন, তারপর লাইভে আনুন।',
        ];
    }
    return ['ok' => true, 'lane' => 'live', 'lab_version' => $labVer, 'zip_version' => $zipVer];
}
