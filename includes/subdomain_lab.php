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
