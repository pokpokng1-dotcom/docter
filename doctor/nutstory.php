<?php
// หน้าฝั่งหมอ: ดูนัดหมายของตัวเองกับคนไข้
$root = file_exists(__DIR__ . '/../Auth.php') ? __DIR__ . '/..' : __DIR__;
require_once $root . '/Auth.php';
require_login('doctor');
require_once $root . '/db.php';
date_default_timezone_set('Asia/Bangkok');

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

$rows = [];
$dbError = '';
try {
    // แสดงเฉพาะนัดของหมอที่ล็อกอินอยู่
    $q = db()->prepare('SELECT u.*, a.code, a.appt_date, a.appt_time, a.symptom, a.paid_at
        FROM appointments a
        JOIN doctors d ON d.id = a.doctor_id
        LEFT JOIN users u ON u.id = a.user_id
        WHERE d.user_id = ? AND a.status <> \'cancelled\'
        ORDER BY a.appt_date, a.appt_time');
    $q->execute([(int)($_SESSION['user_id'] ?? 0)]);
    $rows = $q->fetchAll();
} catch (PDOException $ex) {
    error_log('[nutstory] ' . $ex->getMessage());
    $dbError = 'โหลดรายการนัดไม่สำเร็จ กรุณาลองใหม่อีกครั้ง';
}

$today = date('Y-m-d');
$groups = ['today' => [], 'upcoming' => [], 'past' => []];
foreach ($rows as $r) {
    $key = $r['appt_date'] === $today ? 'today' : ($r['appt_date'] > $today ? 'upcoming' : 'past');
    $groups[$key][] = $r;
}
$groups['past'] = array_reverse($groups['past']); // ล่าสุดขึ้นก่อน

$tabs = ['today' => 'วันนี้', 'upcoming' => 'วันถัดไป', 'past' => 'ย้อนหลัง'];
$months = [1 => 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
$days = ['อาทิตย์', 'จันทร์', 'อังคาร', 'พุธ', 'พฤหัสบดี', 'ศุกร์', 'เสาร์'];
$logout = file_exists(__DIR__ . '/logout.php') ? 'logout.php' : '../member/logout.php';
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>นัดหมายของฉัน | คลินิกใจดี</title>
<link href="https://fonts.googleapis.com/css2?family=Prompt:wght@500;600;700&family=Sarabun:wght@400;500;600&display=swap" rel="stylesheet">
<style>
:root{--bg:#EEF6F4;--surface:#fff;--ink:#12302F;--muted:#5C7776;--line:#D5E5E1;--brand:#0E6B66;--brand-ink:#fff;--soft:#D9EEE9;--accent:#F4A340;--danger:#C2410C;--shadow:0 10px 30px rgba(14,107,102,.10)}
@media (prefers-color-scheme:dark){:root{--bg:#0C1A19;--surface:#142625;--ink:#E6F3F1;--muted:#93B0AD;--line:#244240;--brand:#3FC1B5;--brand-ink:#06201E;--soft:#1B3836;--shadow:0 10px 30px rgba(0,0,0,.35)}}
*{box-sizing:border-box}
body{margin:0;background:var(--bg);color:var(--ink);font-family:'Sarabun','Noto Sans Thai',system-ui,sans-serif;font-size:16px;line-height:1.6}
h1{font-family:'Prompt','Sarabun',sans-serif;margin:0;font-size:clamp(26px,4vw,36px);color:var(--brand)}
a{color:inherit}
button{font:inherit;color:inherit}
:focus-visible{outline:3px solid var(--accent);outline-offset:2px}
.wrap{max-width:860px;margin:0 auto;padding:0 20px}
.top{border-bottom:1px solid var(--line)}
.top .wrap{display:flex;align-items:center;gap:14px;height:64px}
.brand{display:flex;align-items:center;gap:10px;text-decoration:none;font-family:'Prompt';font-weight:600;font-size:18px}
.logo{width:38px;height:38px;border-radius:12px;background:var(--brand);display:grid;place-items:center;font-size:20px}
.right{margin-left:auto;display:flex;gap:10px;align-items:center;font-size:14px;color:var(--muted)}
.btn{display:inline-block;border-radius:14px;padding:9px 18px;font-family:'Prompt';font-weight:600;font-size:14px;text-decoration:none;border:1.5px solid var(--line);background:var(--surface);color:var(--ink)}
.btn:hover{border-color:var(--brand);color:var(--brand)}
.btn.pri{background:var(--accent);border-color:var(--accent);color:#2B1A00}
@media(max-width:560px){.who{display:none}}
.head{display:flex;justify-content:space-between;align-items:end;gap:16px;flex-wrap:wrap;padding:30px 0 20px}
.head p{margin:4px 0 0;color:var(--muted)}
.tabs{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:18px}
.tab{border:1.5px solid var(--line);background:var(--surface);border-radius:999px;padding:7px 18px;cursor:pointer;font-weight:600;font-size:14px}
.tab[aria-pressed="true"]{background:var(--brand);border-color:var(--brand);color:var(--brand-ink)}
.card{display:flex;gap:18px;background:var(--surface);border-radius:22px;padding:18px;box-shadow:var(--shadow);margin-bottom:14px}
.date{flex:none;width:78px;text-align:center;background:var(--soft);color:var(--brand);border-radius:16px;padding:10px 0;align-self:flex-start;line-height:1.3}
.date b{display:block;font-family:'Prompt';font-size:28px}
.date small{display:block;font-size:12px}
.info{flex:1;min-width:0;overflow-wrap:anywhere}
.info h2{margin:0;font-family:'Prompt';font-size:17px}
.meta{color:var(--muted);font-size:14px}
.sym{margin-top:8px;border-top:1px solid var(--line);padding-top:8px;font-size:14px;white-space:pre-line}
.side{text-align:right;display:flex;flex-direction:column;align-items:flex-end;gap:8px}
.badge{border-radius:999px;padding:3px 12px;font-size:13px;font-weight:600;background:var(--soft);color:var(--brand);white-space:nowrap}
.badge.past{background:var(--line);color:var(--muted)}
.badge.cancelled{background:#FDE7DA;color:var(--danger)}
.code{font-family:'Prompt';font-weight:700;font-size:18px;color:var(--brand);white-space:nowrap}
.empty{background:var(--surface);border:1.5px dashed var(--line);border-radius:22px;padding:40px 20px;text-align:center;color:var(--muted)}
.alert{background:#FDE7DA;color:var(--danger);border-radius:14px;padding:12px 16px;margin-bottom:16px}
@media(max-width:560px){.card{flex-wrap:wrap}.side{width:100%;flex-direction:row;justify-content:space-between;align-items:center}}
.stats{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin-bottom:18px}
.stat{background:var(--surface);border-radius:18px;padding:14px 18px;box-shadow:var(--shadow);color:var(--muted);font-size:14px}
.stat b{display:block;font-family:'Prompt';font-size:28px;color:var(--brand)}
.search{font:inherit;color:inherit;width:100%;background:var(--surface);border:1.5px solid var(--line);border-radius:14px;padding:10px 14px;margin-bottom:16px}
.contact{color:var(--brand);font-size:14px;font-weight:600;text-decoration:none}
@media(max-width:560px){.stats{gap:8px}.stat{padding:10px}}
</style>
</head>
<body>
<header class="top">
  <div class="wrap">
    <span class="brand"><span class="logo" aria-hidden="true">🩺</span>คลินิกใจดี</span>
    <div class="right">
      <span class="who">สวัสดี <?= e($_SESSION['username'] ?? '') ?></span>
      <a class="btn" href="<?= e($logout) ?>" onclick="return confirm('ต้องการออกจากระบบ?')">ออกจากระบบ</a>
    </div>
  </div>
</header>

<main class="wrap">
  <div class="head">
    <div>
      <h1>นัดหมายของฉัน</h1>
      <p><?= 'วัน' . $days[(int)date('w')] . 'ที่ ' . date('j') . ' ' . $months[(int)date('n')] . ' ' . ((int)date('Y') + 543) ?></p>
    </div>
    <a class="btn" href="<?= e(rawurlencode(basename(__FILE__))) ?>">รีเฟรช</a>
  </div>

  <?php if ($dbError): ?><div class="alert" role="alert"><?= e($dbError) ?></div><?php endif; ?>

  <div class="stats">
    <div class="stat">นัดวันนี้<b><?= count($groups['today']) ?></b></div>
    <div class="stat">นัดวันถัดไป<b><?= count($groups['upcoming']) ?></b></div>
    <div class="stat">คนไข้ทั้งหมด<b><?= count(array_unique(array_column($rows, 'id'))) ?></b></div>
  </div>

  <input class="search" id="search" type="search" placeholder="ค้นหาชื่อคนไข้ เบอร์โทร หรือรหัสนัด" aria-label="ค้นหานัดหมาย">

  <div class="tabs" role="group" aria-label="กรองนัดหมาย">
    <?php foreach ($tabs as $key => $label): ?>
      <button type="button" class="tab" data-tab="<?= $key ?>" aria-pressed="<?= $key === 'today' ? 'true' : 'false' ?>"><?= $label ?> (<?= count($groups[$key]) ?>)</button>
    <?php endforeach; ?>
  </div>

  <?php foreach ($groups as $key => $list): ?>
    <section data-panel="<?= $key ?>" <?= $key === 'today' ? '' : 'hidden' ?>>
      <?php if (!$list): ?><div class="empty">ไม่มีนัด<?= $tabs[$key] ?></div><?php endif; ?>
      <?php foreach ($list as $r): $t = strtotime($r['appt_date']); ?>
        <article class="card">
          <div class="date">
            <small><?= $days[(int)date('w', $t)] ?></small>
            <b><?= date('j', $t) ?></b>
            <small><?= $months[(int)date('n', $t)] ?> <?= (int)date('Y', $t) + 543 ?></small>
          </div>
          <div class="info">
            <h2><?= e($r['name'] ?? 'ไม่พบข้อมูลคนไข้') ?></h2>
            <div class="meta">เวลา <?= e(substr($r['appt_time'], 0, 5)) ?> น.</div>
            <?php if (!empty($r['phone'])): ?><a class="contact" href="tel:<?= e($r['phone']) ?>">โทร <?= e($r['phone']) ?></a><?php endif; ?>
            <?php if (!empty($r['email'])): ?><div class="meta"><?= e($r['email']) ?></div><?php endif; ?>
            <div class="sym">อาการ: <?= trim((string)$r['symptom']) !== '' ? e($r['symptom']) : 'ไม่ได้ระบุ' ?></div>
          </div>
          <div class="side">
            <span class="badge <?= $r['paid_at'] ? '' : 'cancelled' ?>"><?= $r['paid_at'] ? 'แจ้งชำระแล้ว' : 'ยังไม่ชำระ' ?></span>
            <span class="code"><?= e($r['code']) ?></span>
          </div>
        </article>
      <?php endforeach; ?>
    </section>
  <?php endforeach; ?>
</main>

<script>
document.querySelectorAll('.tab').forEach(function (tab) {
  tab.addEventListener('click', function () {
    document.querySelectorAll('.tab').forEach(function (x) { x.setAttribute('aria-pressed', x === tab); });
    document.querySelectorAll('[data-panel]').forEach(function (p) { p.hidden = p.dataset.panel !== tab.dataset.tab; });
  });
});
// ค้นหาภายในรายการ
document.getElementById('search').addEventListener('input', function () {
  var q = this.value.trim().toLowerCase();
  document.querySelectorAll('.card').forEach(function (c) {
    c.style.display = c.textContent.toLowerCase().indexOf(q) >= 0 ? '' : 'none';
  });
});
</script>
</body>
</html>