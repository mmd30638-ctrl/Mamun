<?php
require_once '../../includes/config.php';
require_once '../../includes/hrm_functions.php';
if (is_file('../../includes/staff_duty.php')) {
    require_once '../../includes/staff_duty.php';
}
if (is_file('../../includes/attendance_functions.php')) {
    require_once '../../includes/attendance_functions.php';
}
ensure_hrm_schema($db);

$can_advance = ame_hrm_can_advance($db);
$can_reverse = ame_hrm_is_admin();
$pay_err = trim((string)($_GET['err'] ?? ''));
$pay_ok = isset($_GET['ok']);
$id = (int)($_GET['id'] ?? 0);
$q = trim((string)($_GET['q'] ?? ''));
$month = trim((string)($_GET['month'] ?? date('Y-m')));
if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
    $month = date('Y-m');
}

$mode = strtolower(trim((string)($_GET['mode'] ?? 'percentage')));
if (!in_array($mode, ['percentage', 'daily', 'monthly'], true)) {
    $mode = 'percentage';
}
$pay_date = trim((string)($_GET['pay_date'] ?? date('Y-m-d')));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $pay_date)) {
    $pay_date = date('Y-m-d');
}
if (substr($pay_date, 0, 7) !== $month) {
    $month = substr($pay_date, 0, 7);
}

function ame_pay_photo(array $row): string
{
    if (!empty($row['photo'])) {
        return '/uploads/employees/' . rawurlencode((string)$row['photo']);
    }
    return '/assets/img/user-placeholder.png';
}

$accounts = [];
$accs = $db->query("SELECT id, account_name, balance FROM accounts WHERE status='active' ORDER BY id ASC");
if ($accs) {
    while ($a = $accs->fetch_assoc()) {
        $accounts[] = $a;
    }
}
$default_account = 0;
foreach ($accounts as $a) {
    $name = strtolower((string)$a['account_name']);
    if ($default_account === 0 || str_contains($name, 'cash') || str_contains($name, 'ক্যাশ') || str_contains($name, 'নগদ')) {
        $default_account = (int)$a['id'];
        if (str_contains($name, 'cash') || str_contains($name, 'ক্যাশ') || str_contains($name, 'নগদ')) {
            break;
        }
    }
}

$paid_by_emp = [];
$paid_stmt = $db->prepare("SELECT * FROM salaries WHERE (month_year = ? OR payment_date = ?) AND (status IS NULL OR status NOT IN ('reversed','cancelled'))");
if ($paid_stmt) {
    $paid_stmt->bind_param('ss', $month, $pay_date);
    $paid_stmt->execute();
    $paid_res = $paid_stmt->get_result();
    while ($row = $paid_res->fetch_assoc()) {
        $eid = (int)$row['employee_id'];
        if (!isset($paid_by_emp[$eid])) {
            $paid_by_emp[$eid] = [];
        }
        $paid_by_emp[$eid][] = $row;
    }
    $paid_stmt->close();
}

$commission_map = [];
$comm_res = @$db->query("SELECT employee_id, COALESCE(SUM(commission_amount), 0) AS t FROM service_commissions WHERE status = 'pending' GROUP BY employee_id");
if ($comm_res) {
    while ($row = $comm_res->fetch_assoc()) {
        $commission_map[(int)$row['employee_id']] = (float)$row['t'];
    }
}

