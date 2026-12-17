<?php
/**
 * หน้าโปรไฟล์ผู้ใช้: แสดงรูป, ชื่อ, อีเมล, เบอร์โทร
 * และฟอร์มสำหรับเปลี่ยนรูปโปรไฟล์ / ชื่อ / รหัสผ่าน
 *
 * ต้อง login ก่อน (ใช้ session เดียวกับ login_api.php)
 * การบันทึกข้อมูลทั้งหมดส่งไปที่ profile_api.php ผ่าน fetch()
 *
 * หมายเหตุ: โค้ดนี้สมมติว่าตาราง users มีคอลัมน์ avatar (VARCHAR, เก็บชื่อไฟล์รูป)
 * ถ้ายังไม่มี ให้รัน: ALTER TABLE users ADD COLUMN avatar VARCHAR(255) NULL AFTER password;
 */
session_start();

if (empty($_SESSION['user_id'])) {
    header('Location: login.html'); // แก้ path ให้ตรงกับหน้า login จริงของคุณ
    exit;
}

require_once __DIR__ . '/db.php';

$pdo = db();
$stmt = $pdo->prepare('SELECT id, name, tel, email, avatar, role FROM users WHERE id = ? LIMIT 1');
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

if (!$user) {
    session_destroy();
    header('Location: login.html');
    exit;
}

$avatarUrl = !empty($user['avatar'])
    ? 'uploads/avatars/' . rawurlencode($user['avatar'])
    : 'assets/default-avatar.png'; // แก้ path รูป default ให้ตรงกับโปรเจกต์คุณ

