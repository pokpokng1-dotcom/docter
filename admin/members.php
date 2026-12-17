<?php
// หน้าจัดการสมาชิก (วางไว้ที่ admin/members.php)
require_once __DIR__ . '/../auth.php';
require_login('admin');
require_once __DIR__ . '/../db.php';

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

$thaiMonths = ['', 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
function thaiDateTime(string $s, array $m): string {
    $t = strtotime($s);
    return (int)date('j', $t) . ' ' . $m[(int)date('n', $t)] . ' ' . (substr((string)((int)date('Y', $t) + 543), -2)) . ' · ' . date('H:i', $t);
}

$dbError = '';
$members = [];
$myId = (int)($_SESSION['user_id'] ?? 0);

try {
    $pdo = db();
    $members = $pdo->query(
        "SELECT id, name, tel, email, avatar, role, created_at FROM users ORDER BY id DESC"
    )->fetchAll();
} catch (PDOException $ex) {
    error_log('[admin/members] ' . $ex->getMessage());
    $dbError = 'โหลดข้อมูลไม่สำเร็จ ตรวจว่าตาราง users และค่าใน db.php ถูกต้อง';
}

$adminName = $_SESSION['username'] ?? 'ผู้ดูแลระบบ';
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>จัดการสมาชิก | คลินิกใจดี</title>
<link href="https://fonts.googleapis.com/css2?family=Prompt:wght@500;600;700&family=Sarabun:wght@400;500;600&display=swap" rel="stylesheet">
<style>
:root{--bg:#EEF6F4;--surface:#fff;--ink:#12302F;--muted:#5C7776;--line:#D5E5E1;--brand:#0E6B66;--brand-ink:#fff;--soft:#D9EEE9;--accent:#F4A340;--danger:#C2410C;--shadow:0 6px 20px rgba(14,107,102,.08)}
@media (prefers-color-scheme:dark){:root{--bg:#0C1A19;--surface:#142625;--ink:#E6F3F1;--muted:#93B0AD;--line:#244240;--brand:#3FC1B5;--brand-ink:#06201E;--soft:#1B3836;--shadow:0 6px 20px rgba(0,0,0,.35)}}
*{box-sizing:border-box}
body{margin:0;background:var(--bg);color:var(--ink);font-family:'Sarabun','Noto Sans Thai',system-ui,sans-serif;font-size:16px;line-height:1.6}
h1,h2,h3{font-family:'Prompt','Sarabun',sans-serif;margin:0}
a{color:inherit}
button,input,select{font:inherit}
:focus-visible{outline:3px solid var(--accent);outline-offset:2px}

.app{display:grid;grid-template-columns:250px 1fr;min-height:100vh}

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

main{padding:28px 32px;min-width:0}
.top{display:flex;justify-content:space-between;align-items:flex-start;gap:16px;flex-wrap:wrap;margin-bottom:22px}
.top h1{font-size:26px;color:var(--brand)}
.top p{margin:2px 0 0;color:var(--muted)}
.burger{display:none;border:1.5px solid var(--line);background:var(--surface);color:var(--ink);border-radius:12px;padding:8px 14px;font:inherit;font-weight:600;cursor:pointer}

.alert{background:#FDE7DA;color:var(--danger);border-radius:14px;padding:12px 16px;margin-bottom:18px;font-size:14px}

.card{background:var(--surface);border-radius:20px;padding:22px;box-shadow:var(--shadow);border:1px solid var(--line)}
.card-head{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:16px}
.search{position:relative;max-width:280px;flex:1}
.search input{width:100%;padding:10px 14px;border-radius:12px;border:1.5px solid var(--line);background:var(--bg)}
.count{font-size:13px;color:var(--muted)}

.tbl{overflow-x:auto}
table{width:100%;border-collapse:collapse;font-size:14px}
th{text-align:left;color:var(--muted);font-weight:600;padding:10px;border-bottom:1.5px solid var(--line);white-space:nowrap}
td{padding:11px 10px;border-bottom:1px solid var(--line);white-space:nowrap;vertical-align:middle}
tr:last-child td{border-bottom:0}
.who{display:flex;align-items:center;gap:10px}
.av{width:32px;height:32px;border-radius:50%;object-fit:cover;background:var(--soft)}
.av-fallback{display:inline-grid;place-items:center;width:32px;height:32px;border-radius:50%;background:var(--soft);color:var(--brand);font-weight:700;font-size:13px}
.role{display:inline-block;font-size:12px;padding:3px 10px;border-radius:999px;font-weight:600}
.role.user{background:var(--soft);color:var(--brand)}
.role.admin{background:#FDE7DA;color:var(--danger)}
.role.doctor{background:#DDEBFF;color:#1D4ED8}
.empty{color:var(--muted);text-align:center;padding:28px 0}

.acts{display:flex;gap:6px}
.ibtn{border:1.5px solid var(--line);background:var(--surface);color:var(--ink);border-radius:10px;padding:6px 10px;font-size:13px;cursor:pointer}
.ibtn:hover{background:var(--bg)}
.ibtn.danger{color:var(--danger);border-color:#f3c4ab}
.ibtn.danger:hover{background:#FDE7DA}
.ibtn:disabled{opacity:.4;cursor:not-allowed}

/* modal */
.overlay{position:fixed;inset:0;background:rgba(10,20,19,.45);display:none;align-items:center;justify-content:center;padding:20px;z-index:50}
.overlay.show{display:flex}
.modal{background:var(--surface);border-radius:20px;padding:24px;width:100%;max-width:420px;box-shadow:var(--shadow)}
.modal h3{font-size:18px;margin-bottom:16px}
.field{margin-bottom:14px}
label{display:block;font-size:13px;font-weight:600;color:var(--muted);margin-bottom:6px}
input[type=text],input[type=email],select{width:100%;padding:10px 12px;border:1.5px solid var(--line);border-radius:10px;background:var(--bg);color:var(--ink)}
input:focus,select:focus{outline:3px solid var(--accent);outline-offset:1px;border-color:var(--brand)}
.modal-acts{display:flex;justify-content:flex-end;gap:8px;margin-top:18px}
.btn{border:0;border-radius:12px;padding:10px 18px;font-family:'Prompt';font-weight:600;font-size:14px;cursor:pointer}
.btn.primary{background:var(--accent);color:#2B1A00}
.btn.primary:hover{filter:brightness(1.06)}
.btn.ghost{background:var(--bg);color:var(--ink);border:1.5px solid var(--line)}
.modal .msg{font-size:13px;margin-top:4px;padding:8px 12px;border-radius:10px;display:none}
.modal .msg.ok{background:var(--soft);color:var(--brand);display:block}
.modal .msg.err{background:#FDE7DA;color:var(--danger);display:block}
.modal .newpass{font-family:monospace;font-size:16px;background:var(--bg);border:1px dashed var(--line);border-radius:10px;padding:10px 12px;text-align:center;letter-spacing:1px;user-select:all}

@media(max-width:900px){ th:nth-child(4),td:nth-child(4){display:none} }
@media(max-width:780px){
  .app{grid-template-columns:1fr}
  .side{position:fixed;inset:0 auto 0 0;width:260px;height:100vh;z-index:10;transform:translateX(-100%);transition:transform .2s}
  .side.open{transform:none}
  .burger{display:inline-block}
  main{padding:20px 16px}
  th:nth-child(5),td:nth-child(5){display:none}
}
@media(prefers-reduced-motion:reduce){*{transition:none!important}}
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
        <h1>จัดการสมาชิก</h1>
        <p>ดูและแก้ไขข้อมูลบัญชีผู้ใช้ทั้งหมดในระบบ</p>
      </div>
      <button class="burger" type="button" id="burger" aria-controls="side" aria-expanded="false">☰ เมนู</button>
    </div>

    <?php if ($dbError): ?><div class="alert" role="alert"><?= e($dbError) ?></div><?php endif; ?>

    <section class="card">
      <div class="card-head">
        <div class="search">
          <input type="text" id="search" placeholder="ค้นหาชื่อ, เบอร์โทร หรืออีเมล...">
        </div>
        <div class="count"><?= count($members) ?> บัญชีทั้งหมด</div>
      </div>

      <div class="tbl">
        <table id="tbl">
          <thead>
            <tr><th>สมาชิก</th><th>เบอร์โทร</th><th>อีเมล</th><th>บทบาท</th><th>สมัครเมื่อ</th><th>จัดการ</th></tr>
          </thead>
          <tbody>
          <?php foreach ($members as $m): ?>
            <tr data-row
                data-id="<?= (int)$m['id'] ?>"
                data-name="<?= e($m['name']) ?>"
                data-tel="<?= e($m['tel']) ?>"
                data-email="<?= e($m['email']) ?>"
                data-role="<?= e($m['role']) ?>"
                data-search="<?= e(mb_strtolower($m['name'].' '.$m['tel'].' '.$m['email'])) ?>">
              <td>
                <div class="who">
                  <?php if (!empty($m['avatar'])): ?>
                    <img class="av" src="../uploads/avatars/<?= rawurlencode($m['avatar']) ?>" alt="">
                  <?php else: ?>
                    <span class="av-fallback"><?= e(mb_substr($m['name'], 0, 1)) ?></span>
                  <?php endif; ?>
                  <span><?= e($m['name']) ?></span>
                </div>
              </td>
              <td><?= e($m['tel']) ?></td>
              <td><?= e($m['email']) ?></td>
              <?php
                $roleLabels = ['admin' => 'ผู้ดูแลระบบ', 'doctor' => 'หมอ', 'user' => 'สมาชิก'];
                $roleKey = isset($roleLabels[$m['role']]) ? $m['role'] : 'user';
              ?>
              <td><span class="role <?= $roleKey ?>"><?= $roleLabels[$roleKey] ?></span></td>
              <td><?= e(thaiDateTime($m['created_at'], $thaiMonths)) ?></td>
              <td>
                <div class="acts">
                  <button class="ibtn" data-edit title="แก้ไขข้อมูล">✏️ แก้ไข</button>
                  <button class="ibtn" data-reset title="รีเซ็ตรหัสผ่าน">🔑 รีเซ็ต</button>
                  <button class="ibtn danger" data-del <?= (int)$m['id'] === $myId ? 'disabled title="ลบบัญชีตัวเองไม่ได้"' : '' ?>>🗑️ ลบ</button>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$members): ?><tr><td colspan="6" class="empty">ยังไม่มีสมาชิกในระบบ</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>
  </main>
</div>

<!-- Modal: แก้ไขข้อมูล -->
<div class="overlay" id="editOverlay">
  <div class="modal">
    <h3>แก้ไขข้อมูลสมาชิก</h3>
    <form id="editForm">
      <input type="hidden" id="editId">
      <div class="field"><label for="editName">ชื่อ-นามสกุล</label><input type="text" id="editName" required maxlength="100"></div>
      <div class="field"><label for="editTel">เบอร์โทร</label><input type="text" id="editTel" maxlength="20"></div>
      <div class="field"><label for="editEmail">อีเมล</label><input type="email" id="editEmail" required maxlength="150"></div>
      <div class="field">
        <label for="editRole">บทบาท</label>
        <select id="editRole">
          <option value="user">สมาชิก</option>
          <option value="admin">ผู้ดูแลระบบ</option>
          <option value="doctor">หมอ</option>
        </select>
      </div>
      <div class="msg" id="editMsg"></div>
      <div class="modal-acts">
        <button type="button" class="btn ghost" data-close>ยกเลิก</button>
        <button type="submit" class="btn primary">บันทึก</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal: รีเซ็ตรหัสผ่าน -->
<div class="overlay" id="resetOverlay">
  <div class="modal">
    <h3>รีเซ็ตรหัสผ่าน</h3>
    <p id="resetWho" style="color:var(--muted);font-size:14px;margin-bottom:14px"></p>
    <div id="resetBefore">
      <p style="font-size:14px;margin-bottom:14px">ระบบจะสุ่มรหัสผ่านใหม่ให้ทันที กรุณาแจ้งรหัสนี้ให้สมาชิกเปลี่ยนเองภายหลัง</p>
      <div class="modal-acts">
        <button type="button" class="btn ghost" data-close>ยกเลิก</button>
        <button type="button" class="btn primary" id="confirmReset">สุ่มรหัสผ่านใหม่</button>
      </div>
    </div>
    <div id="resetAfter" style="display:none">
      <label>รหัสผ่านใหม่ (คัดลอกแล้วส่งให้สมาชิก)</label>
      <div class="newpass" id="newPassBox"></div>
      <div class="modal-acts">
        <button type="button" class="btn primary" data-close>เสร็จสิ้น</button>
      </div>
    </div>
    <div class="msg" id="resetMsg"></div>
  </div>
</div>

<!-- Modal: ยืนยันลบ -->
<div class="overlay" id="delOverlay">
  <div class="modal">
    <h3>ลบบัญชีสมาชิก</h3>
    <p id="delWho" style="color:var(--muted);font-size:14px;margin-bottom:14px"></p>
    <p style="font-size:14px;color:var(--danger)">การลบนี้ไม่สามารถย้อนกลับได้</p>
    <div class="msg" id="delMsg"></div>
    <div class="modal-acts">
      <button type="button" class="btn ghost" data-close>ยกเลิก</button>
      <button type="button" class="btn primary" id="confirmDel" style="background:var(--danger);color:#fff">ลบบัญชี</button>
    </div>
  </div>
</div>

<script>
var b=document.getElementById('burger'),s=document.getElementById('side');
b.addEventListener('click',function(){var o=s.classList.toggle('open');b.setAttribute('aria-expanded',o)});
document.addEventListener('click',function(e){if(window.innerWidth<=780&&s.classList.contains('open')&&!s.contains(e.target)&&e.target!==b){s.classList.remove('open');b.setAttribute('aria-expanded',false)}});

const API = 'members_api.php';
function $(id){ return document.getElementById(id); }

// ---- ค้นหา ----
$('search').addEventListener('input', function(){
  var q = this.value.trim().toLowerCase();
  document.querySelectorAll('tr[data-row]').forEach(function(tr){
    tr.style.display = tr.dataset.search.indexOf(q) === -1 ? 'none' : '';
  });
});

function closeAll(){
  document.querySelectorAll('.overlay').forEach(function(o){ o.classList.remove('show'); });
}
document.querySelectorAll('[data-close]').forEach(function(btn){
  btn.addEventListener('click', closeAll);
});
document.querySelectorAll('.overlay').forEach(function(o){
  o.addEventListener('click', function(e){ if(e.target === o) closeAll(); });
});

// ---- แก้ไขข้อมูล ----
let currentRow = null;
document.querySelectorAll('[data-edit]').forEach(function(btn){
  btn.addEventListener('click', function(){
    const tr = btn.closest('tr');
    currentRow = tr;
    $('editId').value = tr.dataset.id;
    $('editName').value = tr.dataset.name;
    $('editTel').value = tr.dataset.tel;
    $('editEmail').value = tr.dataset.email;
    $('editRole').value = tr.dataset.role;
    $('editMsg').className = 'msg';
    $('editOverlay').classList.add('show');
  });
});

$('editForm').addEventListener('submit', async function(e){
  e.preventDefault();
  const msg = $('editMsg');
  const payload = {
    action: 'update_member',
    id: $('editId').value,
    name: $('editName').value.trim(),
    tel: $('editTel').value.trim(),
    email: $('editEmail').value.trim(),
    role: $('editRole').value,
  };
  try {
    const res = await fetch(API, { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify(payload) });
    const data = await res.json();
    msg.textContent = data.message;
    msg.className = 'msg ' + (data.ok ? 'ok' : 'err');
    if (data.ok) { setTimeout(function(){ location.reload(); }, 500); }
  } catch(err){
    msg.textContent = 'เชื่อมต่อเซิร์ฟเวอร์ไม่สำเร็จ';
    msg.className = 'msg err';
  }
});

// ---- รีเซ็ตรหัสผ่าน ----
let resetId = null;
document.querySelectorAll('[data-reset]').forEach(function(btn){
  btn.addEventListener('click', function(){
    const tr = btn.closest('tr');
    resetId = tr.dataset.id;
    $('resetWho').textContent = 'สมาชิก: ' + tr.dataset.name + ' (' + tr.dataset.email + ')';
    $('resetBefore').style.display = '';
    $('resetAfter').style.display = 'none';
    $('resetMsg').className = 'msg';
    $('resetOverlay').classList.add('show');
  });
});

$('confirmReset').addEventListener('click', async function(){
  const msg = $('resetMsg');
  try {
    const res = await fetch(API, { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ action:'reset_password', id: resetId }) });
    const data = await res.json();
    if (data.ok) {
      $('newPassBox').textContent = data.new_password;
      $('resetBefore').style.display = 'none';
      $('resetAfter').style.display = '';
    } else {
      msg.textContent = data.message;
      msg.className = 'msg err';
    }
  } catch(err){
    msg.textContent = 'เชื่อมต่อเซิร์ฟเวอร์ไม่สำเร็จ';
    msg.className = 'msg err';
  }
});

// ---- ลบสมาชิก ----
let delId = null;
document.querySelectorAll('[data-del]').forEach(function(btn){
  btn.addEventListener('click', function(){
    if (btn.disabled) return;
    const tr = btn.closest('tr');
    delId = tr.dataset.id;
    $('delWho').textContent = 'สมาชิก: ' + tr.dataset.name + ' (' + tr.dataset.email + ')';
    $('delMsg').className = 'msg';
    $('delOverlay').classList.add('show');
  });
});

$('confirmDel').addEventListener('click', async function(){
  const msg = $('delMsg');
  try {
    const res = await fetch(API, { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ action:'delete_member', id: delId }) });
    const data = await res.json();
    if (data.ok) {
      location.reload();
    } else {
      msg.textContent = data.message;
      msg.className = 'msg err';
    }
  } catch(err){
    msg.textContent = 'เชื่อมต่อเซิร์ฟเวอร์ไม่สำเร็จ';
    msg.className = 'msg err';
  }
});
</script>
</body>
</html>