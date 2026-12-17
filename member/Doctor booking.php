<?php
// หน้าจองนัดหมอ (สมาชิกที่ล็อกอินแล้วเท่านั้น)
require_once __DIR__ . '/../Auth.php';
require_login('user');
require_once __DIR__ . '/../db.php';

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

$doctors = [];
$dbError = '';
try {
    $pdo = db();

    // เพิ่มหมอใหม่จากสมาชิก (role = doctor) เข้าตาราง doctors
    $pdo->exec("INSERT INTO doctors (user_id, name, specialty, experience, color, active)
        SELECT u.id, u.name, 'ทั่วไป', 0, '#0E6B66', 1
        FROM users u LEFT JOIN doctors d ON d.user_id = u.id
        WHERE u.role = 'doctor' AND d.id IS NULL");

    // อัปเดตชื่อให้ตรงกับข้อมูลสมาชิก
    $pdo->exec("UPDATE doctors d JOIN users u ON u.id = d.user_id SET d.name = u.name");

    // แสดงเฉพาะหมอที่มีบัญชีสมาชิกจริง
    $doctors = $pdo->query("SELECT d.id, d.name, d.specialty, d.experience, d.color
        FROM doctors d JOIN users u ON u.id = d.user_id
        WHERE u.role = 'doctor' AND d.active = 1
        ORDER BY d.specialty, d.name")->fetchAll();
} catch (PDOException $ex) {
    error_log('[doctor-booking] ' . $ex->getMessage());
    $dbError = 'โหลดรายชื่อแพทย์ไม่สำเร็จ ตรวจชื่อตาราง/คอลัมน์ และคอลัมน์ doctors.user_id';
}
$userName = $_SESSION['username'] ?? '';
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>จองนัดหมอ | คลินิกใจดี</title>
<link href="https://fonts.googleapis.com/css2?family=Prompt:wght@500;600;700&family=Sarabun:wght@400;500;600&display=swap" rel="stylesheet">
<style>
:root{--bg:#EEF6F4;--surface:#fff;--ink:#12302F;--muted:#5C7776;--line:#D5E5E1;--brand:#0E6B66;--brand-ink:#fff;--soft:#D9EEE9;--accent:#F4A340;--danger:#C2410C;--shadow:0 10px 30px rgba(14,107,102,.10)}
@media (prefers-color-scheme:dark){:root{--bg:#0C1A19;--surface:#142625;--ink:#E6F3F1;--muted:#93B0AD;--line:#244240;--brand:#3FC1B5;--brand-ink:#06201E;--soft:#1B3836;--shadow:0 10px 30px rgba(0,0,0,.35)}}
*{box-sizing:border-box}
body{margin:0;background:var(--bg);color:var(--ink);font-family:'Sarabun','Noto Sans Thai',system-ui,sans-serif;font-size:16px;line-height:1.6}
h1,h2,h3,.pf{font-family:'Prompt','Sarabun',sans-serif;margin:0}
a{color:inherit}
button,textarea{font:inherit;color:inherit}
:focus-visible{outline:3px solid var(--accent);outline-offset:2px}
.wrap{max-width:1120px;margin:0 auto;padding:0 20px}

.top{position:sticky;top:0;z-index:10;background:color-mix(in srgb,var(--bg) 88%,transparent);backdrop-filter:blur(10px);border-bottom:1px solid var(--line)}
.top .wrap{display:flex;align-items:center;gap:14px;height:64px}
.brand{display:flex;align-items:center;gap:10px;text-decoration:none;font-family:'Prompt';font-weight:600;font-size:18px}
.logo{width:38px;height:38px;border-radius:12px;background:var(--brand);color:var(--brand-ink);display:grid;place-items:center;font-size:20px}
.right{margin-left:auto;display:flex;gap:10px;align-items:center;font-size:14px;color:var(--muted)}
.btn{display:inline-block;border-radius:14px;padding:9px 18px;font-family:'Prompt';font-weight:600;font-size:14px;text-decoration:none;border:1.5px solid var(--line);background:var(--surface);cursor:pointer;color:var(--ink)}
.btn:hover{border-color:var(--brand);color:var(--brand)}
@media(max-width:560px){.right .who{display:none}}

.head{padding:30px 0 6px}
.head h1{font-size:clamp(26px,4vw,36px);font-weight:700;color:var(--brand)}
.head p{margin:4px 0 0;color:var(--muted)}

.layout{display:grid;grid-template-columns:1fr 340px;gap:20px;align-items:start;padding:18px 0 60px}
@media(max-width:940px){.layout{grid-template-columns:1fr}}

.step{background:var(--surface);border-radius:26px;padding:24px;box-shadow:var(--shadow);margin-bottom:16px}
.step h2{font-size:19px;display:flex;align-items:center;gap:12px;margin-bottom:16px}
.n{width:32px;height:32px;border-radius:50%;background:var(--soft);color:var(--brand);display:grid;place-items:center;font-family:'Prompt';font-weight:700;font-size:15px;flex:none}
.step.done .n{background:var(--brand);color:var(--brand-ink)}

.chips{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px}
.chip{border:1.5px solid var(--line);background:var(--bg);border-radius:999px;padding:6px 16px;cursor:pointer;font-weight:500;font-size:14px}
.chip:hover{border-color:var(--brand)}
.chip[aria-pressed="true"]{background:var(--brand);border-color:var(--brand);color:var(--brand-ink)}

.docs{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:12px}
.d{display:flex;gap:12px;align-items:center;text-align:left;border:2px solid var(--line);background:var(--bg);border-radius:20px;padding:12px;cursor:pointer;width:100%}
.d:hover{border-color:var(--brand)}
.d[aria-pressed="true"]{border-color:var(--brand);background:var(--soft)}
.d .av{width:50px;height:50px;border-radius:17px;display:grid;place-items:center;font-family:'Prompt';font-weight:700;font-size:19px;color:#fff;flex:none}
.d b{font-family:'Prompt';font-weight:600;font-size:15px;line-height:1.35;display:block}
.d small{display:block;color:var(--muted);font-size:13px}
.d .sp{color:var(--brand);font-weight:600}
.empty{color:var(--muted);padding:10px 0}

.days{display:flex;gap:8px;overflow-x:auto;padding:4px 2px 10px;scroll-snap-type:x proximity}
.day{flex:none;width:62px;text-align:center;border:2px solid var(--line);background:var(--bg);border-radius:16px;padding:8px 0;cursor:pointer;scroll-snap-align:start;line-height:1.3}
.day small{display:block;color:var(--muted);font-size:12px}
.day b{display:block;font-family:'Prompt';font-size:20px}
.day:hover:not(:disabled){border-color:var(--brand)}
.day[aria-pressed="true"]{background:var(--brand);border-color:var(--brand);color:var(--brand-ink)}
.day[aria-pressed="true"] small{color:inherit;opacity:.85}
.day:disabled{opacity:.4;cursor:not-allowed;text-decoration:line-through}

.grp{font-size:13px;font-weight:600;color:var(--muted);margin:4px 0 8px}
.tt{display:grid;grid-template-columns:repeat(auto-fill,minmax(88px,1fr));gap:8px;margin-bottom:12px}
.t{border:2px solid var(--line);background:var(--bg);border-radius:14px;padding:8px 0;font-weight:600;cursor:pointer;text-align:center}
.t:hover:not(:disabled){border-color:var(--brand)}
.t[aria-pressed="true"]{background:var(--brand);border-color:var(--brand);color:var(--brand-ink)}
.t:disabled{opacity:.4;cursor:not-allowed;text-decoration:line-through}
.hint{color:var(--muted);background:var(--bg);border:1.5px dashed var(--line);border-radius:14px;padding:14px;text-align:center}

textarea{width:100%;min-height:96px;resize:vertical;background:var(--bg);border:1.5px solid var(--line);border-radius:16px;padding:12px 14px}
textarea:focus{outline:3px solid var(--accent);outline-offset:1px;border-color:var(--brand)}
.count{text-align:right;font-size:12px;color:var(--muted)}

.sum{position:sticky;top:84px;background:var(--surface);border-radius:26px;padding:24px;box-shadow:var(--shadow)}
@media(max-width:940px){.sum{position:static}}
.sum h2{font-size:19px;margin-bottom:14px}
.row{display:flex;justify-content:space-between;gap:12px;padding:10px 0;border-bottom:1px solid var(--line);font-size:15px}
.row span{color:var(--muted)}
.row b{text-align:right;font-weight:600}
.row b.no{color:var(--muted);font-weight:400}
.cta{width:100%;margin-top:18px;border:0;border-radius:16px;padding:14px;font-family:'Prompt';font-weight:600;font-size:16px;background:var(--accent);color:#2B1A00;cursor:pointer;transition:.15s}
.cta:hover:not(:disabled){filter:brightness(1.06);transform:translateY(-1px)}
.cta:disabled{opacity:.45;cursor:not-allowed}
.note{font-size:13px;color:var(--muted);margin:12px 0 0}
.msg{border-radius:14px;padding:10px 14px;font-size:14px;margin-top:14px;background:#FDE7DA;color:var(--danger)}
.msg[hidden]{display:none}
.alert{background:#FDE7DA;color:var(--danger);border-radius:14px;padding:12px 16px;margin:16px 0}

.ov{position:fixed;inset:0;background:rgba(6,32,30,.55);display:grid;place-items:center;padding:20px;z-index:50}
.ov[hidden]{display:none}
.ok{background:var(--surface);border-radius:30px;padding:34px 28px;max-width:420px;width:100%;text-align:center;box-shadow:var(--shadow)}
.ok .tick{width:64px;height:64px;border-radius:50%;background:var(--brand);color:var(--brand-ink);display:grid;place-items:center;font-size:32px;margin:0 auto 14px}
.ok h2{font-size:24px;color:var(--brand)}
.code{font-family:'Prompt';font-weight:700;font-size:38px;letter-spacing:.06em;background:var(--soft);color:var(--brand);border-radius:18px;padding:10px;margin:16px 0 8px}
.ok p{margin:4px 0;color:var(--muted)}
.ok .info{color:var(--ink);font-weight:500}
.acts{display:flex;gap:10px;justify-content:center;margin-top:20px;flex-wrap:wrap}
.acts .pri{background:var(--accent);border-color:var(--accent);color:#2B1A00}
@media(prefers-reduced-motion:reduce){*{transition:none!important}}
</style>
</head>
<body>
<header class="top">
  <div class="wrap">
    <a class="brand" href="index.php"><span class="logo" aria-hidden="true">🩺</span>คลินิกใจดี</a>
    <div class="right">
      <span class="who">สวัสดี <?= e($userName) ?></span>
      <a class="btn" href="index.php">หน้าแรก</a>
      <a class="btn" href="logout.php" onclick="return confirm('ต้องการออกจากระบบ?')">ออกจากระบบ</a>
    </div>
  </div>
</header>

<main class="wrap">
  <div class="head">
    <h1>จองนัดหมอ</h1>
    <p>เลือกแพทย์ วัน และเวลา แล้วรับรหัสนัดหมายทันที</p>
  </div>

  <?php if ($dbError): ?><div class="alert" role="alert"><?= e($dbError) ?></div><?php endif; ?>

  <div class="layout">
    <div>
      <section class="step" id="s1">
        <h2><span class="n">1</span>เลือกแพทย์</h2>
        <div class="chips" id="specs" role="group" aria-label="กรองตามสาขา"></div>
        <div class="docs" id="docs"></div>
      </section>

      <section class="step" id="s2">
        <h2><span class="n">2</span>เลือกวันที่</h2>
        <div class="days" id="days" role="group" aria-label="เลือกวันที่"></div>
        <p class="note" style="margin-top:2px">วันที่ขีดฆ่าคือแพทย์ยังไม่เปิดเวลาตรวจ · จองล่วงหน้าได้ 30 วัน (แสดง 14 วันถัดไป)</p>
      </section>

      <section class="step" id="s3">
        <h2><span class="n">3</span>เลือกเวลา</h2>
        <div id="times"><div class="hint">เลือกแพทย์และวันที่ก่อน เพื่อดูเวลาว่าง</div></div>
      </section>

      <section class="step" id="s4">
        <h2><span class="n">4</span>อาการหรือหมายเหตุ <small style="font-family:'Sarabun';font-weight:400;color:var(--muted);font-size:14px">(ไม่บังคับ)</small></h2>
        <textarea id="symptom" maxlength="500" placeholder="เช่น ปวดหัวมา 3 วัน มีไข้ต่ำ ๆ"></textarea>
        <div class="count"><span id="cnt">0</span>/500</div>
      </section>
    </div>

    <aside class="sum" aria-label="สรุปการจอง">
      <h2>สรุปการจอง</h2>
      <div class="row"><span>แพทย์</span><b id="sDoc" class="no">ยังไม่ได้เลือก</b></div>
      <div class="row"><span>สาขา</span><b id="sSpec" class="no">-</b></div>
      <div class="row"><span>วันที่</span><b id="sDate" class="no">ยังไม่ได้เลือก</b></div>
      <div class="row"><span>เวลา</span><b id="sTime" class="no">ยังไม่ได้เลือก</b></div>
      <div class="msg" id="msg" role="alert" hidden></div>
      <button class="cta" id="go" type="button" disabled>ยืนยันการจอง</button>
      <p class="note">แสดงรหัสนัดหมายที่เคาน์เตอร์ก่อนถึงเวลานัด 15 นาที</p>
    </aside>
  </div>
</main>

<script>
var DOCTORS = <?= json_encode($doctors, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
var $ = function (i) { return document.getElementById(i); };
var st = { spec: 'all', doctor: null, date: null, time: null, open: null };
var DAYS_FULL = ['อาทิตย์','จันทร์','อังคาร','พุธ','พฤหัสบดี','ศุกร์','เสาร์'];
var DAYS_SHORT = ['อา.','จ.','อ.','พ.','พฤ.','ศ.','ส.'];
var MONTHS = ['ม.ค.','ก.พ.','มี.ค.','เม.ย.','พ.ค.','มิ.ย.','ก.ค.','ส.ค.','ก.ย.','ต.ค.','พ.ย.','ธ.ค.'];

function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); }
function ymd(d) { return d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2); }
function parseYmd(s) { var p = s.split('-'); return new Date(+p[0], +p[1] - 1, +p[2]); }
function fullDate(s) { var d = parseYmd(s); return 'วัน' + DAYS_FULL[d.getDay()] + 'ที่ ' + d.getDate() + ' ' + MONTHS[d.getMonth()] + ' ' + (d.getFullYear() + 543); }
function initial(n) { return n.replace(/^(นพ\.|พญ\.|ทพ\.|ทพญ\.)\s*/, '').replace(/^[เแโใไ]/, '').charAt(0); }
function showMsg(t) { var m = $('msg'); m.textContent = t || ''; m.hidden = !t; }
var NETERR = 'เชื่อมต่อเซิร์ฟเวอร์ไม่ได้ ตรวจว่าเปิด Apache และ MySQL แล้ว';
// เรียก API แล้วแปลงเป็น JSON ถ้าเซิร์ฟเวอร์ตอบอย่างอื่น จะบอก HTTP status และข้อความที่ตอบกลับมา
function api(url, opts) {
  opts = opts || {}; opts.credentials = 'same-origin';
  return fetch(url, opts).then(function (r) {
    return r.text().then(function (t) {
      try { return JSON.parse(t); } catch (e) {
        var snip = t.replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim().slice(0, 140);
        throw new Error('เรียก ' + url.split('?')[0] + ' ได้ HTTP ' + r.status + ' แต่ตอบกลับไม่ใช่ JSON' + (snip ? ': ' + snip : ' (ตอบกลับว่าง ดู error log ของ Apache)'));
      }
    });
  });
}
function errText(err) { return err && err.message && err.message.indexOf('เรียก ') === 0 ? err.message : NETERR; }

/* 1) แพทย์ */
function renderSpecs() {
  var specs = ['all'];
  DOCTORS.forEach(function (d) { if (specs.indexOf(d.specialty) < 0) specs.push(d.specialty); });
  $('specs').innerHTML = specs.map(function (s) {
    return '<button type="button" class="chip" data-spec="' + esc(s) + '" aria-pressed="' + (st.spec === s) + '">' + (s === 'all' ? 'ทั้งหมด' : esc(s)) + '</button>';
  }).join('');
}
function renderDoctors() {
  var list = DOCTORS.filter(function (d) { return st.spec === 'all' || d.specialty === st.spec; });
  if (!list.length) { $('docs').innerHTML = '<div class="empty">ยังไม่มีรายชื่อแพทย์</div>'; return; }
  $('docs').innerHTML = list.map(function (d) {
    return '<button type="button" class="d" data-id="' + d.id + '" aria-pressed="' + (st.doctor && st.doctor.id === d.id) + '">' +
      '<span class="av" style="background:' + esc(d.color) + '" aria-hidden="true">' + esc(initial(d.name)) + '</span>' +
      '<span><b>' + esc(d.name) + '</b><small class="sp">' + esc(d.specialty) + '</small><small>ประสบการณ์ ' + esc(d.experience) + ' ปี</small></span></button>';
  }).join('');
}

/* 2) วัน */
function renderDays() {
  var html = '';
  for (var i = 0; i < 14; i++) {
    var d = new Date(); d.setHours(0, 0, 0, 0); d.setDate(d.getDate() + i);
    var k = ymd(d), off = st.open ? !st.open[k] : d.getDay() === 0;
    html += '<button type="button" class="day" data-date="' + k + '"' + (off ? ' disabled' : '') + ' aria-pressed="' + (st.date === k) + '">' +
      '<small>' + (i === 0 ? 'วันนี้' : DAYS_SHORT[d.getDay()]) + '</small><b>' + d.getDate() + '</b><small>' + MONTHS[d.getMonth()] + '</small></button>';
  }
  $('days').innerHTML = html;
}

/* 3) เวลา */
function renderTimes(slots) {
  var box = $('times');
  if (!slots) { box.innerHTML = '<div class="hint">เลือกแพทย์และวันที่ก่อน เพื่อดูเวลาว่าง</div>'; return; }
  function grp(label, arr) {
    return '<div class="grp">' + label + '</div><div class="tt">' + arr.map(function (s) {
      var dis = s.taken || s.past;
      return '<button type="button" class="t" data-time="' + s.t + '"' + (dis ? ' disabled' : '') + ' aria-pressed="' + (st.time === s.t) + '">' + s.t + '</button>';
    }).join('') + '</div>';
  }
  var am = slots.filter(function (s) { return s.t < '12:00'; });
  var pm = slots.filter(function (s) { return s.t >= '12:00'; });
  var free = slots.filter(function (s) { return !s.taken && !s.past; }).length;
  box.innerHTML = (free ? '' : '<div class="hint" style="margin-bottom:12px">วันนี้เต็มแล้ว ลองเลือกวันอื่น</div>') + grp('ช่วงเช้า', am) + grp('ช่วงบ่าย', pm);
}
function loadSlots() {
  st.time = null; updateSummary();
  if (!st.doctor || !st.date) { renderTimes(null); return; }
  $('times').innerHTML = '<div class="hint">กำลังโหลดเวลาว่าง...</div>';
  var want = st.doctor.id + '|' + st.date;
  api('booking_api.php?action=slots&doctor_id=' + st.doctor.id + '&date=' + st.date)
    .then(function (d) {
      if (want !== (st.doctor && st.doctor.id) + '|' + st.date) return;
      if (d.login) { location.href = 'login.php'; return; }
      if (!d.ok) { $('times').innerHTML = '<div class="hint">' + esc(d.message) + '</div>'; return; }
      renderTimes(d.slots);
    })
    .catch(function (err) { $('times').innerHTML = '<div class="hint">โหลดเวลาว่างไม่ได้: ' + esc(errText(err)) + '</div>'; });
}

/* วันที่แพทย์เปิดตรวจ (มาจากเวลาที่ admin สร้างไว้) */
function loadDays() {
  st.open = null; renderDays(); loadSlots();
  if (!st.doctor) return;
  var id = st.doctor.id;
  api('booking_api.php?action=days&doctor_id=' + id).then(function (d) {
    if (!st.doctor || st.doctor.id !== id) return;
    if (d.login) { location.href = 'login.php'; return; }
    if (!d.ok) return;
    st.open = {}; d.days.forEach(function (x) { st.open[x.date] = x.free; });
    if (st.date && !st.open[st.date]) st.date = null;
    renderDays(); loadSlots();
    if (!d.days.length) { $('times').innerHTML = '<div class="hint">แพทย์ท่านนี้ยังไม่เปิดเวลาตรวจในช่วง 30 วันนี้ กรุณาเลือกแพทย์ท่านอื่น</div>'; }
  }).catch(function () { /* โหลดวันไม่ได้ ก็ยังเลือกวันได้ตามเดิม */ });
}

/* สรุป */
function setRow(id, text) { var el = $(id); el.textContent = text || (id === 'sSpec' ? '-' : 'ยังไม่ได้เลือก'); el.className = text ? '' : 'no'; }
function updateSummary() {
  setRow('sDoc', st.doctor && st.doctor.name);
  setRow('sSpec', st.doctor && st.doctor.specialty);
  setRow('sDate', st.date && fullDate(st.date));
  setRow('sTime', st.time && (st.time + ' น.'));
  $('s1').classList.toggle('done', !!st.doctor);
  $('s2').classList.toggle('done', !!st.date);
  $('s3').classList.toggle('done', !!st.time);
  $('go').disabled = !(st.doctor && st.date && st.time);
}

/* เหตุการณ์ */
document.addEventListener('click', function (e) {
  var b;
  if ((b = e.target.closest('[data-spec]'))) { st.spec = b.dataset.spec; renderSpecs(); renderDoctors(); return; }
  if ((b = e.target.closest('.d[data-id]'))) {
    st.doctor = DOCTORS.filter(function (d) { return String(d.id) === b.dataset.id; })[0] || null;
    renderDoctors(); showMsg(''); loadDays(); return;
  }
  if ((b = e.target.closest('.day[data-date]'))) { st.date = b.dataset.date; renderDays(); showMsg(''); loadSlots(); return; }
  if ((b = e.target.closest('.t[data-time]'))) {
    st.time = b.dataset.time; showMsg('');
    document.querySelectorAll('.t').forEach(function (x) { x.setAttribute('aria-pressed', x.dataset.time === st.time); });
    updateSummary(); return;
  }
});
$('symptom').addEventListener('input', function () { $('cnt').textContent = this.value.length; });

$('go').addEventListener('click', function () {
  var btn = this; showMsg('');
  btn.disabled = true; btn.textContent = 'กำลังจอง...';
  api('booking_api.php', {
    method: 'POST', headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ action: 'book', doctor_id: st.doctor.id, date: st.date, time: st.time, symptom: $('symptom').value })
  }).then(function (d) {
    btn.textContent = 'ยืนยันการจอง';
    if (d.login) { location.href = 'login.php'; return; }
    if (!d.ok) { showMsg(d.message); if (d.slotTaken) loadSlots(); else updateSummary(); return; }
    location.href = 'payment.php?code=' + encodeURIComponent(d.appointment.code);
  }).catch(function (err) {
    btn.textContent = 'ยืนยันการจอง'; updateSummary();
    showMsg(errText(err));
  });
});
renderSpecs(); renderDoctors(); renderDays(); renderTimes(null); updateSummary();
</script>
</body>
</html>