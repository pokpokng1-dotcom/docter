<?php
// นัดหมายคนไข้  (วางไว้ที่ admin/admin_schedule.php)
require_once __DIR__ . '/../auth.php';
require_login('admin');
require_once __DIR__ . '/../db.php';

date_default_timezone_set('Asia/Bangkok');
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!function_exists('e')) { function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); } }

$thaiDays   = ['อาทิตย์', 'จันทร์', 'อังคาร', 'พุธ', 'พฤหัสบดี', 'ศุกร์', 'เสาร์'];
$thaiMonths = ['', 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
$todayText  = 'วัน' . $thaiDays[(int)date('w')] . 'ที่ ' . (int)date('j') . ' ' . $thaiMonths[(int)date('n')] . ' ' . ((int)date('Y') + 543);

$dbError = '';
$rows = [];
try {
    $rows = db()->query("SELECT u.*, a.code AS appt_code, a.appt_date, a.appt_time, a.symptom, a.paid_at, d.name AS doctor_name
        FROM appointments a
        LEFT JOIN users u ON u.id = a.user_id
        LEFT JOIN doctors d ON d.id = a.doctor_id
        WHERE a.status <> 'cancelled'
        ORDER BY a.appt_date, a.appt_time")->fetchAll();
} catch (PDOException $ex) {
    error_log('[admin/appointments] ' . $ex->getMessage());
    $dbError = 'โหลดรายการนัดไม่สำเร็จ ตรวจตาราง appointments และคอลัมน์ paid_at';
}

$today = date('Y-m-d');
$groups = ['today' => [], 'upcoming' => [], 'past' => []];
$unpaid = 0;
foreach ($rows as $r) {
    $key = $r['appt_date'] === $today ? 'today' : ($r['appt_date'] > $today ? 'upcoming' : 'past');
    $groups[$key][] = $r;
    if ($key !== 'past' && !$r['paid_at']) $unpaid++;
}
$groups['past'] = array_reverse($groups['past']); // ล่าสุดขึ้นก่อน
$tabs = ['today' => 'วันนี้', 'upcoming' => 'วันถัดไป', 'past' => 'ย้อนหลัง'];
$first = $groups['today'] || !$groups['upcoming'] ? 'today' : 'upcoming';
$doctorNames = array_unique(array_filter(array_column($rows, 'doctor_name')));
sort($doctorNames);

$adminName = $_SESSION['username'] ?? 'ผู้ดูแลระบบ';
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>นัดหมายคนไข้ | คลินิกใจดี</title>
<link href="https://fonts.googleapis.com/css2?family=Prompt:wght@500;600;700&family=Sarabun:wght@400;500;600&display=swap" rel="stylesheet">
<style>
:root{--bg:#EEF6F4;--surface:#fff;--ink:#12302F;--muted:#5C7776;--line:#D5E5E1;--brand:#0E6B66;--brand-ink:#fff;--soft:#D9EEE9;--accent:#F4A340;--danger:#C2410C;--ok:#146C43;--shadow:0 6px 20px rgba(14,107,102,.08)}
@media (prefers-color-scheme:dark){:root{--bg:#0C1A19;--surface:#142625;--ink:#E6F3F1;--muted:#93B0AD;--line:#244240;--brand:#3FC1B5;--brand-ink:#06201E;--soft:#1B3836;--danger:#FB923C;--ok:#6EE7B7;--shadow:0 6px 20px rgba(0,0,0,.35)}}
*{box-sizing:border-box}
body{margin:0;background:var(--bg);color:var(--ink);font-family:'Sarabun','Noto Sans Thai',system-ui,sans-serif;font-size:16px;line-height:1.6}
h1,h2,h3{font-family:'Prompt','Sarabun',sans-serif;margin:0}
a{color:inherit}
:focus-visible{outline:3px solid var(--accent);outline-offset:2px}

.app{display:grid;grid-template-columns:250px 1fr;min-height:100vh}

/* แถบเมนูด้านข้าง */
.side{background:var(--brand);color:var(--brand-ink);padding:24px 16px;display:flex;flex-direction:column;gap:24px;position:sticky;top:0;height:100vh}
.brand{display:flex;align-items:center;gap:12px;padding:0 8px}
.logo{width:42px;height:42px;border-radius:13px;background:rgba(255,255,255,.18);display:grid;place-items:center;font-size:22px}
.brand strong{font-family:'Prompt';font-size:18px;display:block;line-height:1.2}
.brand small{opacity:.8;font-size:13px}
nav{display:grid;gap:4px}
nav a,nav span.off{display:flex;align-items:center;justify-content:space-between;gap:8px;padding:11px 14px;border-radius:12px;text-decoration:none;font-weight:500}
nav a.on{background:rgba(255,255,255,.18)}
nav a:hover{background:rgba(255,255,255,.12)}
nav span.off{opacity:.55;cursor:not-allowed}
nav .tag{font-size:11px;background:rgba(255,255,255,.2);border-radius:999px;padding:1px 8px}
.side .bottom{margin-top:auto;display:grid;gap:10px}
.me{background:rgba(255,255,255,.12);border-radius:14px;padding:12px 14px;font-size:14px}
.me b{display:block;font-family:'Prompt';font-weight:600}
.logout{display:block;text-align:center;padding:11px;border-radius:12px;background:var(--accent);color:#2B1A00;font-family:'Prompt';font-weight:600;text-decoration:none}
.logout:hover{filter:brightness(1.06)}

/* เนื้อหา */
main{padding:28px 32px;min-width:0}
.top{display:flex;justify-content:space-between;align-items:flex-start;gap:16px;flex-wrap:wrap;margin-bottom:22px}
.top h1{font-size:26px;color:var(--brand)}
.top p{margin:2px 0 0;color:var(--muted)}
.actions{display:flex;gap:10px;align-items:center}
.logout-top{display:inline-block;padding:9px 18px;border-radius:12px;background:var(--accent);color:#2B1A00;font-family:'Prompt';font-weight:600;font-size:14px;text-decoration:none}
.logout-top:hover{filter:brightness(1.06)}
.burger{display:none;border:1.5px solid var(--line);background:var(--surface);color:var(--ink);border-radius:12px;padding:8px 14px;font:inherit;font-weight:600;cursor:pointer}

.alert{border-radius:14px;padding:12px 16px;margin-bottom:18px;font-size:14px}
.alert.err{background:#FDE7DA;color:#C2410C}
.alert.ok{background:#D9F2E3;color:#146C43}
@media (prefers-color-scheme:dark){.alert.err{background:#3A2113;color:#FB923C}.alert.ok{background:#12372A;color:#6EE7B7}}

.stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:16px}
.stat{background:var(--surface);border-radius:20px;padding:20px;box-shadow:var(--shadow);border:1px solid var(--line)}
.stat .ic{width:38px;height:38px;border-radius:12px;background:var(--soft);display:grid;place-items:center;font-size:19px}
.stat .n{font-family:'Prompt';font-size:34px;font-weight:700;color:var(--brand);line-height:1.1;margin-top:12px}
.stat .l{color:var(--muted);font-size:14px}

.cols{display:grid;grid-template-columns:3fr 2fr;gap:16px;margin-top:16px;align-items:start}
.card{background:var(--surface);border-radius:20px;padding:22px;box-shadow:var(--shadow);border:1px solid var(--line);min-width:0}
.card + .card{margin-top:16px}
.card h2{font-size:18px;margin-bottom:14px}
.card h2 small{font-family:'Sarabun';font-weight:400;color:var(--muted);font-size:13px;margin-left:6px}

.tbl{overflow-x:auto}
table{width:100%;border-collapse:collapse;font-size:14px}
th{text-align:left;color:var(--muted);font-weight:600;padding:8px 10px;border-bottom:1.5px solid var(--line);white-space:nowrap}
td{padding:11px 10px;border-bottom:1px solid var(--line);white-space:nowrap}
tr:last-child td{border-bottom:0}
.pill{display:inline-block;padding:2px 12px;border-radius:999px;background:var(--soft);color:var(--brand);font-weight:600;font-size:13px}
.empty{color:var(--muted);text-align:center;padding:22px 0}

form.f{display:grid;gap:12px;margin-top:16px;padding-top:16px;border-top:1.5px dashed var(--line)}
.grid2{display:grid;grid-template-columns:1fr 1fr;gap:12px}
label{display:grid;gap:4px;font-size:13px;color:var(--muted);font-weight:500}
input,select{font:inherit;color:var(--ink);background:var(--bg);border:1.5px solid var(--line);border-radius:12px;padding:9px 12px;width:100%}
.btn{font-family:'Prompt';font-weight:600;font-size:14px;border:0;border-radius:12px;padding:10px 18px;background:var(--brand);color:var(--brand-ink);cursor:pointer}
.btn:hover{filter:brightness(1.08)}
.btn.del{background:transparent;color:var(--danger);border:1.5px solid var(--line);padding:5px 12px;font-size:13px}
.btn.del:hover{background:var(--bg)}
.hint{color:var(--muted);font-size:13px;margin:10px 0 0}
.picker{display:flex;gap:12px;align-items:end;flex-wrap:wrap}
.picker label{flex:1;min-width:200px}

@media(max-width:900px){.cols{grid-template-columns:1fr}}
@media(max-width:780px){
  .app{grid-template-columns:1fr}
  .side{position:fixed;inset:0 auto 0 0;width:260px;height:100vh;z-index:10;transform:translateX(-100%);transition:transform .2s}
  .side.open{transform:none}
  .burger{display:inline-block}
  main{padding:20px 16px}
}
@media(prefers-reduced-motion:reduce){*{transition:none!important}}
.tabs{display:flex;gap:8px;flex-wrap:wrap;margin:14px 0}
.tab{font:inherit;font-size:14px;font-weight:600;color:var(--ink);background:var(--bg);border:1.5px solid var(--line);border-radius:999px;padding:6px 16px;cursor:pointer}
.tab[aria-pressed="true"]{background:var(--brand);border-color:var(--brand);color:var(--brand-ink)}
.filters{display:grid;grid-template-columns:2fr 1fr;gap:12px}
@media(max-width:600px){.filters{grid-template-columns:1fr}}
td{vertical-align:top}
td.sym{white-space:normal;min-width:180px}
.pill.wait{background:#FDE7DA;color:#C2410C}
</style>
</head>
<body>
<div class="app">

  <aside class="side" id="side">
    <div class="brand">
      <div class="logo" aria-hidden="true">🩺</div>
      <div><strong>คลินิกใจดี</strong><small>ระบบหลังบ้าน</small></div>
    </div>

    <nav aria-label="เมนูหลังบ้าน">
      <a href="index.php">📊 ภาพรวม</a>
      <a href="members.php">👥 จัดการสมาชิก</a>
      <a class="on" href="admin_schedule.php">📅 นัดหมายคนไข้</a>
      <a href="doctors.php">🧑‍⚕️ จัดการแพทย์</a>
      <a href="profile.php">👤 โปรไฟล์</a>
    </nav>

    <div class="bottom">
      <div class="me"><small>เข้าสู่ระบบโดย</small><b><?= e($adminName) ?></b></div>
      <a class="logout" href="../logout.php" onclick="return confirm('ต้องการออกจากระบบ?')">ออกจากระบบ</a>
    </div>
  </aside>

  <main>
    <div class="top">
      <div>
        <h1>นัดหมายคนไข้</h1>
        <p><?= e($todayText) ?></p>
      </div>
      <div class="actions">
        <button class="burger" type="button" id="burger" aria-controls="side" aria-expanded="false">☰ เมนู</button>
        <a class="logout-top" href="../logout.php" onclick="return confirm('ต้องการออกจากระบบ?')">ออกจากระบบ</a>
      </div>
    </div>

    <?php if ($dbError): ?><div class="alert err" role="alert"><?= e($dbError) ?></div><?php endif; ?>

    <section class="stats" aria-label="สรุปตัวเลข">
      <div class="stat"><div class="ic">📅</div><div class="n"><?= count($groups['today']) ?></div><div class="l">นัดวันนี้</div></div>
      <div class="stat"><div class="ic">⏭️</div><div class="n"><?= count($groups['upcoming']) ?></div><div class="l">นัดวันถัดไป</div></div>
      <div class="stat"><div class="ic">💳</div><div class="n"><?= $unpaid ?></div><div class="l">ยังไม่ชำระ (วันนี้เป็นต้นไป)</div></div>
    </section>

    <section class="card" style="margin-top:16px">
      <div class="filters">
        <label>ค้นหา <input type="search" id="search" placeholder="ชื่อคนไข้ เบอร์โทร หรือรหัสนัด"></label>
        <label>แพทย์
          <select id="doctor">
            <option value="">ทุกคน</option>
            <?php foreach ($doctorNames as $n): ?><option><?= e($n) ?></option><?php endforeach; ?>
          </select>
        </label>
      </div>

      <div class="tabs" role="group" aria-label="กรองตามวัน">
        <?php foreach ($tabs as $key => $label): ?>
          <button type="button" class="tab" data-tab="<?= $key ?>" aria-pressed="<?= $key === $first ? 'true' : 'false' ?>"><?= $label ?> (<?= count($groups[$key]) ?>)</button>
        <?php endforeach; ?>
      </div>

      <?php foreach ($groups as $key => $list): ?>
        <div class="tbl" data-panel="<?= $key ?>" <?= $key === $first ? '' : 'hidden' ?>>
          <table>
            <thead><tr><th>วันที่</th><th>เวลา</th><th>คนไข้</th><th>แพทย์</th><th>อาการ</th><th>ชำระเงิน</th><th>รหัสนัด</th></tr></thead>
            <tbody>
            <?php foreach ($list as $r): $t = strtotime($r['appt_date']); ?>
              <tr class="item" data-doctor="<?= e($r['doctor_name']) ?>">
                <td><?= (int)date('j', $t) ?> <?= $thaiMonths[(int)date('n', $t)] ?> <?= (int)date('Y', $t) + 543 ?></td>
                <td><?= e(substr($r['appt_time'], 0, 5)) ?></td>
                <td><b><?= e($r['name'] ?? 'ไม่พบข้อมูล') ?></b><?php if (!empty($r['phone'])): ?><br><?= e($r['phone']) ?><?php endif; ?></td>
                <td><?= e($r['doctor_name']) ?></td>
                <td class="sym"><?= trim((string)$r['symptom']) !== '' ? e($r['symptom']) : '-' ?></td>
                <td><span class="pill <?= $r['paid_at'] ? '' : 'wait' ?>"><?= $r['paid_at'] ? 'แจ้งชำระแล้ว' : 'ยังไม่ชำระ' ?></span></td>
                <td><?= e($r['appt_code']) ?></td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$list): ?><tr><td colspan="7" class="empty">ไม่มีนัด<?= $tabs[$key] ?></td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
      <?php endforeach; ?>
    </section>
  </main>
</div>

<script>
document.querySelectorAll('.tab').forEach(function (tab) {
  tab.addEventListener('click', function () {
    document.querySelectorAll('.tab').forEach(function (x) { x.setAttribute('aria-pressed', x === tab); });
    document.querySelectorAll('[data-panel]').forEach(function (p) { p.hidden = p.dataset.panel !== tab.dataset.tab; });
  });
});
function filterRows() {
  var q = document.getElementById('search').value.trim().toLowerCase();
  var doc = document.getElementById('doctor').value;
  document.querySelectorAll('.item').forEach(function (r) {
    r.hidden = r.textContent.toLowerCase().indexOf(q) < 0 || (doc !== '' && r.dataset.doctor !== doc);
  });
}
document.getElementById('search').addEventListener('input', filterRows);
document.getElementById('doctor').addEventListener('change', filterRows);
</script>
<script>
var b=document.getElementById('burger'),s=document.getElementById('side');
b.addEventListener('click',function(){var o=s.classList.toggle('open');b.setAttribute('aria-expanded',o)});
document.addEventListener('click',function(e){if(window.innerWidth<=780&&s.classList.contains('open')&&!s.contains(e.target)&&e.target!==b){s.classList.remove('open');b.setAttribute('aria-expanded',false)}});
</script>
</body>
</html>