function h(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>โปรไฟล์ของฉัน</title>
<style>
  :root {
    --bg: #f4f5f7;
    --card: #ffffff;
    --text: #1f2430;
    --muted: #6b7280;
    --border: #e4e6eb;
    --primary: #4f46e5;
    --primary-hover: #4338ca;
    --danger: #dc2626;
    --success: #16a34a;
    --radius: 14px;
  }
  * { box-sizing: border-box; }
  body {
    margin: 0;
    font-family: "Segoe UI", "Noto Sans Thai", Tahoma, sans-serif;
    background: var(--bg);
    color: var(--text);
    padding: 32px 16px;
  }
  .wrap {
    max-width: 640px;
    margin: 0 auto;
    display: flex;
    flex-direction: column;
    gap: 20px;
  }
  h1 {
    font-size: 22px;
    margin: 0 0 4px;
  }
  .card {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 24px;
    box-shadow: 0 1px 2px rgba(16,24,40,0.04);
  }
  .profile-head {
    display: flex;
    align-items: center;
    gap: 20px;
  }
  .avatar-wrap {
    position: relative;
    width: 96px;
    height: 96px;
    flex-shrink: 0;
  }
  .avatar-wrap img {
    width: 96px;
    height: 96px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid var(--border);
    background: #e5e7eb;
  }
  .avatar-edit-btn {
    position: absolute;
    bottom: 0;
    right: 0;
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: var(--primary);
    color: #fff;
    border: 2px solid #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    font-size: 15px;
  }
  .avatar-edit-btn:hover { background: var(--primary-hover); }
  .who b { font-size: 18px; display: block; }
  .who span { color: var(--muted); font-size: 14px; }
  .role-badge {
    display: inline-block;
    margin-top: 6px;
    font-size: 12px;
    padding: 2px 10px;
    border-radius: 999px;
    background: #eef2ff;
    color: var(--primary);
    font-weight: 600;
  }
  label {
    display: block;
    font-size: 13px;
    font-weight: 600;
    color: var(--muted);
    margin-bottom: 6px;
  }
  input[type=text], input[type=email], input[type=password] {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid var(--border);
    border-radius: 10px;
    font-size: 14px;
    background: #fafafa;
  }
  input:focus { outline: 2px solid var(--primary); outline-offset: 1px; background: #fff; }
  .field { margin-bottom: 14px; }
  .row2 {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 14px;
  }
  @media (max-width: 480px) {
    .row2 { grid-template-columns: 1fr; }
  }
  .section-title {
    font-size: 15px;
    font-weight: 700;
    margin: 0 0 16px;
  }
  button.primary {
    background: var(--primary);
    color: #fff;
    border: none;
    padding: 10px 18px;
    border-radius: 10px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
  }
  button.primary:hover { background: var(--primary-hover); }
  button.primary:disabled { opacity: .6; cursor: not-allowed; }
  .msg {
    font-size: 13px;
    margin-top: 10px;
    padding: 8px 12px;
    border-radius: 8px;
    display: none;
  }
  .msg.ok { background: #ecfdf5; color: var(--success); display: block; }
  .msg.err { background: #fef2f2; color: var(--danger); display: block; }
  .hint { font-size: 12px; color: var(--muted); margin-top: 4px; }
  .topbar {
    display: flex;
    align-items: center;
  }
  .back-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: var(--card);
    border: 1px solid var(--border);
    color: var(--text);
    text-decoration: none;
    font-size: 14px;
    font-weight: 600;
    padding: 8px 14px;
    border-radius: 10px;
  }
  .back-btn:hover { background: #f0f1f3; }
</style>
</head>
<body>
<div class="wrap">

  <div class="topbar">
    <a class="back-btn" href="<?= $user['role'] === 'admin' ? '../admin/index.php' : 'index.php' ?>">← กลับหน้าหลัก</a>
  </div>

  <div class="card profile-head">
    <div class="avatar-wrap">
      <img id="avatarPreview" src="<?= h($avatarUrl) ?>" alt="รูปโปรไฟล์">
      <div class="avatar-edit-btn" id="avatarEditBtn" title="เปลี่ยนรูป">✎</div>
      <input type="file" id="avatarInput" accept="image/png,image/jpeg,image/webp" hidden>
    </div>
    <div class="who">
      <b><?= h($user['name']) ?></b>
      <span><?= h($user['email']) ?><?= $user['tel'] ? ' · ' . h($user['tel']) : '' ?></span>
      <span class="role-badge"><?= $user['role'] === 'admin' ? 'ผู้ดูแลระบบ' : 'สมาชิก' ?></span>
    </div>
  </div>

  <div class="card">
    <p class="section-title">แก้ไขข้อมูลส่วนตัว</p>
    <form id="profileForm">
      <div class="field">
        <label for="name">ชื่อ-นามสกุล</label>
        <input type="text" id="name" name="name" value="<?= h($user['name']) ?>" required maxlength="100">
      </div>
      <div class="row2">
        <div class="field">
          <label for="tel">เบอร์โทร</label>
          <input type="text" id="tel" name="tel" value="<?= h($user['tel']) ?>" maxlength="20">
        </div>
        <div class="field">
          <label for="email">อีเมล</label>
          <input type="email" id="email" name="email" value="<?= h($user['email']) ?>" required maxlength="150">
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

<script>
const API = 'profile_api.php';

function showMsg(el, text, ok) {
  el.textContent = text;
  el.className = 'msg ' + (ok ? 'ok' : 'err');
}

// ---- อัปโหลดรูปโปรไฟล์ ----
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

  // พรีวิวทันทีระหว่างอัปโหลด
  const localUrl = URL.createObjectURL(file);
  avatarPreview.src = localUrl;

  const fd = new FormData();
  fd.append('action', 'upload_avatar');
  fd.append('avatar', file);

  try {
    const res = await fetch(API, { method: 'POST', body: fd });
    const data = await res.json();
    if (data.ok) {
      avatarPreview.src = data.avatar_url + '?t=' + Date.now(); // กัน cache
    } else {
      alert(data.message || 'อัปโหลดรูปไม่สำเร็จ');
    }
  } catch (e) {
    alert('เชื่อมต่อเซิร์ฟเวอร์ไม่สำเร็จ');
  }
});

// ---- แก้ไขชื่อ/เบอร์/อีเมล ----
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

// ---- เปลี่ยนรหัสผ่าน ----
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