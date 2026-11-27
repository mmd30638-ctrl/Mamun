<?php
require_once '../../includes/config.php';
require_once '../../includes/hrm_functions.php';
require_once '../../includes/attendance_functions.php';
require_once '../../includes/staff_duty.php';
// এখন থেকে এই পেজ admin_only() দিয়ে নয়, config.php-এর ame_enforce_page_permission() → m-hrm গ্রানুলার পারমিশন দিয়ে সুরক্ষিত (মালিকের অনুরোধে — "কর্মী" পারমিশন থাকা অন্যান্য ইউজারও এই পুরো মডিউল ব্যবহার করতে পারবেন)।
ensure_hrm_schema($db);
if (function_exists('ame_staff_duty_schema')) {
    ame_staff_duty_schema($db);
}
include '../../partials/header.php';
?>
<link rel="stylesheet" href="/assets/css/emp-desk.css?v=<?php echo htmlspecialchars(AME_ASSET_VERSION, ENT_QUOTES, 'UTF-8'); ?>">
<style>
.ame-emp-list { padding: 8px 4px 28px; }
.ame-emp-filters { display:flex; gap:8px; flex-wrap:wrap; }
.ame-emp-card { overflow-x:auto; }
.ame-emp-table { width:100%; border-collapse:collapse; min-width:720px; }
.ame-emp-person { display:flex; gap:10px; align-items:center; }
.ame-emp-actions { display:flex; flex-wrap:wrap; gap:6px; justify-content:flex-end; }
@media (max-width:800px) { .ame-emp-filters { flex-direction:column; } }
</style>
<?php

$search = trim((string)($_GET['q'] ?? ''));
$dept_filter = (int)($_GET['dept'] ?? 0);
$status_filter = (string)($_GET['status'] ?? '');
$archive = isset($_GET['archive']);

$flash = (string) ($_SESSION['user_flash'] ?? '');
$flash_ok = !empty($_SESSION['user_flash_ok']);
unset($_SESSION['user_flash'], $_SESSION['user_flash_ok']);

$removed_n = function_exists('ame_hrm_removed_count') ? ame_hrm_removed_count($db) : 0;
$emps = function_exists('ame_hrm_list_employees')
    ? ame_hrm_list_employees($db, $search, $dept_filter, $status_filter, $archive)
    : [];
$emp_n = count($emps);

