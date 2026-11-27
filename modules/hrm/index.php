<?php
require_once '../../includes/config.php';
require_once '../../includes/hrm_functions.php';
// এখন থেকে এই পেজ admin_only() দিয়ে নয়, config.php-এর ame_enforce_page_permission() → m-hrm গ্রানুলার পারমিশন দিয়ে সুরক্ষিত (মালিকের অনুরোধে — "কর্মী" পারমিশন থাকা অন্যান্য ইউজারও এই পুরো মডিউল ব্যবহার করতে পারবেন)।
ensure_hrm_schema($db);
if (function_exists('ame_unify_staff_identities')) {
    ame_unify_staff_identities($db);
}
include '../../partials/header.php';

$has_attendance = $db->query("SHOW TABLES LIKE 'attendance'")->num_rows > 0;
$dash = function_exists('ame_hrm_dashboard_stats') ? ame_hrm_dashboard_stats($db) : [
    'people' => [], 'present_people' => [], 'total' => 0, 'active' => 0, 'present' => 0, 'absent' => 0, 'rate' => 0, 'dept' => [],
];
$total_employees = (int)$dash['total'];
$active_employees = (int)$dash['active'];
$present_today = (int)$dash['present'];
$absent_today = (int)$dash['absent'];
$attendance_rate = (int)$dash['rate'];

// ৩. এই মাসের বেতন সারাংশ
$month_start = date('Y-m-01');
$stmt = $db->prepare("SELECT SUM(amount) t FROM salaries WHERE payment_date >= ?");
$stmt->bind_param("s", $month_start);
$stmt->execute();
$paid_this_month = (float)($stmt->get_result()->fetch_assoc()['t'] ?? 0);
$stmt->close();

$last_month_start = date('Y-m-01', strtotime('-1 month'));
$last_month_end = date('Y-m-t', strtotime('-1 month'));
$stmt = $db->prepare("SELECT SUM(amount) t FROM salaries WHERE payment_date BETWEEN ? AND ?");
$stmt->bind_param("ss", $last_month_start, $last_month_end);
$stmt->execute();
$paid_last_month = (float)($stmt->get_result()->fetch_assoc()['t'] ?? 0);
$stmt->close();
$salary_change_pct = $paid_last_month > 0 ? round((($paid_this_month - $paid_last_month) / $paid_last_month) * 100) : 0;

$dept_labels = array_keys($dash['dept']);
$dept_counts = array_values($dash['dept']);

$present_sparkline = [];
$absent_sparkline = [];
if ($has_attendance) {
    for ($i = 6; $i >= 0; $i--) {
        $d = date('Y-m-d', strtotime("-$i days"));
        $p = count(function_exists('ame_hrm_present_ids_on') ? ame_hrm_present_ids_on($db, $d) : []);
        $present_sparkline[] = $p;
        $absent_sparkline[] = max(0, $active_employees - $p);
    }
}

$trend_labels = [];
$trend_data = [];
if ($has_attendance) {
    $days_in_month = (int)date('t');
    $current_month = date('Y-m');
    for ($d = 1; $d <= $days_in_month; $d++) {
        $date_str = $current_month . '-' . str_pad((string)$d, 2, '0', STR_PAD_LEFT);
        if (strtotime($date_str) > time()) {
            break;
        }
        $p = count(function_exists('ame_hrm_present_ids_on') ? ame_hrm_present_ids_on($db, $date_str) : []);
        $rate = $active_employees > 0 ? (int)round(($p / $active_employees) * 100) : 0;
        $trend_labels[] = $d;
        $trend_data[] = $rate;
    }
}

// ৭. মাসিক বেতন ট্রেন্ড (গত ৬ মাস, sparkline)
$salary_sparkline = [];
for ($i = 5; $i >= 0; $i--) {
    $m_start = date('Y-m-01', strtotime("-$i months"));
    $m_end = date('Y-m-t', strtotime("-$i months"));
    $stmt = $db->prepare("SELECT SUM(amount) t FROM salaries WHERE payment_date BETWEEN ? AND ?");
    $stmt->bind_param("ss", $m_start, $m_end);
    $stmt->execute();
    $salary_sparkline[] = (float)($stmt->get_result()->fetch_assoc()['t'] ?? 0);
    $stmt->close();
}

// ৮. মোট কর্মীর বৃদ্ধির ট্রেন্ড (গত ৬ মাস, sparkline)
$emp_sparkline = [];
for ($i = 5; $i >= 0; $i--) {
    $emp_sparkline[] = $total_employees;
}

