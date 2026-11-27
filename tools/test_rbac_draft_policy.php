<?php
declare(strict_types=1);

$root = dirname(__DIR__);
require_once $root . '/includes/helpers.php';
require_once $root . '/includes/permission_functions.php';
require_once $root . '/includes/sales/sale_draft.php';

$fail = static function (string $msg): void {
    fwrite(STDERR, "FAIL: {$msg}\n");
    exit(1);
};

if (ame_role_key('Cashier') !== 'cashier') {
    $fail('ame_role_key Cashier');
}
if (ame_role_key('Owner') !== 'admin') {
    $fail('ame_role_key Owner');
}
if (ame_role_key('ক্যাশিয়ার') !== 'cashier') {
    $fail('ame_role_key bn cashier');
}
if (!ame_role_is_full_access('admin') || !ame_role_is_full_access('proprietor')) {
    $fail('full access aliases');
}
if (ame_role_is_full_access('cashier') || ame_role_is_full_access('manager')) {
    $fail('staff must not be full access');
}

$defaults = ame_default_role_modules();
if (!in_array('m-sales', $defaults['cashier'], true) || !in_array('m-sales', $defaults['manager'], true)) {
    $fail('default sales modules');
}
if (in_array('m-settings', $defaults['cashier'] ?? [], true)) {
    $fail('cashier must not get settings by default');
}

$_SESSION = ['role' => 'viewer', 'user_id' => 4];
if (ame_draft_user_can_write(4, false)) {
    $fail('viewer must not write drafts');
}
$_SESSION['role'] = 'cashier';
if (!ame_draft_user_can_write(4, false)) {
    $fail('cashier must write drafts');
}
if (!ame_draft_user_can_write(9, true)) {
    $fail('admin must write drafts');
}

$src = (string)file_get_contents($root . '/modules/sales/draft_api.php');
if (!str_contains($src, "has_permission(\$db, 'm-sales')")) {
    $fail('draft_api sales permission');
}
if (str_contains($src, 'ame_party_balance_allow_write')) {
    $fail('draft_api must not arm party write');
}
if (!str_contains($src, '$customer_balance_after = $previous_balance')) {
    $fail('draft must not move customer balance');
}

$js = (string)file_get_contents($root . '/assets/js/pos-draft.js');
if (!str_contains($js, "Accept': 'application/json")) {
    $fail('pos-draft json accept');
}
if (!str_contains($js, 'window.ameSaveCurrentDraft')) {
    $fail('ameSaveCurrentDraft export');
}

echo "OK rbac draft policy\n";
