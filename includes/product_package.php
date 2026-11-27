<?php
/**
 * Sellable complete project ZIP: full code + database table structure.
 * No live shop data, no .env, no customer photos.
 */

if (!function_exists('ame_zip_should_skip') && is_file(__DIR__ . '/pack_zip.php')) {
    require_once __DIR__ . '/pack_zip.php';
}

function ame_product_package_dir(): string
{
    $dir = dirname(__DIR__) . '/storage/product_packages';
    if (!is_dir($dir)) {
        @mkdir($dir, 0750, true);
    }
    $deny = $dir . '/.htaccess';
    if (!is_file($deny)) {
        @file_put_contents($deny, "Require all denied\n");
    }
    return $dir;
}

function ame_product_package_filename(): string
{
    $ver = defined('AME_APP_VERSION') ? AME_APP_VERSION : '10.98';
    return 'Aponshop_Complete_v' . preg_replace('/[^0-9.]+/', '', $ver) . '.zip';
}

function ame_product_schema_sql(?mysqli $db): string
{
    $head = "-- APONSHOP complete schema (tables only — no shop data)\n"
        . '-- Generated ' . gmdate('Y-m-d H:i:s') . " UTC\n"
        . "-- Import in phpMyAdmin on a NEW empty database, or skip this file and use /install.php\n"
        . "SET NAMES utf8mb4;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\nSET FOREIGN_KEY_CHECKS=0;\n\n";
    if (!($db instanceof mysqli)) {
        $fallback = dirname(__DIR__) . '/sql/aponshop_empty_tables.sql';
        return is_readable($fallback) ? (string) file_get_contents($fallback) : $head;
    }
    @$db->set_charset('utf8mb4');
    $tables = [];
    $views = [];
    $res = @$db->query('SHOW FULL TABLES');
    if ($res) {
        while ($row = $res->fetch_row()) {
            $name = (string) ($row[0] ?? '');
            $type = strtoupper((string) ($row[1] ?? 'BASE TABLE'));
            if ($name === '') {
                continue;
            }
            if ($type === 'VIEW') {
                $views[] = $name;
            } else {
                $tables[] = $name;
            }
        }
        $res->close();
    }
    $out = $head;
    foreach ($tables as $table) {
        $q = @$db->query('SHOW CREATE TABLE `' . $db->real_escape_string($table) . '`');
        if (!$q) {
            continue;
        }
        $row = $q->fetch_row();
        $q->close();
        $ddl = (string) ($row[1] ?? '');
        if ($ddl === '') {
            continue;
        }
        $ddl = preg_replace('/^CREATE TABLE /i', 'CREATE TABLE IF NOT EXISTS ', $ddl) ?? $ddl;
        $ddl = preg_replace('/AUTO_INCREMENT=\d+\s*/i', '', $ddl) ?? $ddl;
        $out .= $ddl . ";\n\n";
    }
    foreach ($views as $view) {
        $q = @$db->query('SHOW CREATE VIEW `' . $db->real_escape_string($view) . '`');
        if (!$q) {
            continue;
        }
        $row = $q->fetch_row();
        $q->close();
        $ddl = (string) ($row[1] ?? '');
        if ($ddl === '') {
            continue;
        }
        $ddl = preg_replace('/DEFINER=`[^`]+`@`[^`]+`\s*/', '', $ddl) ?? $ddl;
        $ddl = preg_replace('/^CREATE /i', 'CREATE OR REPLACE ', $ddl) ?? $ddl;
        $out .= $ddl . ";\n\n";
    }
    $out .= "SET FOREIGN_KEY_CHECKS=1;\n";
    return $out;
}