include '../../partials/header.php';
$mode_q = 'q=' . urlencode($q) . '&month=' . urlencode($month) . '&pay_date=' . urlencode($pay_date);
?>
<link rel="stylesheet" href="/assets/css/salary-pay.css?v=<?php echo htmlspecialchars(AME_ASSET_VERSION, ENT_QUOTES, 'UTF-8'); ?>">
<script>document.body.classList.add('ame-salary-pay-page');</script>
<style>
.sp { width:100%; max-width:none; padding:12px 12px 24px; box-sizing:border-box; }
.sp-head { display:flex; justify-content:space-between; gap:12px; align-items:flex-end; flex-wrap:wrap; margin-bottom:12px; }
.sp-head h1 { margin:0; font-size:22px; color:#0b1e4d; }
.sp-head p { margin:4px 0 0; color:#64748b; font-size:13px; }
.sp-nav { display:flex; gap:8px; flex-wrap:wrap; }
.sp-nav a { background:#EFE6D4; color:#3D2A12; text-decoration:none; padding:8px 12px; border-radius:8px; font-size:13px; font-weight:700; border:1px solid #D4C4A8; }
.sp-modes { display:grid; grid-template-columns:1fr 1fr 1fr; gap:10px; margin-bottom:12px; }
.sp-mode {
  display:flex; align-items:center; gap:12px; text-decoration:none;
  border:2px solid #dbe4f0; border-radius:18px; padding:14px 16px; background:#fff; color:#0f172a;
}
.sp-mode b { display:block; font-size:16px; }
.sp-mode small { color:#64748b; }
.sp-mode-ico {
  width:52px; height:52px; border-radius:16px; display:flex; align-items:center; justify-content:center;
  font-size:22px; font-weight:800; background:#eef2ff; color:#1d4ed8; flex-shrink:0;
}
.sp-mode.daily .sp-mode-ico { background:#ecfdf5; color:#047857; }
.sp-mode.on { border-color:#D4C4A8; background:#EFE6D4; color:#3D2A12; box-shadow:none; }
.sp-mode.on small { color:#cbd5e1; }
.sp-mode.on .sp-mode-ico { background:#fff; }
.sp-filters { display:grid; grid-template-columns:1.2fr .7fr .7fr auto; gap:8px; background:#fff; border:1px solid #e2e8f0; border-radius:14px; padding:12px; margin-bottom:12px; }
.sp-daynav { display:flex; gap:8px; flex-wrap:wrap; margin:0 0 12px; }
.sp-daynav a { display:inline-flex; align-items:center; min-height:36px; padding:6px 12px; border-radius:999px; border:1px solid #cbd5e1; background:#fff; color:#1e3a8a; text-decoration:none; font-size:13px; font-weight:800; }
.sp-daynav a.on { background:#1e3a8a; color:#fff; border-color:#1e3a8a; }
.sp-filters label { display:block; font-size:11px; font-weight:700; color:#475569; margin-bottom:4px; }
.sp-filters input, .sp-field input, .sp-field select, .sp-field textarea, .sp-payform select, .sp-payform input[type=number] { width:100%; box-sizing:border-box; border:1px solid #dbe4f0; border-radius:10px; padding:10px; font-size:14px; background:#fff; }
.sp-go { border:1px solid #D4C4A8; border-radius:10px; padding:12px 16px; font-weight:800; cursor:pointer; background:#EFE6D4; color:#3D2A12; align-self:end; }
.sp-sheet { display:grid; gap:10px; }
.sp-row { display:grid; grid-template-columns:1fr 190px 220px; gap:12px; align-items:start; background:#fff; border:1px solid #e2e8f0; border-radius:16px; padding:12px; }
.sp-who { display:flex; gap:10px; align-items:center; min-width:0; }
.sp-who img { width:48px; height:48px; border-radius:12px; object-fit:cover; background:#e2e8f0; }
.sp-who b { display:block; color:#0f172a; }
.sp-who small { color:#64748b; }
.sp-houses { display:block; margin-top:6px; color:#334155; font-size:12px; }
.sp-money { text-align:right; }
.sp-money strong { display:block; font-size:18px; color:#0b1e4d; }
.sp-payform { display:grid; gap:8px; }
.sp-badge { display:inline-block; padding:4px 10px; border-radius:999px; font-size:12px; font-weight:800; }
.sp-paid { background:#dcfce7; color:#166534; }
.sp-unpaid { background:#fee2e2; color:#991b1b; }
.sp-card { background:#fff; border:1px solid #e2e8f0; border-radius:16px; padding:14px; }
.sp-card h2 { margin:0 0 10px; font-size:16px; color:#0b1e4d; }
.sp-grid { display:grid; grid-template-columns:1.2fr .8fr; gap:12px; }
.sp-meta { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:8px; margin-top:12px; }
.sp-meta div, .sp-line { background:#f8fafc; border-radius:10px; padding:8px 10px; }
.sp-meta small { display:block; color:#64748b; font-size:11px; }
.sp-net { margin:12px 0; background:#EFE6D4; color:#3D2A12; border:1px solid #D4C4A8; border-radius:14px; padding:14px; }
.sp-net small { color:#cbd5e1; }
.sp-net strong { display:block; font-size:28px; }
.sp-field { margin-bottom:10px; }
.sp-field label { display:block; font-size:12px; font-weight:700; color:#334155; margin-bottom:4px; }
.sp-extra { margin-top:8px; background:#f8fafc; border-radius:12px; padding:10px; }
.sp-ghost { display:inline-block; background:#e2e8f0; color:#0f172a; text-decoration:none; border:0; border-radius:10px; padding:12px 14px; font-weight:800; }
.sp-table { width:100%; border-collapse:collapse; font-size:13px; }
.sp-table th, .sp-table td { text-align:left; padding:8px; border-bottom:1px solid #e2e8f0; }
.sp-kpi { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:8px; margin-bottom:12px; }
.sp-kpi small { display:block; color:#64748b; font-size:11px; }
.sp-adv { background:#fff7ed; border:1px solid #fdba74; border-radius:12px; padding:8px 10px; font-size:12px; }
.sp-adv label { display:flex; gap:8px; align-items:center; font-weight:800; color:#9a3412; }
@media (max-width:900px) {
  .sp-filters, .sp-grid, .sp-row, .sp-meta, .sp-kpi, .sp-modes { grid-template-columns:1fr; }
  .sp-money { text-align:left; }
}
</style>
<div class="sp">
    <div class="sp-head">
        <div>
            <h1>বেতন প্রদান</h1>
            <p>তারিখ বেছে সেই দিনের বেতন দেখুন ও দিন। পার্সেন্ট = ওই দিনের কাজের বিল × শতাংশ। নির্ধারিত দৈনিক = ওই তারিখের হার। কাজের স্টেটমেন্ট প্রতি কর্মীর কার্ডে।</p>
        </div>
        <div class="sp-nav">
            <a href="work_ledger.php?month=<?php echo urlencode($month); ?>">কাজের হিসাব</a>
            <a href="advance.php">অগ্রিম</a>
            <a href="employee_list.php">কর্মী তালিকা</a>
        </div>
    </div>
    <div class="sp-modes">
        <a class="sp-mode<?php echo $mode === 'percentage' ? ' on' : ''; ?>" href="pay_salary.php?mode=percentage&amp;<?php echo htmlspecialchars($mode_q, ENT_QUOTES, 'UTF-8'); ?>">
            <span class="sp-mode-ico">%</span>
            <span><b>পার্সেন্ট বেতন</b><small>প্রোফাইলের % × কাজের বিল</small></span>
        </a>
        <a class="sp-mode daily<?php echo $mode === 'daily' ? ' on' : ''; ?>" href="pay_salary.php?mode=daily&amp;<?php echo htmlspecialchars($mode_q, ENT_QUOTES, 'UTF-8'); ?>">
            <span class="sp-mode-ico">৳</span>
            <span><b>দৈনিক বেতন</b><small>আজকের হার — উপস্থিতি থাকলে</small></span>
        </a>
        <a class="sp-mode<?php echo $mode === 'monthly' ? ' on' : ''; ?>" href="pay_salary.php?mode=monthly&amp;<?php echo htmlspecialchars($mode_q, ENT_QUOTES, 'UTF-8'); ?>">
            <span class="sp-mode-ico">ম</span>
            <span><b>মাসিক বেতন</b><small>প্রোফাইলের নির্ধারিত মাসিক হার</small></span>
        </a>
    </div>
    <form class="sp-filters" method="get">
        <input type="hidden" name="mode" value="<?php echo htmlspecialchars($mode, ENT_QUOTES, 'UTF-8'); ?>">
        <div><label>কর্মী / মোবাইল</label><input type="search" name="q" value="<?php echo htmlspecialchars($q, ENT_QUOTES, 'UTF-8'); ?>" placeholder="নাম, মোবাইল বা কোড"></div>
        <div><label>মাস</label><input type="month" name="month" value="<?php echo htmlspecialchars($month, ENT_QUOTES, 'UTF-8'); ?>"></div>
        <div><label>দৈনিক তারিখ</label><input type="date" name="pay_date" value="<?php echo htmlspecialchars($pay_date, ENT_QUOTES, 'UTF-8'); ?>"></div>
        <div><button class="sp-go" type="submit">খুঁজুন</button></div>
        <?php if ($id > 0): ?><input type="hidden" name="id" value="<?php echo $id; ?>"><?php endif; ?>
    </form>
    <div class="sp-daynav">
        <?php
        $spToday = date('Y-m-d');
        $spYest = date('Y-m-d', strtotime('-1 day'));
        $spChip = static function (string $d) use ($q, $mode, $id): string {
            return 'pay_salary.php?' . http_build_query(array_filter([
                'mode' => $mode,
                'q' => $q !== '' ? $q : null,
                'month' => substr($d, 0, 7),
                'pay_date' => $d,
                'id' => $id > 0 ? $id : null,
            ]));
        };
        ?>
        <a class="<?php echo $pay_date === $spToday ? 'on' : ''; ?>" href="<?php echo htmlspecialchars($spChip($spToday), ENT_QUOTES, 'UTF-8'); ?>">আজ</a>
        <a class="<?php echo $pay_date === $spYest ? 'on' : ''; ?>" href="<?php echo htmlspecialchars($spChip($spYest), ENT_QUOTES, 'UTF-8'); ?>">গতকাল</a>
    </div>
<?php if (!empty($_GET['err'])): ?>
    <div class="sp-card" style="margin-bottom:12px;border-color:#fecaca;background:#fef2f2;color:#991b1b;font-weight:700;">
        <?php echo htmlspecialchars((string)$_GET['err'], ENT_QUOTES, 'UTF-8'); ?>
    </div>
<?php endif; ?>
<?php
if ($id <= 0) {
    $sql = "SELECT e.* FROM employees e WHERE e.status = 'active' AND e.removed_at IS NULL";
    $types = '';
    $params = [];
    if ($q !== '') {
        $sql .= " AND (e.name LIKE ? OR e.phone LIKE ? OR e.employee_code LIKE ?)";
        $like = '%' . $q . '%';
        $types .= 'sss';
        array_push($params, $like, $like, $like);
    }
    $sql .= " ORDER BY e.name ASC LIMIT 120";
    $stmt = $db->prepare($sql);
    if ($stmt && $types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    if ($stmt) {
        $stmt->execute();
        $list = $stmt->get_result();
    } else {
        $list = false;
    }
    $rows = [];
    $due_n = 0;
    $paid_n = 0;
    $due_taka = 0.0;
    $paid_taka = 0.0;
    if ($list) {
        while ($w = $list->fetch_assoc()) {
            $wid = (int)$w['id'];
            $wmode = ame_staff_pay_mode($w);
            if ($wmode !== $mode) {
                continue;
            }
            $advance = $can_advance ? (float)($w['advance_balance'] ?? 0) : 0.0;
            $days = ame_staff_present_days($db, $wid, $month);
            $jobs = ame_staff_month_jobs($db, $wid, $month, $pay_date);
            $day_pending = 0.0;
            foreach (($jobs['jobs'] ?? []) as $jobLine) {
                $st = strtolower(trim((string)($jobLine['status'] ?? 'pending')));
                if (!in_array($st, ['paid', 'reversed', 'cancelled'], true)) {
                    $day_pending += (float)($jobLine['share'] ?? 0);
                }
            }
            $commission = $day_pending > 0.009 ? $day_pending : (float)($jobs['share_total'] ?? 0);
            if ($wmode === 'daily') {
                $today_on = 0;
                if (function_exists('ame_staff_is_duty_active') && $pay_date === date('Y-m-d') && ame_staff_is_duty_active($db, $wid)) {
                    $today_on = 1;
                } elseif (function_exists('get_attendance_row')) {
                    $att = get_attendance_row($db, $wid, $pay_date);
                    $today_on = ($att && in_array((string)($att['status'] ?? ''), ['Present', 'Late'], true)) ? 1 : 0;
                }
                $base = round((float)$w['salary'] * $today_on, 2);
                $net = max(0, $base);
                $days = $today_on;
            } elseif ($wmode === 'monthly') {
                $base = round((float)$w['salary'], 2);
                $net = max(0, $base);
            } else {
                $base = 0.0;
                $net = max(0, $day_pending);
            }
            $paid = function_exists('ame_staff_paid_salary_row')
                ? ame_staff_paid_salary_row($paid_by_emp, $wid, $wmode, $month, $pay_date)
                : null;
            if ($paid) {
                $paid_n++;
                $paid_taka += (float)$paid['amount'];
            } else {
                $due_n++;
                $due_taka += $net;
            }
            $rows[] = [$w, $wid, $wmode, $base, $commission, $advance, $net, $paid, $days, $jobs];
        }
    }
    echo '<div class="sp-card sp-kpi">';
    echo '<div><small>তারিখ</small><b style="display:block">' . htmlspecialchars(date('d/m/Y', strtotime($pay_date)), ENT_QUOTES, 'UTF-8') . '</b></div>';
    echo '<div><small>এই মোডে বাকি</small><b style="display:block">' . $due_n . ' জন · ৳ ' . number_format($due_taka, 0) . '</b></div>';
    echo '<div><small>দেওয়া</small><b style="display:block">' . $paid_n . ' জন · ৳ ' . number_format($paid_taka, 0) . '</b></div>';
    echo '<div><small>কর্মী</small><b style="display:block">' . count($rows) . '</b></div>';
    echo '</div>';
    echo '<div class="sp-sheet">';
    if (!$rows) {
        echo '<div class="sp-card">এই মোডে কর্মী পাওয়া যায়নি। পার্সেন্ট, দৈনিক বা মাসিক আইকন বদলে দেখুন।</div>';
    } else {
        foreach ($rows as [$w, $wid, $wmode, $base, $commission, $advance, $net, $paid, $days, $jobs]) {
            $houses = array_slice($jobs['house_names'] ?? [], 0, 3);
            echo '<article class="sp-row">';
            echo '<div class="sp-who">';
            echo '<img src="' . htmlspecialchars(ame_pay_photo($w), ENT_QUOTES, 'UTF-8') . '" alt="" width="48" height="48" onerror="this.style.display=\'none\'">';
            echo '<div><b>' . htmlspecialchars((string)$w['name'], ENT_QUOTES, 'UTF-8') . '</b>';
            echo '<small>' . htmlspecialchars(trim(($w['employee_code'] ?? '') . ' · ' . ($w['designation'] ?? ''), ' ·'), ENT_QUOTES, 'UTF-8') . '</small><br>';
            echo '<span class="sp-badge ' . ($paid ? 'sp-paid' : 'sp-unpaid') . '">' . ($paid ? 'এই তারিখে দেওয়া হয়েছে' : 'বাকি') . '</span>';
            if ($wmode === 'percentage') {
                echo '<span class="sp-houses">আজকের বিল ৳ ' . number_format((float)($jobs['work_total'] ?? 0), 2);
                echo ' · ভাগ ' . rtrim(rtrim(number_format((float)($w['service_share_percent'] ?? 50), 2), '0'), '.') . '%';
                echo ' · পাওনা ৳ ' . number_format($net, 2);
                echo $houses ? ' · ' . htmlspecialchars(implode(', ', $houses), ENT_QUOTES, 'UTF-8') : '';
                echo '</span>';
            } elseif ($wmode === 'monthly') {
                echo '<span class="sp-houses">মাসিক ৳ ' . number_format((float)$w['salary'], 2);
                echo $houses ? ' · ' . htmlspecialchars(implode(', ', $houses), ENT_QUOTES, 'UTF-8') : '';
                echo '</span>';
            } else {
                echo '<span class="sp-houses">দৈনিক ৳ ' . number_format((float)$w['salary'], 2) . ' × ' . (int)$days . ' দিন (' . htmlspecialchars($pay_date, ENT_QUOTES, 'UTF-8') . ')';
                echo $houses ? ' · ' . htmlspecialchars(implode(', ', $houses), ENT_QUOTES, 'UTF-8') : '';
                echo '</span>';
            }
            echo '</div></div>';
            echo '<div class="sp-money"><small>হাতে পাবে</small><strong>৳ ' . number_format($net, 2) . '</strong>';
            if ($advance > 0.009) {
                echo '<small>অগ্রিম বাকি ৳ ' . number_format($advance, 2) . ' — এখন কাটবে না</small>';
            }
            echo '</div>';
            if ($paid) {
                echo '<div><a class="sp-submit" href="salary_receipt.php?id=' . (int)$paid['id'] . '">রিসিট দেখুন</a>';
                echo '<a class="sp-ghost" href="worker_statement.php?id=' . $wid . '&month=' . htmlspecialchars($month, ENT_QUOTES, 'UTF-8') . '&day=' . htmlspecialchars($pay_date, ENT_QUOTES, 'UTF-8') . '">কাজের স্টেটমেন্ট</a>';
                echo '<a class="sp-ghost" href="pay_salary.php?id=' . $wid . '&mode=' . htmlspecialchars($wmode, ENT_QUOTES, 'UTF-8') . '&month=' . htmlspecialchars($month, ENT_QUOTES, 'UTF-8') . '&pay_date=' . htmlspecialchars($pay_date, ENT_QUOTES, 'UTF-8') . '">বিস্তারিত</a></div>';
            } else {
                echo '<form class="sp-payform" action="process_salary.php" method="post" onsubmit="return confirm(\'৳ ' . number_format($net, 2) . ' বেতন সাবমিট করবেন?\');">';
                echo '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
                echo '<input type="hidden" name="classic_month" value="' . ($wmode === 'monthly' ? '1' : '0') . '">';
                echo '<input type="hidden" name="pay_scope" value="' . ($wmode === 'monthly' ? 'all' : 'today') . '">';
                echo '<input type="hidden" name="mode" value="' . htmlspecialchars($wmode, ENT_QUOTES, 'UTF-8') . '">';
                echo '<input type="hidden" name="employee_id" value="' . $wid . '">';
                echo '<input type="hidden" name="month_year" value="' . htmlspecialchars($month, ENT_QUOTES, 'UTF-8') . '">';
                echo '<input type="hidden" name="pay_date" value="' . htmlspecialchars($pay_date, ENT_QUOTES, 'UTF-8') . '">';
                echo '<input type="hidden" name="payment_method" value="cash">';
                if ($wmode === 'daily') {
                    echo '<input type="hidden" name="days" value="1">';
                }
                if ($can_advance && $advance > 0.009) {
                    echo '<div class="sp-adv"><label><input type="checkbox" name="deduct_advance" value="1"> এখন অগ্রিম কাটব</label>';
                    echo '<input type="number" name="advance_cut_amount" step="0.01" min="0" max="' . htmlspecialchars((string)$advance, ENT_QUOTES, 'UTF-8') . '" value="' . htmlspecialchars((string)$advance, ENT_QUOTES, 'UTF-8') . '" placeholder="কাটার টাকা"></div>';
                }
                echo '<label>অ্যাকাউন্ট</label>';
                echo '<select name="account_id" required>';
                if (!$accounts) {
                    echo '<option value="">আগে অ্যাকাউন্ট খুলুন</option>';
                }
                foreach ($accounts as $a) {
                    $sel = ((int)$a['id'] === $default_account) ? ' selected' : '';
                    echo '<option value="' . (int)$a['id'] . '"' . $sel . '>' . htmlspecialchars((string)$a['account_name'], ENT_QUOTES, 'UTF-8') . '</option>';
                }
                echo '</select>';
                echo '<button class="sp-submit" type="submit"' . ($accounts ? '' : ' disabled') . '>বেতন সাবমিট</button>';
                echo '<a class="sp-ghost" href="worker_statement.php?id=' . $wid . '&month=' . htmlspecialchars($month, ENT_QUOTES, 'UTF-8') . '&day=' . htmlspecialchars($pay_date, ENT_QUOTES, 'UTF-8') . '">কাজের স্টেটমেন্ট</a>';
                echo '<a class="sp-ghost" href="pay_salary.php?id=' . $wid . '&mode=' . htmlspecialchars($wmode, ENT_QUOTES, 'UTF-8') . '&month=' . htmlspecialchars($month, ENT_QUOTES, 'UTF-8') . '&pay_date=' . htmlspecialchars($pay_date, ENT_QUOTES, 'UTF-8') . '">বোনাস / কর্তন</a>';
                echo '</form>';
            }
            echo '</article>';
        }
    }
    echo '</div></div>';
    include '../../partials/footer.php';
    exit;
}

$stmt = $db->prepare('SELECT * FROM employees WHERE id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$e = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$e) {
    echo '<p>কর্মী পাওয়া যায়নি।</p></div>';
    include '../../partials/footer.php';
    exit;
}

$emp_mode = ame_staff_pay_mode($e);
$pending_commission = get_pending_commission($db, $id);
$advance_due = ame_employee_advance_balance($db, $id);
$days = ame_staff_present_days($db, $id, $month);
$today_on = 0;
if ($emp_mode === 'daily') {
    if (function_exists('ame_staff_is_duty_active') && $pay_date === date('Y-m-d') && ame_staff_is_duty_active($db, $id)) {
        $today_on = 1;
    } elseif (function_exists('get_attendance_row')) {
        $att = get_attendance_row($db, $id, $pay_date);
        $today_on = ($att && in_array((string)($att['status'] ?? ''), ['Present', 'Late'], true)) ? 1 : 0;
    }
    $days = $today_on;
}
$jobs = ame_staff_month_jobs($db, $id, $month, $pay_date);
$day_pending = 0.0;
foreach (($jobs['jobs'] ?? []) as $jobLine) {
    $st = strtolower(trim((string)($jobLine['status'] ?? 'pending')));
    if (!in_array($st, ['paid', 'reversed', 'cancelled'], true)) {
        $day_pending += (float)($jobLine['share'] ?? 0);
    }
}
$base = $emp_mode === 'daily'
    ? round((float)$e['salary'] * $days, 2)
    : ($emp_mode === 'monthly' ? round((float)$e['salary'], 2) : 0.0);
$hist = $db->prepare('SELECT * FROM salaries WHERE employee_id = ? ORDER BY id DESC LIMIT 24');
$hist->bind_param('i', $id);
$hist->execute();
$history = $hist->get_result();
$paid_row = function_exists('ame_staff_paid_salary_row')
    ? ame_staff_paid_salary_row($paid_by_emp, $id, $emp_mode, $month, $pay_date)
    : null;
$status = $paid_row ? 'paid' : 'unpaid';
$net_preview = ($emp_mode === 'daily' || $emp_mode === 'monthly') ? $base : $day_pending;
?>
    <div class="sp-grid">
        <div>
            <div class="sp-card">
                <h2>কর্মী</h2>
                <div class="sp-who">
                    <img src="<?php echo htmlspecialchars(ame_pay_photo($e), ENT_QUOTES, 'UTF-8'); ?>" alt="" onerror="this.style.display='none'">
                    <div>
                        <b><?php echo htmlspecialchars($e['name'], ENT_QUOTES, 'UTF-8'); ?></b>
                        <div><?php echo htmlspecialchars(($e['employee_code'] ?? '') . ' · ' . ($e['phone'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></div>
                        <span class="sp-badge <?php echo $status === 'paid' ? 'sp-paid' : 'sp-unpaid'; ?>"><?php echo $status === 'paid' ? ($emp_mode === 'daily' ? 'আজ দেওয়া হয়েছে' : 'এই মাসে দেওয়া হয়েছে') : 'বাকি'; ?></span>
                        <span class="sp-badge" style="background:#e0e7ff;color:#1e3a8a;"><?php echo htmlspecialchars(ame_staff_pay_label($emp_mode), ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>
                </div>
                <div class="sp-meta">
                    <div><small>পদবি</small><b><?php echo htmlspecialchars((string)($e['designation'] ?? '—'), ENT_QUOTES, 'UTF-8'); ?></b></div>
                    <div><small><?php echo $emp_mode === 'daily' ? 'দৈনিক হার' : ($emp_mode === 'monthly' ? 'মাসিক হার' : 'সার্ভিস ভাগ'); ?></small>
                        <b><?php echo ($emp_mode === 'daily' || $emp_mode === 'monthly')
                            ? ('৳ ' . number_format((float)$e['salary'], 2))
                            : (rtrim(rtrim(number_format((float)($e['service_share_percent'] ?? 50), 2), '0'), '.') . '%'); ?></b></div>
                    <div><small>আগের অগ্রিম</small><b>৳ <?php echo number_format($advance_due, 2); ?></b></div>
                </div>
                <?php if (!empty($jobs['jobs'])): ?>
                <p class="sp-houses">এই তারিখের কাজ ৳ <?php echo number_format((float)$jobs['work_total'], 2); ?>
                    · গাড়ি: <?php echo htmlspecialchars(implode(', ', array_slice($jobs['house_names'], 0, 6)), ENT_QUOTES, 'UTF-8'); ?>
                    · <a href="worker_statement.php?id=<?php echo (int)$id; ?>&amp;month=<?php echo urlencode($month); ?>&amp;day=<?php echo urlencode($pay_date); ?>">কাজের স্টেটমেন্ট</a>
                    · <a href="work_ledger.php?month=<?php echo urlencode($month); ?>&amp;id=<?php echo (int)$id; ?>&amp;day=<?php echo urlencode($pay_date); ?>">কাজের হিসাব</a></p>
                <?php endif; ?>
            </div>
            <form id="spForm" class="sp-card" style="margin-top:12px;" action="process_salary.php" method="post" onsubmit="return confirm('বেতন সাবমিট করবেন?');">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="classic_month" value="<?php echo $emp_mode === 'monthly' ? '1' : '0'; ?>">
                <input type="hidden" name="pay_scope" value="<?php echo $emp_mode === 'monthly' ? 'all' : 'today'; ?>">
                <input type="hidden" name="mode" value="<?php echo htmlspecialchars($emp_mode, ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="pay_date" value="<?php echo htmlspecialchars($pay_date, ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="employee_id" value="<?php echo (int)$id; ?>">
                <input type="hidden" name="month_year" value="<?php echo htmlspecialchars($month, ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="payment_method" value="cash">
                <h2>বেতন সাবমিট</h2>
                <div class="sp-net"><small>NET PAYABLE · <?php echo htmlspecialchars(date('d/m/Y', strtotime($pay_date)), ENT_QUOTES, 'UTF-8'); ?></small><strong id="netOut">৳ <?php echo number_format($net_preview, 2); ?></strong></div>
                <?php if ($paid_row): ?>
                    <p><?php echo $emp_mode === 'daily' ? 'এই তারিখে' : 'এই মাসে'; ?> দেওয়া হয়েছে ৳ <?php echo number_format((float)$paid_row['amount'], 2); ?>। আবার সাবমিট করা যাবে না।</p>
                    <a class="sp-submit" href="salary_receipt.php?id=<?php echo (int)$paid_row['id']; ?>">রিসিট দেখুন</a>
                    <?php if ($can_reverse): ?>
                    <button class="sp-ghost" formaction="process_salary_reverse.php" formmethod="post" name="salary_id" value="<?php echo (int)$paid_row['id']; ?>">রিভার্স</button>
                    <?php endif; ?>
                <?php else: ?>
                    <?php if ($emp_mode === 'daily'): ?>
                    <input type="hidden" name="days" id="daysIn" value="<?php echo (int)$days; ?>">
                    <?php endif; ?>
                    <div class="sp-field">
                        <label>কোন অ্যাকাউন্ট থেকে যাবে</label>
                        <select name="account_id" required>
                            <?php if (!$accounts): ?>
                                <option value="">আগে অ্যাকাউন্ট খুলুন</option>
                            <?php endif; ?>
                            <?php foreach ($accounts as $a): ?>
                                <option value="<?php echo (int)$a['id']; ?>" <?php echo ((int)$a['id'] === $default_account) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars((string)$a['account_name'], ENT_QUOTES, 'UTF-8'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php if ($can_advance && $advance_due > 0.009): ?>
                    <div class="sp-adv" style="margin-bottom:10px;">
                        <label><input type="checkbox" name="deduct_advance" id="advCutOn" value="1" onchange="spCalc()"> এখন অগ্রিম কাটব (না চাপলে পরে কাটবেন)</label>
                        <input name="advance_cut_amount" id="advCutAmt" type="number" step="0.01" min="0" value="<?php echo htmlspecialchars((string)$advance_due, ENT_QUOTES, 'UTF-8'); ?>" oninput="spCalc()">
                    </div>
                    <?php endif; ?>
                    <div class="sp-field"><label>বোনাস (ঐচ্ছিক)</label><input name="bonus_amount" id="bonus" type="number" step="0.01" value="0" oninput="spCalc()"></div>
                    <div class="sp-field"><label>অতিরিক্ত কর্তন (ঐচ্ছিক)</label><input name="other_cut" type="number" step="0.01" value="0" oninput="spCalc()"></div>
                    <div class="sp-field"><label>নোট</label><input name="notes" maxlength="255" placeholder="চাইলে লিখুন"></div>
                    <details class="sp-extra">
                        <summary>আরও ভাতা ও কর্তন</summary>
                        <div class="sp-field"><label>বাড়ি ভাড়া</label><input name="house_rent" type="number" step="0.01" value="0" oninput="spCalc()"></div>
                        <div class="sp-field"><label>চিকিৎসা</label><input name="medical" type="number" step="0.01" value="0" oninput="spCalc()"></div>
                        <div class="sp-field"><label>যাতায়াত</label><input name="transport" type="number" step="0.01" value="0" oninput="spCalc()"></div>
                        <div class="sp-field"><label>খাবার</label><input name="food" type="number" step="0.01" value="0" oninput="spCalc()"></div>
                        <div class="sp-field"><label>ওভারটাইম</label><input name="overtime" type="number" step="0.01" value="0" oninput="spCalc()"></div>
                        <div class="sp-field"><label>লোন কিস্তি</label><input name="loan_cut" type="number" step="0.01" value="0" oninput="spCalc()"></div>
                        <div class="sp-field"><label>দেরি / ছুটি / জরিমানা</label><input name="late_cut" type="number" step="0.01" value="0" oninput="spCalc()"></div>
                        <div class="sp-field"><label>রেফারেন্স</label><input name="reference_no" maxlength="80"></div>
                    </details>
                    <button class="sp-submit" type="submit" <?php echo $accounts ? '' : 'disabled'; ?>>বেতন সাবমিট করুন</button>
                <?php endif; ?>
                <p style="margin:10px 0 0;"><a class="sp-ghost" href="pay_salary.php?mode=<?php echo htmlspecialchars($emp_mode, ENT_QUOTES, 'UTF-8'); ?>&amp;month=<?php echo htmlspecialchars($month, ENT_QUOTES, 'UTF-8'); ?>&amp;pay_date=<?php echo htmlspecialchars($pay_date, ENT_QUOTES, 'UTF-8'); ?>">তালিকায় ফিরুন</a></p>
            </form>
        </div>
        <div>
            <div class="sp-card">
                <h2>সারাংশ</h2>
                <?php if ($emp_mode === 'daily'): ?>
                <div class="sp-line">দৈনিক হার · ৳ <?php echo number_format((float)$e['salary'], 2); ?></div>
                <div class="sp-line">তারিখ · <?php echo htmlspecialchars($pay_date, ENT_QUOTES, 'UTF-8'); ?> · উপস্থিতি <?php echo (int)$days; ?></div>
                <?php elseif ($emp_mode === 'monthly'): ?>
                <div class="sp-line">মাসিক হার · ৳ <?php echo number_format((float)$e['salary'], 2); ?></div>
                <?php else: ?>
                <div class="sp-line">এই তারিখের বিল · ৳ <?php echo number_format((float)$jobs['work_total'], 2); ?></div>
                <div class="sp-line">পার্সেন্ট পাওনা · ৳ <?php echo number_format($day_pending, 2); ?></div>
                <?php endif; ?>
                <div class="sp-line">অগ্রিম কর্তন · ৳ <span id="advOut">0.00</span></div>
                <div class="sp-line">অন্যান্য · <span id="extraOut">0.00</span></div>
            </div>
            <div class="sp-card" style="margin-top:12px;overflow:auto;">
                <h2>এই মাসের গাড়ি</h2>
                <?php if (empty($jobs['jobs'])): ?>
                    <p>এই মাসে কোনো গাড়ির কাজ নেই।</p>
                <?php else: ?>
                <table class="sp-table">
                    <tr><th>গাড়ি</th><th>কাজ</th><th>টাকা</th></tr>
                    <?php foreach (array_slice($jobs['jobs'], 0, 12) as $job): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($job['house'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars($job['job'] ?: 'সার্ভিস', ENT_QUOTES, 'UTF-8'); ?></td>
                        <td>৳ <?php echo number_format((float)$job['amount'], 2); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </table>
                <?php endif; ?>
            </div>
            <div class="sp-card" style="margin-top:12px;overflow:auto;">
                <h2>ইতিহাস</h2>
                <table class="sp-table">
                    <tr><th>মাস</th><th>নগদ</th><th>অবস্থা</th><th></th></tr>
                    <?php while ($h = $history->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars((string)$h['month_year'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo number_format((float)$h['amount'], 2); ?></td>
                        <td><?php echo htmlspecialchars((string)($h['status'] ?? 'paid'), ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><a href="salary_receipt.php?id=<?php echo (int)$h['id']; ?>">দেখুন</a></td>
                    </tr>
                    <?php endwhile; ?>
                </table>
            </div>
        </div>
    </div>
</div>
<?php if (!$paid_row): ?>
<div class="sp-submit-bar">
    <button class="sp-submit" type="submit" form="spForm" <?php echo $accounts ? '' : 'disabled'; ?>>বেতন সাবমিট করুন</button>
</div>
<?php endif; ?>
<script>
function spNum(name) {
    const el = document.querySelector('[name="' + name + '"]');
    return el ? (parseFloat(el.value) || 0) : 0;
}
function spCalc() {
    const mode = <?php echo json_encode($emp_mode); ?>;
    const dailyRate = <?php echo json_encode((float)$e['salary']); ?>;
    const commission = <?php echo json_encode($day_pending); ?>;
    const daysEl = document.getElementById('daysIn');
    const days = daysEl ? Math.max(0, parseInt(daysEl.value, 10) || 0) : 1;
    const basic = (mode === 'daily') ? dailyRate * days : (mode === 'monthly' ? dailyRate : 0);
    const earn = (mode === 'daily' || mode === 'monthly') ? 0 : commission;
    const extraIn = spNum('house_rent') + spNum('medical') + spNum('transport') + spNum('food') + spNum('overtime') + spNum('bonus_amount');
    const cuts = spNum('loan_cut') + spNum('late_cut') + spNum('other_cut');
    const gross = Math.max(0, basic + earn + extraIn - cuts);
    const advOn = document.getElementById('advCutOn');
    const advAmt = document.getElementById('advCutAmt');
    let advCut = 0;
    if (advOn && advOn.checked) {
        advCut = Math.min(<?php echo json_encode((float)$advance_due); ?>, Math.max(0, parseFloat(advAmt && advAmt.value ? advAmt.value : 0) || 0), gross);
    }
    const net = Math.max(0, gross - advCut);
    const netOut = document.getElementById('netOut');
    const advOut = document.getElementById('advOut');
    const extraOut = document.getElementById('extraOut');
    const daysOut = document.getElementById('daysOut');
    if (netOut) netOut.textContent = '৳ ' + net.toFixed(2);
    if (advOut) advOut.textContent = advCut.toFixed(2);
    if (extraOut) extraOut.textContent = (extraIn - cuts).toFixed(2);
    if (daysOut) daysOut.textContent = String(days);
}
spCalc();
</script>
<?php include '../../partials/footer.php'; ?>