$recent_rows = $dash['present_people'];
$recent_title = 'আজকের উপস্থিত কর্মী';
if ($recent_rows === []) {
    $recent_rows = array_slice($dash['people'], 0, 12);
    $recent_title = 'সক্রিয় কর্মী তালিকা';
}
?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<style>
    .hd-wrap { padding: 15px; }
    .hd-top-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; }
    .hd-top-header h3 { margin:0; color:#111; font-size:19px; }
    .hd-top-links { display:flex; gap:8px; flex-wrap:wrap; justify-content:flex-end; }
    .hd-top-header a {
        background:#EFE6D4; color:#3D2A12; padding:9px 14px; border-radius:10px; border:1px solid #D4C4A8;
        text-decoration:none; font-size:12px; font-weight:700; white-space:nowrap;
    }
    .hd-grid { display:grid; grid-template-columns: 1fr 1fr; gap:10px; margin-bottom:15px; }
    .hd-card {
        background:#fff; border-radius:14px; padding:14px; box-shadow:0 3px 10px rgba(0,0,0,0.06);
        position:relative; overflow:hidden;
    }
    .hd-card-top { display:flex; align-items:center; gap:8px; margin-bottom:8px; }
    .hd-icon {
        width:34px; height:34px; border-radius:10px; display:flex; align-items:center; justify-content:center;
        font-size:16px; flex-shrink:0;
    }
    .hd-icon.green { background:#E8F5E9; }
    .hd-icon.blue { background:#E3F2FD; }
    .hd-icon.orange { background:#FFF3E0; }
    .hd-icon.dark { background:#ECEFF1; }
    .hd-card .num { font-size:22px; font-weight:800; color:#111; line-height:1.1; }
    .hd-card .lbl { font-size:11px; color:#888; }
    .hd-card .delta { font-size:10px; font-weight:700; margin-top:2px; }
    .hd-card .delta.pos { color:#1B5E20; }
    .hd-card .delta.neg { color:#B71C1C; }
    .hd-spark { position:relative; height:34px; margin-top:6px; }

    .hd-section-title { font-size:15px; font-weight:700; color:#1B5E20; margin:20px 0 10px; }
    .hd-setup-note {
        background:#FFF8E1; border:1px dashed #FBC02D; border-radius:10px;
        padding:12px; font-size:12px; color:#795548; margin-bottom:15px;
    }

    .hd-panel { background:#fff; border-radius:14px; padding:16px; box-shadow:0 3px 10px rgba(0,0,0,0.06); margin-bottom:15px; }
    .hd-panel h4 { margin:0 0 10px; font-size:14px; color:#111; }
    .hd-donut-wrap { display:flex; align-items:center; gap:14px; }
    .hd-chart-box { position:relative; height:220px; width:100%; }
    .hd-donut-canvas-box { position:relative; width:110px; height:110px; flex-shrink:0; }
    .hd-legend { flex:1; }
    .hd-legend-item { display:flex; align-items:center; justify-content:space-between; font-size:12px; padding:4px 0; }
    .hd-legend-dot { width:9px; height:9px; border-radius:50%; display:inline-block; margin-right:6px; }

    .hd-emp-table-wrap { overflow-x:auto; background:#fff; border-radius:14px; box-shadow:0 3px 10px rgba(0,0,0,0.06); }
    table.hd-emp-table { width:100%; border-collapse:collapse; font-size:12px; }
    table.hd-emp-table th { background:#EFE6D4; color:#3D2A12; padding:9px 8px; text-align:left; white-space:nowrap; }
    table.hd-emp-table td { padding:9px 8px; border-bottom:1px solid #f0f0f0; white-space:nowrap; }
    .hd-emp-name-cell { display:flex; align-items:center; gap:8px; }
    .hd-emp-photo { width:30px; height:30px; border-radius:50%; object-fit:cover; background:#eee; }
    .hd-status-badge { padding:3px 9px; border-radius:12px; font-size:10px; font-weight:700; }
    .hd-status-badge.active { background:#E8F5E9; color:#1B5E20; }
    .hd-status-badge.inactive { background:#FFEBEE; color:#B71C1C; }
    .hd-action-icons a {
        display:inline-block; width:26px; height:26px; text-align:center; line-height:26px;
        border-radius:6px; text-decoration:none; font-size:13px; margin-right:2px; background:#f5f5f5;
    }
    .hd-see-all { display:block; text-align:center; padding:12px; color:#1B5E20; font-weight:700; text-decoration:none; font-size:13px; }
</style>

<div class="hd-wrap">
    <div class="hd-top-header">
        <h3>🏠 কর্মী ড্যাশবোর্ড</h3>
        <div class="hd-top-links">
            <a href="advance.php">🌅 সকালের অগ্রিম</a>
            <a href="pay_salary.php">💵 বেতন প্রদান</a>
            <a href="work_ledger.php">🏠 কাজের হিসাব</a>
            <a href="duty_report.php">🟢 দৈনিক ডিউটি</a>
            <a href="worker_share.php">🛠️ সার্ভিস ভাগ</a>
            <a href="employee_add.php">➕ নতুন কর্মী যোগ করুন</a>
        </div>
    </div>

    <?php if (!$has_attendance): ?>
    <div class="hd-setup-note">
        ⏰ উপস্থিতি মডিউল থেকে এখনো ডাটা আসেনি — উপস্থিতি নেওয়া শুরু হলে সংশ্লিষ্ট কার্ড ও চার্ট স্বয়ংক্রিয়ভাবে পূরণ হয়ে যাবে।
    </div>
    <?php endif; ?>

    <div class="hd-grid">
        <div class="hd-card">
            <div class="hd-card-top">
                <div class="hd-icon green">👥</div>
                <div>
                    <div class="num"><?php echo $total_employees; ?></div>
                    <div class="lbl">মোট কর্মী</div>
                </div>
            </div>
            <div class="hd-spark"><canvas id="sparkTotal"></canvas></div>
        </div>

        <div class="hd-card">
            <div class="hd-card-top">
                <div class="hd-icon blue">✅</div>
                <div>
                    <div class="num"><?php echo $present_today; ?></div>
                    <div class="lbl">উপস্থিত কর্মী</div>
                </div>
            </div>
            <div class="delta pos"><?php echo $attendance_rate; ?>% উপস্থিতি</div>
            <div class="hd-spark"><canvas id="sparkPresent"></canvas></div>
        </div>

        <div class="hd-card">
            <div class="hd-card-top">
                <div class="hd-icon orange">⚠️</div>
                <div>
                    <div class="num"><?php echo $absent_today; ?></div>
                    <div class="lbl">অনুপস্থিত</div>
                </div>
            </div>
            <div class="hd-spark"><canvas id="sparkAbsent"></canvas></div>
        </div>

        <div class="hd-card">
            <div class="hd-card-top">
                <div class="hd-icon dark">💰</div>
                <div>
                    <div class="num"><?php echo number_format($paid_this_month, 0); ?></div>
                    <div class="lbl">এই মাসের বেতন খরচ</div>
                </div>
            </div>
            <div class="delta <?php echo $salary_change_pct >= 0 ? 'pos' : 'neg'; ?>">
                <?php echo $salary_change_pct >= 0 ? '+' : ''; ?><?php echo $salary_change_pct; ?>% গত মাসের তুলনায়
            </div>
            <div class="hd-spark"><canvas id="sparkSalary"></canvas></div>
        </div>
    </div>

    <?php if (!empty($dept_labels)): ?>
    <div class="hd-panel">
        <h4>🏢 বিভাগ অনুযায়ী কর্মী</h4>
        <div class="hd-donut-wrap">
            <div class="hd-donut-canvas-box"><canvas id="deptDonut"></canvas></div>
            <div class="hd-legend" id="deptLegend"></div>
        </div>
    </div>
    <?php endif; ?>

    <?php if (!empty($trend_data)): ?>
    <div class="hd-panel">
        <h4>📈 এই মাসের উপস্থিতি ট্রেন্ড (%)</h4>
        <div class="hd-chart-box">
            <canvas id="attendanceTrend"></canvas>
        </div>
    </div>
    <?php endif; ?>

    <div class="hd-section-title">🆕 <?php echo htmlspecialchars($recent_title, ENT_QUOTES, 'UTF-8'); ?> · <?php echo count($recent_rows); ?> জন</div>
    <div class="hd-emp-table-wrap">
        <table class="hd-emp-table">
            <thead>
                <tr>
                    <th>কর্মী আইডি</th>
                    <th>নাম</th>
                    <th>বিভাগ</th>
                    <th>পদবী</th>
                    <th>যোগদান</th>
                    <th>অবস্থা</th>
                    <th>অ্যাকশন</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($recent_rows !== []): ?>
                    <?php foreach ($recent_rows as $r):
                        $photo_url = !empty($r['photo']) ? '/uploads/employees/' . rawurlencode((string)$r['photo']) : '/assets/img/user-placeholder.png';
                        $is_active = ($r['status'] ?? 'active') === 'active';
                        $nm = function_exists('ame_hrm_clean_text') ? ame_hrm_clean_text($r['name'] ?? '') : trim((string)($r['name'] ?? ''));
                        if ($nm === '') {
                            $nm = 'কর্মী';
                        }
                        $code = trim((string)($r['employee_code'] ?? ''));
                        $deptn = trim((string)($r['dept_name'] ?? ''));
                        $desig = trim((string)($r['designation'] ?? ''));
                        $jd = trim((string)($r['joining_date'] ?? ''));
                        $jdShow = '-';
                        if ($jd !== '' && $jd !== '0000-00-00' && strtotime($jd) !== false) {
                            $jdShow = date('d M Y', strtotime($jd));
                        }
                    ?>
                    <tr style="min-height:48px;">
                        <td><?php echo htmlspecialchars($code !== '' ? $code : '-', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></td>
                        <td>
                            <div class="hd-emp-name-cell">
                                <img class="hd-emp-photo" src="<?php echo htmlspecialchars($photo_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>" alt="" onerror="this.style.display='none'">
                                <b><?php echo htmlspecialchars($nm, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></b>
                            </div>
                        </td>
                        <td><?php echo htmlspecialchars($deptn !== '' ? $deptn : '-', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars($desig !== '' ? $desig : '-', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars($jdShow, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></td>
                        <td><span class="hd-status-badge <?php echo $is_active ? 'active' : 'inactive'; ?>"><?php echo $is_active ? 'সক্রিয়' : 'নিষ্ক্রিয়'; ?></span></td>
                        <td class="hd-action-icons">
                            <a href="employee_profile.php?id=<?php echo (int)$r['id']; ?>" title="প্রোফাইল">👁️</a>
                            <a href="employee_edit.php?id=<?php echo (int)$r['id']; ?>" title="এডিট">✏️</a>
                            <a href="pay_salary.php?id=<?php echo (int)$r['id']; ?>" title="বেতন">💰</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="7" style="text-align:center; padding:20px; color:#999;">এখনো কোনো কর্মী যোগ করা হয়নি।</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
        <a class="hd-see-all" href="employee_list.php">সব কর্মী দেখুন →</a>
    </div>
</div>

<script>
(function () {
    if (typeof Chart === 'undefined') { return; }

    function sparkline(id, data, color) {
        const el = document.getElementById(id);
        if (!el || !data || data.length === 0) { return; }
        new Chart(el, {
            type: 'line',
            data: {
                labels: data.map((_, i) => i),
                datasets: [{
                    data: data,
                    borderColor: color,
                    backgroundColor: color + '22',
                    fill: true,
                    tension: 0.4,
                    pointRadius: 0,
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false }, tooltip: { enabled: false } },
                scales: { x: { display: false }, y: { display: false } }
            }
        });
    }

    sparkline('sparkTotal', <?php echo json_encode($emp_sparkline); ?>, '#2E7D32');
    sparkline('sparkPresent', <?php echo json_encode($present_sparkline); ?>, '#1565C0');
    sparkline('sparkAbsent', <?php echo json_encode($absent_sparkline); ?>, '#EF6C00');
    sparkline('sparkSalary', <?php echo json_encode($salary_sparkline); ?>, '#111827');

    <?php if (!empty($dept_labels)): ?>
    const deptLabels = <?php echo json_encode($dept_labels); ?>;
    const deptCounts = <?php echo json_encode($dept_counts); ?>;
    const deptColors = ['#0D47A1', '#2E7D32', '#EF6C00', '#6A1B9A', '#C62828', '#00838F', '#9E9D24'];

    const donutEl = document.getElementById('deptDonut');
    if (donutEl) {
        new Chart(donutEl, {
            type: 'doughnut',
            data: {
                labels: deptLabels,
                datasets: [{
                    data: deptCounts,
                    backgroundColor: deptColors,
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '68%',
                plugins: { legend: { display: false } }
            }
        });
    }

    const legendBox = document.getElementById('deptLegend');
    if (legendBox) {
        const total = deptCounts.reduce((a, b) => a + b, 0);
        legendBox.innerHTML = deptLabels.map((label, i) => {
            const pct = total > 0 ? Math.round((deptCounts[i] / total) * 100) : 0;
            return '<div class="hd-legend-item"><span><span class="hd-legend-dot" style="background:' + deptColors[i % deptColors.length] + '"></span>' + label + '</span><span>' + deptCounts[i] + ' (' + pct + '%)</span></div>';
        }).join('');
    }
    <?php endif; ?>

    <?php if (!empty($trend_data)): ?>
    const trendEl = document.getElementById('attendanceTrend');
    if (trendEl) {
        new Chart(trendEl, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($trend_labels); ?>,
                datasets: [{
                    label: 'উপস্থিতি %',
                    data: <?php echo json_encode($trend_data); ?>,
                    borderColor: '#2E7D32',
                    backgroundColor: '#2E7D3222',
                    fill: true,
                    tension: 0.3,
                    pointRadius: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { min: 0, max: 100, ticks: { callback: (v) => v + '%' } }
                }
            }
        });
    }
    <?php endif; ?>
})();
</script>

<?php include '../../partials/footer.php'; ?>
