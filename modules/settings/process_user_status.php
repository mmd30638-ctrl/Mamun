<?php
require_once '../../includes/config.php';
require_once '../../includes/user_functions.php';
admin_only();
ensure_user_schema($db);
require_post();
csrf_verify();

$id = (int)($_POST['id'] ?? 0);
$empId = (int)($_POST['emp_id'] ?? 0);
$want = strtolower(trim((string)($_POST['status'] ?? '')));
$active = in_array($want, ['1', 'active', 'on'], true);
$back = 'users.php';
$filter = strtolower(trim((string)($_POST['back'] ?? '')));
if (in_array($filter, ['active', 'inactive', 'removed'], true)) {
    $back .= '?status=' . $filter;
}
$from = (string)($_POST['from'] ?? '');
if ($from === 'view' && $id > 0) {
    $back = 'user_view.php?id=' . $id;
}

$err = null;
if ($id > 0) {
    $err = ame_set_user_active($db, $id, $active);
    if ($err === null && is_file('../../includes/user_profile.php')) {
        require_once '../../includes/user_profile.php';
        if (function_exists('ame_profile_apply_status')) {
            $st = @$db->prepare('SELECT employee_id FROM users WHERE id = ? LIMIT 1');
            $linked = 0;
            if ($st) {
                $st->bind_param('i', $id);
                $st->execute();
                $linked = (int) ($st->get_result()->fetch_assoc()['employee_id'] ?? 0);
                $st->close();
            }
            if ($linked > 0) {
                ame_profile_apply_status($db, $id, $linked, $active);
            }
        }
    }
} elseif ($empId > 0 && is_file('../../includes/user_profile.php')) {
    require_once '../../includes/user_profile.php';
    $result = ame_profile_apply_status($db, 0, $empId, $active);
    $err = !empty($result['ok']) ? null : (string) ($result['error'] ?? 'স্ট্যাটাস বদলায়নি।');
} else {
    $err = 'সঠিক ইউজার নির্বাচন করুন।';
}
$_SESSION['user_flash'] = $err === null
    ? ($active
        ? 'ইউজার এখন এক্টিভ — লগইন করতে পারবে। / User is active — can sign in.'
        : 'ইউজার এখন ইনঅ্যাকটিভ — লগইন বন্ধ। / User is inactive — login off.')
    : $err;
$_SESSION['user_flash_ok'] = $err === null;

header('Location: ' . $back);
exit();