$departments = @$db->query("SELECT id, dept_name FROM departments WHERE status='active' ORDER BY dept_name ASC");
if (!$departments) {
    $departments = @$db->query('SELECT id, dept_name FROM departments ORDER BY dept_name ASC');
}
?>
<div class="ame-emp-list">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
        <h3 style="color: var(--dark-blue); margin:0;"><?php echo $archive ? '🗄️ সরানো কর্মী আর্কাইভ' : '👥 কর্মী তালিকা'; ?>
            <small style="color:#666; font-weight:700; font-size:13px;"> · <?php echo (int)$emp_n; ?> জন</small>
        </h3>
        <?php if (!$archive): ?>
        <div style="display:flex; gap:8px; flex-wrap:wrap; justify-content:flex-end;">
            <a href="index.php" class="btn-success" style="text-decoration:none; font-size:13px; background:#EFE6D4; color:#3D2A12; border:1px solid #D4C4A8;">ড্যাশবোর্ড</a>
            <a href="pay_salary.php" class="btn-success" style="text-decoration:none; font-size:13px; background:#EFE6D4; color:#3D2A12; border:1px solid #D4C4A8;">বেতন</a>
            <a href="work_ledger.php" class="btn-success" style="text-decoration:none; font-size:13px; background:#EFE6D4; color:#3D2A12; border:1px solid #D4C4A8;">কাজের হিসাব</a>
            <a href="advance.php" class="btn-success" style="text-decoration:none; font-size:13px; background:#EFE6D4; color:#3D2A12; border:1px solid #D4C4A8;">অগ্রিম</a>
            <a href="duty_report.php" class="btn-success" style="text-decoration:none; font-size:13px; background:#EFE6D4; color:#3D2A12; border:1px solid #D4C4A8;">ডিউটি রিপোর্ট</a>
            <a href="worker_share.php" class="btn-success" style="text-decoration:none; font-size:13px; background:#EFE6D4; color:#3D2A12; border:1px solid #D4C4A8;">সার্ভিস ভাগ</a>
            <a href="employee_add.php" class="btn-success" style="text-decoration:none; font-size:13px;">+ নতুন কর্মী</a>
        </div>
        <?php endif; ?>
    </div>

    <?php if ($flash !== ''): ?>
    <div style="padding:10px 14px; border-radius:10px; margin-bottom:12px; font-size:13.5px; font-weight:600; background:<?php echo $flash_ok ? '#e8f5e9' : '#ffebee'; ?>; color:<?php echo $flash_ok ? '#1b5e20' : '#c62828'; ?>;">
        <?php echo htmlspecialchars($flash, ENT_QUOTES, 'UTF-8'); ?>
    </div>
    <?php endif; ?>

    <p style="margin:0 0 12px;">
        <?php if ($archive): ?>
        <a href="employee_list.php" style="color:var(--dark-blue); font-weight:700; text-decoration:none;">⬅️ সক্রিয় কর্মী তালিকায় ফিরুন</a>
        <?php else: ?>
        <a href="employee_list.php?archive=1" style="color:#888; text-decoration:none; font-size:13px;">🗄️ সরানো কর্মী আর্কাইভ · <?php echo $removed_n; ?></a>
        <?php endif; ?>
    </p>

    <!-- সার্চ ও ফিল্টার -->
    <form method="GET" style="background:#fff; border-radius:12px; padding:12px; margin-bottom:12px; box-shadow:0 2px 8px rgba(0,0,0,0.06);">
        <?php if ($archive): ?><input type="hidden" name="archive" value="1"><?php endif; ?>
        <input type="text" name="q" placeholder="নাম, ফোন বা কর্মী ID দিয়ে খুঁজুন..." value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>"
               style="width:100%; box-sizing:border-box; padding:10px; border:1.5px solid #ddd; border-radius:8px; margin-bottom:8px;">

        <div class="ame-emp-filters">
            <select name="dept" style="flex:1; padding:10px; border:1.5px solid #ddd; border-radius:8px;">
                <option value="0">সব বিভাগ</option>
                <?php if ($departments): while ($d = $departments->fetch_assoc()): ?>
                    <option value="<?php echo (int)$d['id']; ?>" <?php echo ($dept_filter === (int)$d['id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars((string)($d['dept_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                <?php endwhile; endif; ?>
            </select>

            <select name="status" style="flex:1; padding:10px; border:1.5px solid #ddd; border-radius:8px;">
                <option value="">সব স্ট্যাটাস</option>
                <option value="active" <?php echo ($status_filter === 'active') ? 'selected' : ''; ?>>সক্রিয়</option>
                <option value="inactive" <?php echo ($status_filter === 'inactive') ? 'selected' : ''; ?>>নিষ্ক্রিয়</option>
            </select>

            <button type="submit" style="padding:10px 18px; background:#EFE6D4; color:#3D2A12; border:1px solid #D4C4A8; border-radius:8px; font-weight:700;">খুঁজুন</button>
        </div>
    </form>

    <div class="card ame-emp-card">
        <table class="ame-emp-table">
            <thead>
                <tr style="background:#EFE6D4; color:#3D2A12;">
                    <th style="padding:12px;">কর্মী</th>
                    <th style="padding:12px;">পদবী / বিভাগ</th>
                    <th style="padding:12px; text-align:right;">বেতন</th>
                    <th style="padding:12px; text-align:center;">স্ট্যাটাস</th>
                    <th style="padding:12px; text-align:center;">একশন</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($emp_n === 0): ?>
                    <tr><td colspan="5" style="padding:20px; text-align:center; color:#999;"><?php echo $archive ? 'সরানো কোনো কর্মী নেই।' : 'কোনো কর্মী পাওয়া যায়নি। বেতন বা POS-এ দেখা গেলে এই আপডেটের পর এখানে আসবে।'; ?></td></tr>
                <?php endif; ?>
                <?php foreach ($emps as $e):
                    $photo_url = !empty($e['photo'])
                        ? '/uploads/employees/' . rawurlencode($e['photo'])
                        : '/assets/img/user-placeholder.png';
                    $is_active = ($e['status'] ?? 'active') === 'active';
                ?>
                <tr style="border-bottom:1px solid #eee;">
                    <td style="padding:12px;">
                        <div class="ame-emp-person">
                            <img src="<?php echo htmlspecialchars($photo_url, ENT_QUOTES, 'UTF-8'); ?>" onerror="this.style.display='none'" style="width:38px; height:38px; border-radius:50%; object-fit:cover; background:#eee;">
                            <div>
                                <a href="employee_profile.php?id=<?php echo (int)$e['id']; ?>" style="text-decoration:none; color:#111;"><b><?php echo htmlspecialchars((string)($e['name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></b></a><br>
                                <small><?php echo htmlspecialchars((string)($e['phone'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></small><br>
                                <small style="color:#999;"><?php echo htmlspecialchars((string)($e['employee_code'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></small>
                                <?php if (trim((string)($e['login_name'] ?? '')) !== ''): ?>
                                <br><small style="color:#0b1e4d; font-weight:700;">ইউজার: <?php echo htmlspecialchars((string)$e['login_name'], ENT_QUOTES, 'UTF-8'); ?></small>
                                <?php endif; ?>
                            </div>
                        </div>
                    </td>
                    <td style="padding:12px;">
                        <?php echo htmlspecialchars((string)($e['designation'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>
                        <?php if (!empty($e['dept_name'])): ?>
                            <br><small style="color:#666;">🏢 <?php echo htmlspecialchars((string)$e['dept_name'], ENT_QUOTES, 'UTF-8'); ?></small>
                        <?php endif; ?>
                    </td>
                    <td style="padding:12px; text-align:right; font-weight:bold;">
                        <?php
                        echo function_exists('ame_staff_pay_list_html')
                            ? ame_staff_pay_list_html($e)
                            : (number_format((float)($e['salary'] ?? 0), 2));
                        ?>
                        <?php $held = round((float)($e['shop_deposit_balance'] ?? 0), 2); ?>
                        <?php if ($held > 0.009): ?>
                        <br><small style="font-weight:800; color:#0b1e4d;">জমা ৳<?php echo number_format($held, 2); ?></small>
                        <?php endif; ?>
                    </td>
                    <td style="padding:12px; text-align:center;">
                        <?php if ($archive): ?>
                        <span style="padding:3px 10px; border-radius:20px; font-size:11px; font-weight:700; background:#f1f1f1; color:#666;">সরানো হয়েছে</span>
                        <?php else: ?>
                        <form method="post" action="process_employee_status.php" data-confirm="স্ট্যাটাস পরিবর্তন করতে চান?" style="margin:0;">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="id" value="<?php echo (int)$e['id']; ?>">
                            <button type="submit" style="padding:3px 10px; border:0; border-radius:20px; font-size:11px; font-weight:700; cursor:pointer; background:<?php echo $is_active ? '#E8F5E9' : '#FFEBEE'; ?>; color:<?php echo $is_active ? '#1B5E20' : '#B71C1C'; ?>;">
                                <?php echo $is_active ? 'সক্রিয়' : 'নিষ্ক্রিয়'; ?>
                            </button>
                        </form>
                        <?php endif; ?>
                    </td>
                    <td class="ame-emp-actions-cell">
                        <div class="ame-emp-actions">
                        <?php if ($archive): ?>
                        <a href="employee_profile.php?id=<?php echo (int)$e['id']; ?>" style="color:#1565C0; text-decoration:none; border:1px solid; padding:3px 6px; border-radius:4px; font-size:11px;">প্রোফাইল</a>
                        <form method="post" action="process_employee_remove.php" data-confirm="এই কর্মীকে তালিকায় ফেরত আনবেন? আবার সক্রিয় কর্মী হিসেবে দেখা যাবে।

Restore this employee back to the active list?" style="display:inline;">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="id" value="<?php echo (int)$e['id']; ?>">
                            <input type="hidden" name="action" value="restore">
                            <button type="submit" style="color:#1B5E20; background:#E8F5E9; border:1px solid #1B5E20; padding:3px 6px; border-radius:4px; font-size:11px; cursor:pointer;">ফেরত আনুন</button>
                        </form>
                        <form method="post" action="process_employee_delete.php" data-ame-hard-delete="1" data-confirm-type="danger" data-confirm="এই কর্মী এবং তার ইউজার লগইন একদম মুছে যাবে। তালিকায় আর দেখাবে না। পুরনো ইনভয়েসের নাম থাকবে।

This worker and their login will be deleted completely. They will leave every list. Old invoices keep the name." style="display:inline;">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="id" value="<?php echo (int)$e['id']; ?>">
                            <input type="hidden" name="archive" value="1">
                            <input type="hidden" name="hard_delete" value="1">
                            <button type="submit" class="ame-hard-delete-btn" style="color:#fff; background:#B71C1C; border:0; padding:4px 8px; border-radius:4px; font-size:11px; font-weight:800; cursor:pointer;">একদম ডিলিট</button>
                        </form>
                        <?php else: ?>
                        <a href="employee_profile.php?id=<?php echo (int)$e['id']; ?>" style="color:#1565C0; text-decoration:none; border:1px solid; padding:3px 6px; border-radius:4px; font-size:11px;">প্রোফাইল</a>
                        <a href="/modules/settings/user_profile.php?emp=<?php echo (int)$e['id']; ?>" style="color:#0b1e4d; text-decoration:none; border:1px solid; padding:3px 6px; border-radius:4px; font-size:11px;">বেতন সিস্টেম</a>
                        <a href="employee_edit.php?id=<?php echo (int)$e['id']; ?>" style="color:#EF6C00; text-decoration:none; border:1px solid; padding:3px 6px; border-radius:4px; font-size:11px;">এডিট</a>
                        <a href="pay_salary.php?id=<?php echo (int)$e['id']; ?>" style="color:#fff; background:#15803d; text-decoration:none; border:0; padding:6px 10px; border-radius:6px; font-size:12px; font-weight:800;">বেতন সাবমিট</a>
                        <a href="shop_deposit.php?id=<?php echo (int)$e['id']; ?>" style="color:#0b1e4d; text-decoration:none; border:1px solid; padding:3px 6px; border-radius:4px; font-size:11px; font-weight:700;">দোকানে জমা</a>
                        <a href="advance.php" style="color:#c2410c; text-decoration:none; border:1px solid; padding:3px 6px; border-radius:4px; font-size:11px;">অগ্রিম</a>
                        <a href="worker_statement.php?id=<?php echo (int)$e['id']; ?>" style="color:#1565C0; text-decoration:none; border:1px solid; padding:3px 6px; border-radius:4px; font-size:11px;">হিসাব</a>
                        <form method="post" action="process_employee_remove.php" data-confirm="এই কর্মীকে তালিকা থেকে সরাতে চান? বেতন, অগ্রিম ও হিসাবের ইতিহাস অক্ষত থাকবে, শুধু তালিকা থেকে সরে যাবে।

Remove this employee from the list? Salary, advance and history stay — this does not delete records." style="display:inline;">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="id" value="<?php echo (int)$e['id']; ?>">
                            <input type="hidden" name="action" value="remove">
                            <button type="submit" style="color:#B71C1C; background:#FFEBEE; border:1px solid #B71C1C; padding:3px 6px; border-radius:4px; font-size:11px; cursor:pointer;">সরান</button>
                        </form>
                        <form method="post" action="process_employee_delete.php" data-ame-hard-delete="1" data-confirm-type="danger" data-confirm="এই কর্মী এবং তার ইউজার লগইন একদম মুছে যাবে। তালিকায় আর দেখাবে না। পুরনো ইনভয়েসের নাম থাকবে।

This worker and their login will be deleted completely. They will leave every list. Old invoices keep the name." style="display:inline;">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="id" value="<?php echo (int)$e['id']; ?>">
                            <input type="hidden" name="hard_delete" value="1">
                            <button type="submit" class="ame-hard-delete-btn" style="color:#fff; background:#B71C1C; border:0; padding:4px 8px; border-radius:4px; font-size:11px; font-weight:800; cursor:pointer;">একদম ডিলিট</button>
                        </form>
                        <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include '../../partials/footer.php'; ?>
