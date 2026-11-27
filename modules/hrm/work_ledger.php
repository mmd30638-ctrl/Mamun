<?php
require_once '../../includes/config.php';
require_once '../../includes/hrm_functions.php';
ensure_hrm_schema($db);

$h = static function ($v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
};

$today = date('Y-m-d');
$month = trim((string)($_GET['month'] ?? date('Y-m')));
if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
    $month = date('Y-m');
}
$day = trim((string)($_GET['day'] ?? ''));
if ($day !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $day)) {
    $day = '';
}
if ($day !== '') {
    $month = substr($day, 0, 7);
}

$id = (int)($_GET['id'] ?? 0);
$q = trim((string)($_GET['q'] ?? ''));
$data = ame_staff_work_ledger($db, $month, $id, $q, $day);

$payMap = [];
$paySql = @$db->query(
    "SELECT id, name, payment_type, salary_type, salary, service_share_percent
     FROM employees
     WHERE removed_at IS NULL
     ORDER BY name ASC
     LIMIT 500"
);
if (!$paySql) {
    $paySql = @$db->query(
        "SELECT id, name, payment_type, salary_type, salary, service_share_percent
         FROM employees
         ORDER BY name ASC
         LIMIT 500"
    );
}
if ($paySql) {
    while ($er = $paySql->fetch_assoc()) {
        $eid = (int)$er['id'];
        $mode = function_exists('ame_staff_pay_mode') ? ame_staff_pay_mode($er) : 'percentage';
        $pct = (float)($er['service_share_percent'] ?? 50);
        if ($pct < 0) {
            $pct = 0;
        }
        if ($pct > 100) {
            $pct = 100;
        }
        $payMap[$eid] = [
            'id' => $eid,
            'name' => (string)$er['name'],
            'mode' => $mode,
            'percent' => $pct,
            'salary' => (float)($er['salary'] ?? 0),
        ];
    }
}

$modeLabel = static function (string $mode): string {
    if (function_exists('ame_staff_pay_label')) {
        if ($mode === 'work') {
            return 'কাজ ভিত্তিক';
        }
        if ($mode === 'mixed') {
            return 'মিশ্র বেতন';
        }
        return ame_staff_pay_label($mode);
    }
    return [
        'daily' => 'দৈনিক বেতন',
        'monthly' => 'মাসিক বেতন',
        'percentage' => 'পার্সেন্ট',
        'work' => 'কাজ ভিত্তিক',
        'mixed' => 'মিশ্র বেতন',
    ][$mode] ?? $mode;
};

$isPercentMode = static function (string $mode): bool {
    return !in_array($mode, ['daily', 'monthly'], true);
};

$payForRow = static function (array $r) use ($payMap, $isPercentMode): array {
    $eid = (int)($r['employee_id'] ?? 0);
    $info = $eid > 0 && isset($payMap[$eid]) ? $payMap[$eid] : [
        'mode' => 'percentage',
        'percent' => 50.0,
        'salary' => 0.0,
    ];
    $bill = (float)($r['amount'] ?? 0);
    $mode = (string)$info['mode'];
    $share = 0.0;
    if ($isPercentMode($mode)) {
        $share = round($bill * ((float)$info['percent'] / 100), 2);
    }
    return [$mode, (float)$info['percent'], $bill, $share, $info];
};

$workers = @$db->query(
    "SELECT id, name, employee_code FROM employees WHERE removed_at IS NULL ORDER BY name ASC LIMIT 400"
);
if (!$workers) {
    $workers = @$db->query("SELECT id, name FROM employees ORDER BY name ASC LIMIT 400");
}

$isDay = $day !== '';
$dayLabel = $isDay ? date('d/m/Y', strtotime($day)) : '';
$yesterday = date('Y-m-d', strtotime('-1 day'));