function ame_product_install_readme(string $ver): array
{
    $bn = "APONSHOP সম্পূর্ণ প্রজেক্ট v{$ver}\n\n"
        . "এই ZIP যেকোনো নতুন দোকানে বিক্রি ও ইনস্টল করা যায়। লাইভ দোকানের কাস্টমার/বিক্রয় ডাটা এতে নেই।\n\n"
        . "ইনস্টল:\n"
        . "1. হোস্টিং-এ খালি ডোমেইন নিন। ZIP এক্সট্রাক্ট করুন।\n"
        . "2. public_html ফোল্ডারের ভিতরের ফাইলগুলো ডোমেইনের public_html-এ দিন।\n"
        . "3. MySQL-এ খালি ডাটাবেজ তৈরি করুন।\n"
        . "4. ব্রাউজারে খুলুন: https://নতুন-ডোমেইন/install.php\n"
        . "   ডোমেইন, ডাটাবেজ নাম, ইউজার, পাসওয়ার্ড দিন। টেবিল নিজে তৈরি হবে।\n"
        . "5. চাইলে আগে phpMyAdmin-এ database/schema.sql ইমপোর্ট করুন, তারপর install.php।\n"
        . "6. লগইন: install পেজ যে অ্যাডমিন বসায়। প্রথম লগইনে পাসওয়ার্ড বদলান।\n"
        . "7. দোকানের নাম, লোগো, মোবাইল সেটিংস থেকে দিন।\n\n"
        . "এই প্যাকেজে .env নেই — নতুন দোকানের নিজের ডাটাবেজ লিখতে হবে।\n";
    $en = "APONSHOP complete project v{$ver}\n\n"
        . "Sell and install this ZIP on any new shop. Live customer and sales rows are not included.\n\n"
        . "Install:\n"
        . "1. Use an empty hosting domain. Extract the ZIP.\n"
        . "2. Upload the files inside public_html/ into the domain public_html.\n"
        . "3. Create an empty MySQL database.\n"
        . "4. Open https://new-domain/install.php and enter domain + database details. Tables are created.\n"
        . "5. Optional: import database/schema.sql in phpMyAdmin first, then run install.php.\n"
        . "6. Sign in with the admin created by install. Change the password immediately.\n"
        . "7. Set shop name, logo and phone in Settings.\n\n"
        . "This package has no .env — the new shop must enter its own database.\n";
    return ['bn' => $bn, 'en' => $en];
}

/**
 * @return array{ok:bool,path?:string,filename?:string,bytes?:int,tables?:int,message:string,reused?:bool}
 */
function ame_product_package_build(?mysqli $db, bool $force = false): array
{
    @set_time_limit(300);
    if (function_exists('ini_set')) {
        @ini_set('max_execution_time', '300');
        @ini_set('memory_limit', '512M');
    }
    if (!class_exists('ZipArchive')) {
        return ['ok' => false, 'message' => 'ZipArchive is not available on this server.'];
    }
    $dir = ame_product_package_dir();
    $filename = ame_product_package_filename();
    $dest = $dir . '/' . $filename;
    if (!$force && is_file($dest) && filesize($dest) > 500000 && (time() - (int) filemtime($dest)) < 1200) {
        return [
            'ok' => true,
            'path' => $dest,
            'filename' => $filename,
            'bytes' => (int) filesize($dest),
            'message' => 'Package is ready.',
            'reused' => true,
        ];
    }
    $webroot = dirname(__DIR__);
    $webrootReal = realpath($webroot);
    if ($webrootReal === false) {
        return ['ok' => false, 'message' => 'Project root was not found.'];
    }
    $schema = ame_product_schema_sql($db);
    $tableCount = preg_match_all('/CREATE TABLE/i', $schema);
    $ver = defined('AME_APP_VERSION') ? (string) AME_APP_VERSION : '';
    $readme = ame_product_install_readme($ver);
    $tmp = $dest . '.tmp.' . getmypid();
    $zip = new ZipArchive();
    if ($zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        return ['ok' => false, 'message' => 'Could not create the ZIP file.'];
    }
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($webrootReal, FilesystemIterator::SKIP_DOTS)
    );
    foreach ($iterator as $fileinfo) {
        /** @var SplFileInfo $fileinfo */
        if (!$fileinfo->isFile()) {
            continue;
        }
        $full = $fileinfo->getPathname();
        $rel = ltrim(str_replace('\\', '/', substr($full, strlen($webrootReal))), '/');
        if ($rel === '' || (function_exists('ame_zip_should_skip') && ame_zip_should_skip($rel))) {
            continue;
        }
        $zip->addFile($full, 'public_html/' . $rel);
    }
    $zip->addFromString('database/schema.sql', $schema);
    $zip->addFromString('public_html/sql/aponshop_empty_tables.sql', $schema);
    $zip->addFromString('public_html/database/schema.sql', $schema);
    $zip->addFromString('INSTALL.txt', $readme['en']);
    $zip->addFromString('INSTALL_BN.txt', $readme['bn']);
    $zip->addFromString('public_html/INSTALL.txt', $readme['en']);
    $zip->addFromString('public_html/INSTALL_BN.txt', $readme['bn']);
    $zip->close();
    if (!is_file($tmp) || filesize($tmp) < 1000) {
        @unlink($tmp);
        return ['ok' => false, 'message' => 'The ZIP was empty.'];
    }
    if (is_file($dest)) {
        @unlink($dest);
    }
    if (!@rename($tmp, $dest)) {
        @copy($tmp, $dest);
        @unlink($tmp);
    }
    return [
        'ok' => true,
        'path' => $dest,
        'filename' => $filename,
        'bytes' => (int) filesize($dest),
        'tables' => (int) $tableCount,
        'message' => 'Complete project package is ready.',
        'reused' => false,
    ];
}
