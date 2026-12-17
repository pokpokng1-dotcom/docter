<?php
// หน้าโปรไฟล์ของผู้ดูแลระบบ (วางไว้ที่ admin/profile.php)
require_once __DIR__ . '/../auth.php';
require_login('admin');
require_once __DIR__ . '/../db.php';

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

$pdo = db();
$stmt = $pdo->prepare('SELECT id, name, tel, email, avatar, role FROM users WHERE id = ? LIMIT 1');
$stmt->execute([$_SESSION['user_id']]);
$admin = $stmt->fetch();

if (!$admin) {
    header('Location: ../login.html');
    exit;
}

$avatarUrl = !empty($admin['avatar'])
    ? '../uploads/avatars/' . rawurlencode($admin['avatar'])
    : '../assets/default-avatar.png'; // แก้ path รูป default ให้ตรงกับโปรเจกต์คุณ

$adminName = $_SESSION['username'] ?? $admin['name'];
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>โปรไฟล์ของฉัน | คลินิกใจดี</title>
<link href="https://fonts.googleapis.com/css2?family=Prompt:wght@500;600;700&family=Sarabun:wght@400;500;600&display=swap" rel="stylesheet">
<style>
:root{--bg:#EEF6F4;--surface:#fff;--ink:#12302F;--muted:#5C7776;--line:#D5E5E1;--brand:#0E6B66;--brand-ink:#fff;--soft:#D9EEE9;--accent:#F4A340;--danger:#C2410C;--success:#0E6B66;--shadow:0 6px 20px rgba(14,107,102,.08)}
@media (prefers-color-scheme:dark){:root{--bg:#0C1A19;--surface:#142625;--ink:#E6F3F1;--muted:#93B0AD;--line:#244240;--brand:#3FC1B5;--brand-ink:#06201E;--soft:#1B3836;--shadow:0 6px 20px rgba(0,0,0,.35)}}
*{box-sizing:border-box}
body{margin:0;background:var(--bg);color:var(--ink);font-family:'Sarabun','Noto Sans Thai',system-ui,sans-serif;font-size:16px;line-height:1.6}
h1,h2,h3{font-family:'Prompt','Sarabun',sans-serif;margin:0}
a{color:inherit}
button,input{font:inherit}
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

.wrap{max-width:640px;display:flex;flex-direction:column;gap:18px}
.card{background:var(--surface);border-radius:20px;padding:22px;box-shadow:var(--shadow);border:1px solid var(--line)}

.profile-head{display:flex;align-items:center;gap:18px}
.avatar-wrap{position:relative;width:88px;height:88px;flex-shrink:0}
.avatar-wrap img{width:88px;height:88px;border-radius:50%;object-fit:cover;border:2px solid var(--line);background:var(--soft)}
.avatar-edit-btn{position:absolute;bottom:0;right:0;width:30px;height:30px;border-radius:50%;background:var(--brand);color:#fff;border:2px solid var(--surface);display:flex;align-items:center;justify-content:center;cursor:pointer;font-size:14px}
.avatar-edit-btn:hover{filter:brightness(1.1)}
.who b{font-size:18px;font-family:'Prompt';display:block}
.who span{color:var(--muted);font-size:14px}
.role-badge{display:inline-block;margin-top:6px;font-size:12px;padding:2px 10px;border-radius:999px;background:var(--soft);color:var(--brand);font-weight:600}

.section-title{font-size:16px;font-weight:700;font-family:'Prompt';margin:0 0 16px}
label{display:block;font-size:13px;font-weight:600;color:var(--muted);margin-bottom:6px}
.field{margin-bottom:14px}
.row2{display:grid;grid-template-columns:1fr 1fr;gap:14px}
@media(max-width:480px){.row2{grid-template-columns:1fr}}
input[type=text],input[type=email],input[type=password]{width:100%;color:var(--ink);background:var(--bg);border:1.5px solid var(--line);border-radius:12px;padding:11px 13px}
input:focus{outline:3px solid var(--accent);outline-offset:1px;border-color:var(--brand)}
.hint{font-size:12px;color:var(--muted);margin-top:4px}

button.primary{border:0;border-radius:14px;padding:12px 20px;font-family:'Prompt';font-weight:600;font-size:15px;background:var(--accent);color:#2B1A00;cursor:pointer;transition:.15s}
button.primary:hover{filter:brightness(1.06)}
button.primary:disabled{opacity:.6;cursor:not-allowed}

.msg{font-size:13px;margin-top:10px;padding:9px 13px;border-radius:12px;display:none}
.msg.ok{background:var(--soft);color:var(--brand);display:block}
.msg.err{background:#FDE7DA;color:var(--danger);display:block}

@media(max-width:780px){
  .app{grid-template-columns:1fr}
  .side{position:fixed;inset:0 auto 0 0;width:260px;height:100vh;z-index:10;transform:translateX(-100%);transition:transform .2s}
  .side.open{transform:none}
  .burger{display:inline-block}
  main{padding:20px 16px}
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
        <h1>โปรไฟล์ของฉัน</h1>
        <p>แก้ไขข้อมูลส่วนตัวและรหัสผ่านของผู้ดูแลระบบ</p>
      </div>
      <button class="burger" type="button" id="burger" aria-controls="side" aria-expanded="false">☰ เมนู</button>
    </div>

    <div class="wrap">

      <div class="card profile-head">
        <div class="avatar-wrap">
          <img id="avatarPreview" src="<?= e($avatarUrl) ?>" alt="รูปโปรไฟล์">
          <div class="avatar-edit-btn" id="avatarEditBtn" title="เปลี่ยนรูป">✎</div>
          <input type="file" id="avatarInput" accept="image/png,image/jpeg,image/webp" hidden>
        </div>
        <div class="who">
          <b><?= e($admin['name']) ?></b>
          <span><?= e($admin['email']) ?><?= $admin['tel'] ? ' · ' . e($admin['tel']) : '' ?></span>
          <span class="role-badge">ผู้ดูแลระบบ</span>
        </div>
      </div>

      <div class="card">
        <p class="section-title">แก้ไขข้อมูลส่วนตัว</p>
        <form id="profileForm">
          <div class="field">
            <label for="name">ชื่อ-นามสกุล</label>
            <input type="text" id="name" name="name" value="<?= e($admin['name']) ?>" required maxlength="100">
          </div>
          <div class="row2">
            <div class="field">
              <label for="tel">เบอร์โทร</label>
              <input type="text" id="tel" name="tel" value="<?= e($admin['tel']) ?>" maxlength="20">
            </div>
            <div class="field">
              <label for="email">อีเมล</label>
              <input type="email" id="email" name="email" value="<?= e($admin['email']) ?>" required maxlength="150">
            </div>
          </div>
          <button type="submit" class="primary">บันทึกข้อมูล</button>
          <div class="msg" id="profileMsg"></div>
        </form>
      </div>

      <div class="card">
        <p class="section-title">เปลี่ยนรหัสผ่าน</p>
        <form id="passwordForm">
          <div class="field">
            <label for="currentPw">รหัสผ่านปัจจุบัน</label>
            <input type="password" id="currentPw" name="current_password" required autocomplete="current-password">
          </div>
          <div class="row2">
            <div class="field">
              <label for="newPw">รหัสผ่านใหม่</label>
              <input type="password" id="newPw" name="new_password" required minlength="8" autocomplete="new-password">
            </div>
            <div class="field">
              <label for="confirmPw">ยืนยันรหัสผ่านใหม่</label>
              <input type="password" id="confirmPw" name="confirm_password" required minlength="8" autocomplete="new-password">
            </div>
          </div>
          <p class="hint">อย่างน้อย 8 ตัวอักษร</p>
          <button type="submit" class="primary">เปลี่ยนรหัสผ่าน</button>
          <div class="msg" id="passwordMsg"></div>
        </form>
      </div>

    </div>
  </main>
</div>

<script>
var b=document.getElementById('burger'),s=document.getElementById('side');
b.addEventListener('click',function(){var o=s.classList.toggle('open');b.setAttribute('aria-expanded',o)});
document.addEventListener('click',function(e){if(window.innerWidth<=780&&s.classList.contains('open')&&!s.contains(e.target)&&e.target!==b){s.classList.remove('open');b.setAttribute('aria-expanded',false)}});

const API = 'profile_api.php';
function showMsg(el, text, ok) {
  el.textContent = text;
  el.className = 'msg ' + (ok ? 'ok' : 'err');
}

const avatarBtn = document.getElementById('avatarEditBtn');
const avatarInput = document.getElementById('avatarInput');
const avatarPreview = document.getElementById('avatarPreview');

avatarBtn.addEventListener('click', () => avatarInput.click());

avatarInput.addEventListener('change', async () => {
  const file = avatarInput.files[0];
  if (!file) return;
  if (file.size > 3 * 1024 * 1024) {
    alert('ไฟล์รูปต้องไม่เกิน 3MB');
    avatarInput.value = '';
    return;
  }
  const localUrl = URL.createObjectURL(file);
  avatarPreview.src = localUrl;

  const fd = new FormData();
  fd.append('action', 'upload_avatar');
  fd.append('avatar', file);

  try {
    const res = await fetch(API, { method: 'POST', body: fd });
    const data = await res.json();
    if (data.ok) {
      avatarPreview.src = data.avatar_url + '?t=' + Date.now();
    } else {
      alert(data.message || 'อัปโหลดรูปไม่สำเร็จ');
    }
  } catch (e) {
    alert('เชื่อมต่อเซิร์ฟเวอร์ไม่สำเร็จ');
  }
});

document.getElementById('profileForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const msg = document.getElementById('profileMsg');
  const btn = e.target.querySelector('button');
  btn.disabled = true;
  const payload = {
    action: 'update_profile',
    name: document.getElementById('name').value.trim(),
    tel: document.getElementById('tel').value.trim(),
    email: document.getElementById('email').value.trim(),
  };
  try {
    const res = await fetch(API, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload),
    });
    const data = await res.json();
    showMsg(msg, data.message, data.ok);
  } catch (e) {
    showMsg(msg, 'เชื่อมต่อเซิร์ฟเวอร์ไม่สำเร็จ', false);
  } finally {
    btn.disabled = false;
  }
});

document.getElementById('passwordForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const msg = document.getElementById('passwordMsg');
  const newPw = document.getElementById('newPw').value;
  const confirmPw = document.getElementById('confirmPw').value;
  if (newPw !== confirmPw) {
    showMsg(msg, 'รหัสผ่านใหม่และยืนยันไม่ตรงกัน', false);
    return;
  }
  const btn = e.target.querySelector('button');
  btn.disabled = true;
  const payload = {
    action: 'change_password',
    current_password: document.getElementById('currentPw').value,
    new_password: newPw,
  };
  try {
    const res = await fetch(API, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload),
    });
    const data = await res.json();
    showMsg(msg, data.message, data.ok);
    if (data.ok) e.target.reset();
  } catch (e) {
    showMsg(msg, 'เชื่อมต่อเซิร์ฟเวอร์ไม่สำเร็จ', false);
  } finally {
    btn.disabled = false;
  }
});
</script>
</body>
</html>