$qsBase = static function (array $extra) use ($id, $q, $month, $day): string {
    $p = [];
    if ($q !== '') {
        $p['q'] = $q;
    }
    if ($id > 0) {
        $p['id'] = $id;
    }
    if (!empty($extra['day'])) {
        $p['day'] = $extra['day'];
        $p['month'] = substr((string)$extra['day'], 0, 7);
    } elseif (array_key_exists('day', $extra) && $extra['day'] === '') {
        $p['month'] = (string)($extra['month'] ?? $month);
    } else {
        if ($day !== '') {
            $p['day'] = $day;
        }
        $p['month'] = $month;
    }
    return http_build_query($p);
};

$shareTotal = 0.0;
$billTotal = (float)$data['total_amount'];
$fixedDailyDue = 0.0;
$seenFixed = [];
foreach ($data['rows'] as $r) {
    [$mode, $pct, $bill, $share] = $payForRow($r);
    $shareTotal += $share;
    $eid = (int)($r['employee_id'] ?? 0);
    if ($isDay && $mode === 'daily' && $eid > 0 && empty($seenFixed[$eid])) {
        $seenFixed[$eid] = true;
        $fixedDailyDue += (float)($payMap[$eid]['salary'] ?? 0);
    }
}

$workerCards = [];
foreach ($data['by_worker'] as $sum) {
    $eid = (int)($sum['employee_id'] ?? 0);
    $info = $eid > 0 && isset($payMap[$eid]) ? $payMap[$eid] : ['mode' => 'percentage', 'percent' => 50.0, 'salary' => 0.0];
    $mode = (string)$info['mode'];
    $bill = (float)$sum['amount'];
    $share = $isPercentMode($mode) ? round($bill * ((float)$info['percent'] / 100), 2) : 0.0;
    $workerCards[] = [
        'name' => (string)$sum['name'],
        'jobs' => (int)$sum['jobs'],
        'bill' => $bill,
        'share' => $share,
        'mode' => $mode,
        'percent' => (float)$info['percent'],
        'salary' => (float)$info['salary'],
        'label' => $modeLabel($mode),
    ];
}

