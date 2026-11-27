<?php
require_once '../../includes/config.php';
require_once '../../includes/hrm_functions.php';
ensure_hrm_schema($db);

$id = (int)($_GET['id'] ?? 0);
$ym = trim((string)($_GET['month'] ?? date('Y-m')));
if (!preg_match('/^\d{4}-\d{2}$/', $ym)) {
    $ym = date('Y-m');
}
$day = trim((string)($_GET['day'] ?? ''));
if ($day !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $day)) {
    $day = '';
}
$data = ame_worker_statement($db, $id, $ym, $day);
if (!$data) {
    die('❌ কর্মী পাওয়া যায়নি। <a href="worker_share.php">ফিরে যান</a>');
}
$emp = $data['employee'];
$ok = (string)($_GET['ok'] ?? '');

include '../../partials/header.php';
?>
<link rel="stylesheet" href="/assets/css/worker-share.css?v=<?php echo htmlspecialchars(AME_ASSET_VERSION, ENT_QUOTES, 'UTF-8'); ?>">
<style>
.ws-stmt { padding:12px 10px 36px; }
.ws-stmt h1 { margin:0; font-size:22px; color:#0b1e4d; }
.ws-kpis { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:8px; margin:12px 0; }
.ws-kpis div { background:#fff; border:1px solid #e2e8f0; border-radius:14px; padding:12px; }
.ws-kpis small { color:#64748b; font-size:11px; }
.ws-kpis b { display:block; font-size:18px; color:#0b1e4d; }
.ws-tbl { width:100%; border-collapse:collapse; background:#fff; }
.ws-tbl th, .ws-tbl td { padding:8px; border-bottom:1px solid #e2e8f0; font-size:13px; text-align:left; }
.ws-tbl th { background:#EFE6D4; color:#3D2A12; }
.ws-nav a { background:#EFE6D4; color:#3D2A12; text-decoration:none; padding:8px 12px; border-radius:8px; font-weight:700; font-size:13px; border:1px solid #D4C4A8; margin-right:6px; }
@media (max-width:800px) { .ws-kpis { grid-template-columns:1fr 1fr; } }
</style>
<div class="ws-stmt">
    <div style="display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;align-items:flex-end;">
        <div>
            <h1><?php echo htmlspecialchars((string)$emp['name'], ENT_QUOTES, 'UTF-8'); ?></h1>
            <p style="margin:4px 0 0;color:#64748b;"><?php echo htmlspecialchars((string)$data['label'], ENT_QUOTES, 'UTF-8'); ?> · <?php echo htmlspecialchars((string)($emp['employee_code'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
        <div class="ws-nav">
            <a href="worker_share.php?month=<?php echo urlencode($ym); ?>">সার্ভিস ভাগ</a>
            <a href="edit_worker_share.php?id=<?php echo (int)$id; ?>&amp;month=<?php echo urlencode($ym); ?>">এডিট</a>
            <a href="work_ledger.php?id=<?php echo (int)$id; ?>&amp;month=<?php echo urlencode($ym); ?><?php echo $day !== '' ? '&amp;day=' . urlencode($day) : ''; ?>">কাজের হিসাব</a>
            <a href="pay_salary.php?id=<?php echo (int)$id; ?>&amp;month=<?php echo urlencode($ym); ?><?php echo $day !== '' ? '&amp;pay_date=' . urlencode($day) : ''; ?>">বেতন প্রদান</a>
        </div>
    </div>
    <?php if ($ok === 'paid'): ?>
    <div style="margin:12px 0;padding:10px 12px;background:#ecfdf5;color:#166534;border-radius:10px;font-weight:700;">সার্ভিস ভাগ পরিশোধ হয়েছে।</div>
    <?php endif; ?>
    <form method="get" style="margin:12px 0;display:flex;gap:8px;align-items:end;flex-wrap:wrap;">
        <input type="hidden" name="id" value="<?php echo (int)$id; ?>">
        <div><label style="display:block;font-size:11px;font-weight:700;">মাস</label><input type="month" name="month" value="<?php echo htmlspecialchars($ym, ENT_QUOTES, 'UTF-8'); ?>"></div>
        <div><label style="display:block;font-size:11px;font-weight:700;">তারিখ</label><input type="date" name="day" value="<?php echo htmlspecialchars($day, ENT_QUOTES, 'UTF-8'); ?>"></div>
        <button type="submit" style="background:#EFE6D4;border:1px solid #D4C4A8;border-radius:8px;padding:10px 14px;font-weight:800;">দেখুন</button>
    </form>
    <div class="ws-kpis">
        <div><small>সার্ভিস মোট</small><b>৳ <?php echo number_format((float)$data['service_total'], 2); ?></b></div>
        <div><small>কর্মী ভাগ</small><b>৳ <?php echo number_format((float)$data['worker_share'], 2); ?></b></div>
        <div><small>দেওয়া</small><b>৳ <?php echo number_format((float)$data['paid_share'], 2); ?></b></div>
        <div><small>বাকি</small><b>৳ <?php echo number_format((float)$data['due_share'], 2); ?></b></div>
    </div>
    <h3>কাজের লাইন</h3>
    <div style="overflow-x:auto;">
    <table class="ws-tbl">
        <thead><tr><th>তারিখ</th><th>ইনভয়েস</th><th>সার্ভিস</th><th>ভাগ</th><th>স্ট্যাটাস</th></tr></thead>
        <tbody>
        <?php if (!$data['lines']): ?>
            <tr><td colspan="5" style="text-align:center;color:#64748b;padding:20px;">এই মাসে কোনো সার্ভিস লাইন নেই।</td></tr>
        <?php endif; ?>
        <?php foreach ($data['lines'] as $line): ?>
            <tr>
                <td><?php echo htmlspecialchars(substr((string)($line['created_at'] ?? ''), 0, 10), ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo htmlspecialchars((string)($line['invoice_number'] ?? '—'), ENT_QUOTES, 'UTF-8'); ?></td>
                <td>৳ <?php echo number_format((float)$line['service_amount'], 2); ?></td>
                <td>৳ <?php echo number_format((float)$line['commission_amount'], 2); ?></td>
                <td><?php echo htmlspecialchars((string)($line['status'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <h3>পেমেন্ট</h3>
    <div style="overflow-x:auto;">
    <table class="ws-tbl">
        <thead><tr><th>তারিখ</th><th>টাকা</th><th>অ্যাকাউন্ট</th><th>নোট</th></tr></thead>
        <tbody>
        <?php if (!$data['payouts']): ?>
            <tr><td colspan="4" style="text-align:center;color:#64748b;padding:20px;">এই মাসে পেমেন্ট নেই।</td></tr>
        <?php endif; ?>
        <?php foreach ($data['payouts'] as $p): ?>
            <tr>
                <td><?php echo htmlspecialchars((string)($p['payout_date'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                <td>৳ <?php echo number_format((float)$p['amount'], 2); ?></td>
                <td><?php echo htmlspecialchars((string)($p['account_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo htmlspecialchars((string)($p['note'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>
<?php include '../../partials/footer.php'; ?>
