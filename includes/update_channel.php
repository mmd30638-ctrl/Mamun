<?php
/**
 * Software update channel — latest package catalog (no database).
 */

function ame_update_github_owner(): string
{
    return 'mmd30638-ctrl';
}

function ame_update_github_repo(): string
{
    return 'Mamun';
}

function ame_update_github_ref(): string
{
    return 'cursor/sales-draft-rbac-5901';
}

function ame_update_site_root(): string
{
    return dirname(__DIR__);
}

function ame_update_catalog_path(): string
{
    return ame_update_site_root() . '/data/update_catalog.json';
}

function ame_update_github_raw_url(string $file): string
{
    $file = basename($file);
    if (preg_match('/^Aponshop_\d+\.\d+\.\d+_(PATCH|FULL_STACK|LIVE)\.zip$/i', $file) !== 1
        && $file !== 'Aponshop_POS_STACK_UPDATE.zip'
        && $file !== 'Aponshop.zip') {
        return '';
    }
    return 'https://raw.githubusercontent.com/'
        . ame_update_github_owner() . '/'
        . ame_update_github_repo() . '/'
        . ame_update_github_ref()
        . '/downloads/' . rawurlencode($file);
}

function ame_update_package_dirs(): array
{
    $root = ame_update_site_root();
    return [
        $root . '/downloads',
        $root . '/deliverables',
        $root . '/releases',
    ];
}

function ame_update_parse_zip_version(string $name): string
{
    if (preg_match('/Aponshop_(\d+\.\d+\.\d+)_/i', $name, $m)) {
        return $m[1];
    }
    return '';
}

function ame_update_read_catalog(): array
{
    $path = ame_update_catalog_path();
    if (!is_file($path)) {
        return [];
    }
    $raw = @file_get_contents($path);
    $json = is_string($raw) ? json_decode($raw, true) : null;
    return is_array($json) ? $json : [];
}

/**
 * @return list<array{version:string,file:string,path:?string,url:string,bytes:int,source:string}>
 */
function ame_update_list_packages(): array
{
    $byFile = [];
    foreach (ame_update_package_dirs() as $dir) {
        if (!is_dir($dir)) {
            continue;
        }
        foreach (glob($dir . '/Aponshop_*.zip') ?: [] as $path) {
            if (!is_file($path) || filesize($path) < 100) {
                continue;
            }
            $name = basename($path);
            $ver = ame_update_parse_zip_version($name);
            if ($ver === '') {
                continue;
            }
            if (!preg_match('/_(PATCH|FULL_STACK|LIVE)\.zip$/i', $name)) {
                continue;
            }
            $byFile[$name] = [
                'version' => $ver,
                'file' => $name,
                'path' => $path,
                'url' => ame_update_github_raw_url($name),
                'bytes' => (int) filesize($path),
                'source' => 'local',
            ];
        }
    }
    $catalog = ame_update_read_catalog();
    $packages = is_array($catalog['packages'] ?? null) ? $catalog['packages'] : [];
    foreach ($packages as $row) {
        if (!is_array($row)) {
            continue;
        }
        $name = basename((string) ($row['file'] ?? ''));
        $ver = trim((string) ($row['version'] ?? ame_update_parse_zip_version($name)));
        if ($name === '' || $ver === '') {
            continue;
        }
        $url = trim((string) ($row['github'] ?? $row['url'] ?? ''));
        if ($url === '' || !preg_match('#^https://#i', $url)) {
            $url = ame_update_github_raw_url($name);
        }
        if (isset($byFile[$name])) {
            if ($url !== '') {
                $byFile[$name]['url'] = $url;
            }
            continue;
        }
        $byFile[$name] = [
            'version' => $ver,
            'file' => $name,
            'path' => null,
            'url' => $url,
            'bytes' => (int) ($row['bytes'] ?? 0),
            'source' => 'channel',
        ];
    }
    $list = array_values($byFile);
    usort($list, static function ($a, $b) {
        $cmp = version_compare((string) $b['version'], (string) $a['version']);
        if ($cmp !== 0) {
            return $cmp;
        }
        return strcmp((string) $b['file'], (string) $a['file']);
    });
    return $list;
}

function ame_update_latest_package(): ?array
{
    $list = ame_update_list_packages();
    return $list[0] ?? null;
}

function ame_update_current_version(): string
{
    $file = ame_update_site_root() . '/VERSION.txt';
    if (is_file($file)) {
        $from = trim((string) @file_get_contents($file));
        if ($from !== '' && preg_match('/^[0-9]+(?:\.[0-9]+)*$/', $from)) {
            return $from;
        }
    }
    if (defined('AME_APP_VERSION')) {
        return (string) AME_APP_VERSION;
    }
    return '';
}

function ame_update_status(?array $latest = null, string $current = ''): string
{
    if ($current === '') {
        $current = ame_update_current_version();
    }
    if ($latest === null) {
        $latest = ame_update_latest_package();
    }
    $next = (string) ($latest['version'] ?? '');
    if ($current === '' || $next === '') {
        return 'unknown';
    }
    $cmp = version_compare($next, $current);
    if ($cmp > 0) {
        return 'available';
    }
    if ($cmp === 0) {
        return 'current';
    }
    return 'ahead';
}
