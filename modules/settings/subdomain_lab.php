<?php
require_once '../../includes/config.php';
admin_only();

$cfg = function_exists('ame_subdomain_lab_config') ? ame_subdomain_lab_config() : ['hosts' => [], 'token' => '', 'label' => 'ল্যাব'];
$host = function_exists('ame_request_host') ? ame_request_host() : '';
$labOn = function_exists('ame_is_lab_host') && ame_is_lab_host();
$token = (string)($cfg['token'] ?? '');
$hostsText = implode("\n", (array)($cfg['hosts'] ?? []));
$listedHosts = (array)($cfg['hosts'] ?? []);
$probeHost = ($host !== '' && $labOn) ? $host : (string)($listedHosts[0] ?? 'test.mavo12.online');
$probeUrl = function_exists('ame_subdomain_lab_public_url')
    ? ame_subdomain_lab_public_url($probeHost, $token)
    : '';
$labReady = !empty($cfg['lab_ready']);

include '../../partials/header.php';
?>
<style>
.slab { max-width: 680px; margin: 12px auto 32px; padding: 0 12px; }
.slab h1 { margin: 0 0 6px; font-size: 1.4rem; color: #0B1E4D; }
.slab .lead { margin: 0 0 14px; color: #45607E; font-weight: 650; line-height: 1.55; }
.slab-card { background: #fff; border: 1px solid #D7DEE8; border-radius: 16px; padding: 16px; margin-bottom: 12px; }
.slab-card h2 { margin: 0 0 8px; font-size: 1.05rem; color: #0B1E4D; }
.slab-card ol, .slab-card ul { margin: 8px 0 0; padding-left: 1.2em; line-height: 1.65; color: #334155; }
.slab label { display: block; font-weight: 800; margin: 10px 0 6px; color: #0B1E4D; }
.slab textarea, .slab input[type=text] { width: 100%; box-sizing: border-box; border: 1px solid #C5D0DE; border-radius: 10px; padding: 10px 12px; font-size: 15px; }
.slab textarea { min-height: 96px; font-family: ui-monospace, monospace; }
.slab .btn { display: inline-block; border: 0; border-radius: 10px; padding: 11px 16px; font-weight: 800; background: #0B1E4D; color: #fff; cursor: pointer; }
.slab .btn.alt { background: #fff; color: #0B1E4D; border: 2px solid #0B1E4D; }
.slab .row { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 12px; }
.slab .pill { display: inline-block; border-radius: 999px; padding: 4px 10px; font-size: 12px; font-weight: 800; }
.ok { background: #E8F8EF; color: #0E8F52; }
.bad { background: #FDECEA; color: #C62828; }
.slab code, .slab .url { word-break: break-all; background: #F4F7FC; border-radius: 8px; padding: 8px 10px; display: block; font-size: 13px; }
.warn { background: #FFF8E1; border: 1px solid #F6C445; border-radius: 12px; padding: 10px 12px; }
@media (max-width: 640px) { .slab h1 { font-size: 1.2rem; } }
</style>
<div class="slab">
    <h1>সাবডোমেইন টেস্ট ল্যাব</h1>
    <p class="lead"><?php echo $labReady
        ? 'সাবডোমেইন প্রজেক্ট চালু। আপডেট আগে সেখানে, তারপর লাইভে।'
        : 'সাবডোমেইন প্রজেক্ট এখনো নেই। নিচের ধাপে Hostinger-এ আলাদা প্রজেক্ট বানান। বানানোর আগে লাইভ আপডেট আটকাবে না।'; ?></p>

    <?php if (!empty($_SESSION['error'])): ?>
        <p class="slab-card" style="border-color:#EF9A9A;color:#B71C1C;"><?php echo htmlspecialchars((string)$_SESSION['error'], ENT_QUOTES, 'UTF-8'); unset($_SESSION['error']); ?></p>
    <?php endif; ?>
    <?php if (!empty($_SESSION['success'])): ?>
        <p class="slab-card" style="border-color:#A5D6A7;color:#1B5E20;"><?php echo htmlspecialchars((string)$_SESSION['success'], ENT_QUOTES, 'UTF-8'); unset($_SESSION['success']); ?></p>
    <?php endif; ?>

    <div class="slab-card">
        <h2>ধাপ — সাবডোমেইন প্রজেক্ট বানান</h2>
        <ol>
            <li>Hostinger hPanel → <b>Websites / Domains</b> → Add website বা Subdomain।</li>
            <li>নাম: <code style="display:inline;">test</code> → হোস্ট <code style="display:inline;">test.mavo12.online</code>।</li>
            <li><b>Document Root লাইভের public_html নয়।</b> নতুন ফোল্ডার দিন, যেমন <code style="display:inline;">public_html_lab</code> অথবা Hostinger যে ফোল্ডার নিজে খোলে।</li>
            <li>SSL/HTTPS চালু করুন।</li>
            <li>নিচের বাটন থেকে <b>ল্যাব প্রজেক্ট ZIP</b> নামান (লাইভ কোডের কপি, ছবি/.env ছাড়া)।</li>
            <li>File Manager-এ সেই নতুন ফোল্ডারে ZIP আপলোড → Extract। ভিতরে <code style="display:inline;">public_html/</code> থাকলে তার ভিতরের ফাইলগুলো ফোল্ডারের রুটে তুলুন।</li>
            <li>লাইভ <code style="display:inline;">public_html/.env</code> কপি করে নতুন ফোল্ডারে <code style="display:inline;">.env.staging</code> নামে রাখুন।</li>
            <li><code style="display:inline;">https://test.mavo12.online/subdomain_test.php</code> খুলুন — ল্যাব মোড সবুজ হতে হবে।</li>
            <li>এই পেজে হোস্ট <code style="display:inline;">test.mavo12.online</code> সেভ করুন, টোকেন বানান, তারপর «ল্যাব চালু হয়েছে» চাপুন।</li>
        </ol>
        <form method="post" action="process_lab_pack.php" class="row">
            <?php echo csrf_field(); ?>
            <button class="btn" type="submit">ল্যাব প্রজেক্ট ZIP নামান</button>
        </form>
        <p class="warn" style="margin-top:10px;">ZIP বড় হতে পারে; ফোনে না, কম্পিউটার/File Manager দিয়ে নামান। একই public_html-এ সাবডোমেইন বাঁধবেন না।</p>
    </div>

    <div class="slab-card">
        <span class="pill <?php echo $labOn ? 'ok' : 'bad'; ?>"><?php echo $labOn ? 'এই হোস্ট ল্যাব' : 'এই হোস্ট লাইভ'; ?></span>
        <p style="margin:8px 0 0;font-weight:800;"><?php echo htmlspecialchars($host, ENT_QUOTES, 'UTF-8'); ?></p>
        <p class="lead" style="margin-top:6px;">test. lab. qa. sandbox. দিয়ে শুরু হলে নিজেই ল্যাব ধরা হয়। অন্য নাম হলে নিচে লিখুন।</p>
    </div>

    <form class="slab-card" method="post" action="process_subdomain_lab.php">
        <?php echo csrf_field(); ?>
        <h2>ল্যাব হোস্ট তালিকা</h2>
        <label for="hosts">প্রতি লাইনে একটি সাবডোমেইন</label>
        <textarea id="hosts" name="hosts" placeholder="test.mavo12.online"><?php echo htmlspecialchars($hostsText, ENT_QUOTES, 'UTF-8'); ?></textarea>
        <label for="label">লেবেল</label>
        <input id="label" type="text" name="label" value="<?php echo htmlspecialchars((string)($cfg['label'] ?? 'ল্যাব'), ENT_QUOTES, 'UTF-8'); ?>">
        <div class="row">
            <button class="btn" type="submit" name="action" value="save">তালিকা সেভ</button>
            <button class="btn alt" type="submit" name="action" value="rotate">নতুন টেস্ট টোকেন</button>
            <?php if ($labReady): ?>
            <button class="btn alt" type="submit" name="action" value="mark_not_ready">ল্যাব আটক খুলুন</button>
            <?php else: ?>
            <button class="btn" type="submit" name="action" value="mark_ready">ল্যাব চালু হয়েছে</button>
            <?php endif; ?>
        </div>
    </form>

    <div class="slab-card">
        <h2>টেস্ট ফাইল</h2>
        <p>সাবডোমেইনে এই লিংক খুলুন:</p>
        <p class="url" id="labUrl"><?php echo htmlspecialchars($probeUrl !== '' ? $probeUrl : ('https://' . ($probeHost ?: 'test.mavo12.online') . '/subdomain_test.php'), ENT_QUOTES, 'UTF-8'); ?></p>
        <p class="lead">টোকেন ছাড়া লগইন লাগবে। টোকেন থাকলে শুধু স্ট্যাটাস দেখা যায় — পাসওয়ার্ড বা হিসাব নয়।</p>
        <?php if ($token !== ''): ?>
            <p>টোকেন: <code style="display:inline;"><?php echo htmlspecialchars($token, ENT_QUOTES, 'UTF-8'); ?></code></p>
        <?php else: ?>
            <p class="warn">এখনো টোকেন নেই। «নতুন টেস্ট টোকেন» চাপুন।</p>
        <?php endif; ?>
        <div class="row">
            <a class="btn" href="/subdomain_test.php">এই হোস্টে টেস্ট ফাইল</a>
            <a class="btn alt" href="/SUBDOMAIN_TESTING_BN.txt">পূর্ণ নির্দেশনা</a>
        </div>
    </div>

    <div class="slab-card">
        <h2>দুই প্রজেক্ট — আপডেটের নিয়ম</h2>
        <ol>
            <li>সাবডোমেইন প্রজেক্ট <b>আলাদা ফোল্ডার</b> (লাইভ <code style="display:inline;">public_html</code> নয়)। উদাহরণ: <code style="display:inline;">public_html_lab</code> বা Hostinger subdomain document root।</li>
            <li>সেই ফোল্ডারে লাইভ কোডের কপি + নিজের <code style="display:inline;">.env</code> বা <code style="display:inline;">.env.staging</code>।</li>
            <li>নতুন ZIP এলে <b>আগে সাবডোমেইনে</b> সহজ আপডেট চালান।</li>
            <li><a href="/subdomain_test.php">টেস্ট ফাইল</a> ও দোকানের কাজ যাচাই করুন।</li>
            <li>ঠিক থাকলে লাইভ সহজ আপডেটে <b>একই ZIP</b> দিন এবং টিক দিন। সাবডোমেইনের ভার্সন না মিললে লাইভ আটকে যাবে।</li>
        </ol>
        <p class="warn" style="margin-top:10px;">লাইভের একই public_html-এ সাবডোমেইন বাঁধবেন না — তখন টেস্ট মানেই লাইভ ফাইল বদলে যাওয়া।</p>
        <div class="row">
            <a class="btn" href="/modules/settings/easy_update.php">সহজ আপডেট</a>
        </div>
    </div>
</div>
<?php include '../../partials/footer.php'; ?>