include '../../partials/header.php';
?>
<style>
.wl { padding:12px 12px 32px; max-width:1180px; margin:0 auto; }
.wl-head { display:flex; justify-content:space-between; gap:12px; flex-wrap:wrap; align-items:flex-end; margin-bottom:12px; }
.wl-head h1 { margin:0; font-size:22px; color:#0b1e4d; }
.wl-head p { margin:4px 0 0; color:#64748b; font-size:13px; line-height:1.45; }
.wl-nav { display:flex; gap:8px; flex-wrap:wrap; }
.wl-nav a { background:#EFE6D4; color:#3D2A12; text-decoration:none; padding:8px 12px; border-radius:8px; font-weight:700; font-size:13px; border:1px solid #D4C4A8; }
.wl-bar { display:grid; grid-template-columns:1.2fr .9fr .8fr .7fr auto; gap:8px; background:#fff; border:1px solid #e2e8f0; border-radius:14px; padding:12px; margin-bottom:10px; }
.wl-bar label { display:block; font-size:11px; font-weight:700; color:#475569; margin-bottom:4px; }
.wl-bar input, .wl-bar select { width:100%; box-sizing:border-box; border:1px solid #dbe4f0; border-radius:10px; padding:10px; min-height:44px; }
.wl-go { border:1px solid #D4C4A8; border-radius:10px; padding:12px 16px; font-weight:800; background:#EFE6D4; color:#3D2A12; cursor:pointer; align-self:end; min-height:44px; }
.wl-chips-nav { display:flex; gap:8px; flex-wrap:wrap; margin:0 0 12px; }
.wl-chips-nav a { display:inline-flex; align-items:center; min-height:36px; padding:6px 12px; border-radius:999px; border:1px solid #cbd5e1; background:#fff; color:#1e3a8a; text-decoration:none; font-size:13px; font-weight:800; }
.wl-chips-nav a.on { background:#1e3a8a; color:#fff; border-color:#1e3a8a; }
.wl-kpi { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:8px; margin-bottom:12px; }
.wl-card { background:#fff; border:1px solid #e2e8f0; border-radius:16px; padding:14px; }
.wl-card small { color:#64748b; font-size:11px; }
.wl-card b { display:block; font-size:18px; color:#0b1e4d; word-break:break-word; }
.wl-card.is-day { background:#ecfdf5; border-color:#86efac; }
.wl-card.is-day b { color:#166534; }
.wl-note { margin:0 0 12px; font-size:13px; color:#475569; background:#fffbeb; border:1px solid #fde68a; border-radius:12px; padding:10px 12px; }
.wl-people { display:flex; gap:8px; flex-wrap:wrap; margin:0 0 12px; }
.wl-person { background:#fff; border:1px solid #e2e8f0; border-radius:14px; padding:10px 12px; min-width:160px; }
.wl-person small { display:block; color:#64748b; font-size:11px; font-weight:700; }
.wl-person b { display:block; font-size:15px; color:#0b1e4d; }
.wl-daybox { display:flex; gap:8px; flex-wrap:wrap; margin:0 0 12px; }
.wl-daybox a { background:#fff; border:1px solid #dbe4f0; border-radius:12px; padding:8px 12px; text-decoration:none; color:#0b1e4d; min-width:140px; }
.wl-daybox a.on { border-color:#166534; background:#ecfdf5; }
.wl-daybox small { display:block; color:#64748b; font-size:11px; font-weight:700; }
.wl-daybox b { display:block; font-size:16px; }
.wl-table { width:100%; border-collapse:collapse; font-size:13px; }
.wl-table th, .wl-table td { text-align:left; padding:10px 8px; border-bottom:1px solid #e2e8f0; vertical-align:top; }
.wl-table th { color:#475569; font-size:11px; }
.wl-table tr.wl-sub td { background:#f8fafc; font-weight:900; border-top:2px solid #cbd5e1; color:#0f172a; }
.wl-empty { padding:24px; text-align:center; color:#64748b; }
.wl-tag { display:inline-block; margin-top:4px; padding:2px 8px; border-radius:999px; font-size:11px; font-weight:800; background:#eef2ff; color:#1e3a8a; }
.wl-tag.fix { background:#fff7ed; color:#9a3412; }
@media (max-width:980px) {
  .wl-bar, .wl-kpi { grid-template-columns:1fr 1fr; }
  .wl-go { grid-column:1 / -1; }
}
</style>
<div class="wl">
    <div class="wl-head">
        <div>
            <h1>কাজের হিসাব</h1>
            <p>ইঞ্জিনিয়ার ও কর্মীর মেরামত বিল — তারিখ বেছে দৈনিক মোট দেখুন। পার্সেন্ট কর্মীর পাওনা বিল থেকে হিসাব হয়। নির্ধারিত বেতনের কর্মীর বিল শুধু কাজের হিসাব, বেতন আলাদা।</p>
        </div>
        <div class="wl-nav">
            <a href="pay_salary.php">বেতন প্রদান</a>
            <a href="employee_list.php">কর্মী তালিকা</a>
        </div>
    </div>
    <form class="wl-bar" method="get">
        <div>
            <label>খোঁজ</label>
            <input type="search" name="q" value="<?php echo $h($q); ?>" placeholder="কর্মী, গাড়ি, ঠিকানা, ইনভয়েস">
        </div>
        <div>
            <label>কর্মী</label>
            <select name="id">
                <option value="0">সব কর্মী</option>
                <?php if ($workers): while ($w = $workers->fetch_assoc()): ?>
                    <option value="<?php echo (int)$w['id']; ?>" <?php echo $id === (int)$w['id'] ? 'selected' : ''; ?>>
                        <?php echo $h($w['name'] . (!empty($w['employee_code']) ? ' · ' . $w['employee_code'] : '')); ?>
                    </option>
                <?php endwhile; endif; ?>
            </select>
        </div>
        <div>
            <label>তারিখ</label>
            <input type="date" name="day" value="<?php echo $h($day); ?>" max="<?php echo $h($today); ?>">
        </div>
        <div>
            <label>মাস</label>
            <input type="month" name="month" value="<?php echo $h($month); ?>">
        </div>
        <button class="wl-go" type="submit">দেখুন</button>
    </form>
    <div class="wl-chips-nav">
        <a class="<?php echo $day === $today ? 'on' : ''; ?>" href="?<?php echo $h($qsBase(['day' => $today])); ?>">আজ</a>
        <a class="<?php echo $day === $yesterday ? 'on' : ''; ?>" href="?<?php echo $h($qsBase(['day' => $yesterday])); ?>">গতকাল</a>
        <a class="<?php echo $day === '' ? 'on' : ''; ?>" href="?<?php echo $h($qsBase(['day' => '', 'month' => $month])); ?>">পুরো মাস</a>
    </div>
    <div class="wl-kpi">
        <div class="wl-card"><small>মোট কাজ</small><b><?php echo (int)$data['total_jobs']; ?></b></div>
        <div class="wl-card<?php echo $isDay ? ' is-day' : ''; ?>">
            <small><?php echo $isDay ? 'দৈনিক মেরামত বিল' : 'মেরামত বিল'; ?></small>
            <b>৳ <?php echo number_format($billTotal, 2); ?></b>
        </div>
        <div class="wl-card<?php echo $isDay ? ' is-day' : ''; ?>">
            <small>পার্সেন্ট পাওনা</small>
            <b>৳ <?php echo number_format($shareTotal, 2); ?></b>
        </div>
        <div class="wl-card">
            <small><?php echo $isDay ? 'তারিখ' : 'মাস'; ?></small>
            <b><?php echo $isDay ? $h($dayLabel) : $h($month); ?></b>
        </div>
    </div>
    <p class="wl-note">
        পার্সেন্ট কর্মী: বিল × শতাংশ = পাওনা।
        দৈনিক বেতন: কাজের বিল পাওনায় যোগ হয় না<?php echo $isDay && $fixedDailyDue > 0 ? ' · আজকের নির্ধারিত দৈনিক বেতন ৳ ' . number_format($fixedDailyDue, 2) : ''; ?>।
        মাসিক বেতন: মাস শেষে বেতন প্রদান থেকে দেওয়া হয়।
    </p>
    <?php if ($workerCards): ?>
    <div class="wl-people">
        <?php foreach ($workerCards as $card): ?>
            <div class="wl-person">
                <b><?php echo $h($card['name']); ?></b>
                <span class="wl-tag<?php echo $isPercentMode($card['mode']) ? '' : ' fix'; ?>">
                    <?php echo $h($card['label']); ?>
                    <?php echo $isPercentMode($card['mode']) ? ' · ' . rtrim(rtrim(number_format($card['percent'], 2), '0'), '.') . '%' : ''; ?>
                </span>
                <small><?php echo (int)$card['jobs']; ?> কাজ · বিল ৳ <?php echo number_format($card['bill'], 2); ?></small>
                <?php if ($isPercentMode($card['mode'])): ?>
                    <small>পাওনা ৳ <?php echo number_format($card['share'], 2); ?></small>
                <?php elseif ($card['mode'] === 'daily'): ?>
                    <small>দৈনিক ৳ <?php echo number_format($card['salary'], 2); ?></small>
                <?php else: ?>
                    <small>মাসিক ৳ <?php echo number_format($card['salary'], 2); ?></small>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <?php if (!$isDay && !empty($data['by_day'])): ?>
    <div class="wl-daybox">
        <?php foreach ($data['by_day'] as $drow): ?>
            <a class="<?php echo $day === $drow['date'] ? 'on' : ''; ?>" href="?<?php echo $h($qsBase(['day' => $drow['date']])); ?>">
                <small><?php echo $h(date('d/m/Y', strtotime($drow['date']))); ?> · <?php echo (int)$drow['jobs']; ?> কাজ</small>
                <b>৳ <?php echo number_format((float)$drow['amount'], 2); ?></b>
            </a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <div class="wl-card" style="overflow:auto;">
        <?php if (empty($data['rows'])): ?>
            <div class="wl-empty"><?php echo $isDay ? 'এই তারিখে কোনো মেরামতের কাজ পাওয়া যায়নি।' : 'এই মাসে কোনো মেরামতের কাজ পাওয়া যায়নি।'; ?></div>
        <?php else: ?>
        <table class="wl-table">
            <thead>
                <tr>
                    <th>তারিখ</th>
                    <th>কর্মী</th>
                    <th>ধরন</th>
                    <th>গাড়ি</th>
                    <th>কাজ</th>
                    <th>ইনভয়েস</th>
                    <th>বিল</th>
                    <th>পাওনা</th>
                </tr>
            </thead>
            <tbody>
            <?php
            $lastDay = null;
            $dayBill = 0.0;
            $dayShare = 0.0;
            $dayJobs = 0;
            foreach ($data['rows'] as $r):
                [$mode, $pct, $bill, $share] = $payForRow($r);
                $when = (string)($r['created_at'] ?? '');
                $dkey = $when !== '' ? date('Y-m-d', strtotime($when)) : '';
                $when_l = $when !== '' ? date('d/m/Y', strtotime($when)) : '—';
                if (!$isDay && $lastDay !== null && $dkey !== '' && $dkey !== $lastDay) {
                    echo '<tr class="wl-sub"><td colspan="6">দৈনিক মোট · ' . $h(date('d/m/Y', strtotime($lastDay))) . ' · ' . (int)$dayJobs . ' কাজ</td><td>৳ ' . number_format($dayBill, 2) . '</td><td>৳ ' . number_format($dayShare, 2) . '</td></tr>';
                    $dayBill = 0.0;
                    $dayShare = 0.0;
                    $dayJobs = 0;
                }
                if ($dkey !== '') {
                    $lastDay = $dkey;
                }
                $dayBill += $bill;
                $dayShare += $share;
                $dayJobs++;
                $house = trim((string)($r['house_name'] ?? 'অজানা গাড়ি'));
                $addr = trim((string)($r['house_address'] ?? ''));
                $inv = trim((string)($r['invoice_number'] ?? ''));
                if ($inv === '' && !empty($r['sale_id'])) {
                    $inv = 'INV-' . (int)$r['sale_id'];
                }
                $dueTxt = $isPercentMode($mode)
                    ? '৳ ' . number_format($share, 2)
                    : '—';
                ?>
                <tr>
                    <td><?php echo $h($when_l); ?></td>
                    <td><b><?php echo $h((string)($r['worker_name'] ?? 'অজানা কর্মী')); ?></b></td>
                    <td>
                        <?php echo $h($modeLabel($mode)); ?>
                        <?php if ($isPercentMode($mode)): ?><br><small><?php echo $h(rtrim(rtrim(number_format($pct, 2), '0'), '.')); ?>%</small><?php endif; ?>
                    </td>
                    <td>
                        <b><?php echo $h($house); ?></b>
                        <?php if ($addr !== ''): ?><br><small><?php echo $h($addr); ?></small><?php endif; ?>
                    </td>
                    <td><?php echo $h((string)($r['service_type'] ?: 'সার্ভিস')); ?></td>
                    <td><?php if (!empty($r['sale_id'])): ?>
                        <a href="/modules/sales/invoice.php?id=<?php echo (int)$r['sale_id']; ?>"><?php echo $h($inv !== '' ? $inv : 'দেখুন'); ?></a>
                    <?php else: ?>—<?php endif; ?></td>
                    <td><b>৳ <?php echo number_format($bill, 2); ?></b></td>
                    <td><?php echo $dueTxt; ?></td>
                </tr>
            <?php
            endforeach;
            if (!$isDay && $lastDay !== null) {
                echo '<tr class="wl-sub"><td colspan="6">দৈনিক মোট · ' . $h(date('d/m/Y', strtotime($lastDay))) . ' · ' . (int)$dayJobs . ' কাজ</td><td>৳ ' . number_format($dayBill, 2) . '</td><td>৳ ' . number_format($dayShare, 2) . '</td></tr>';
            }
            if ($isDay) {
                echo '<tr class="wl-sub"><td colspan="6">দৈনিক মোট · ' . $h($dayLabel) . '</td><td>৳ ' . number_format($billTotal, 2) . '</td><td>৳ ' . number_format($shareTotal, 2) . '</td></tr>';
            }
            ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>
<?php include '../../partials/footer.php'; ?>
