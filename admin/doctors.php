<?php
// หน้ารายชื่อแพทย์ (วางไว้ที่ admin/doctors.php) แสดงเฉพาะสมาชิกที่ role = 'doctor'
require_once __DIR__ . '/../auth.php';
require_login('admin');
require_once __DIR__ . '/../db.php';

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

// ตัดคำนำหน้า เพื่อเอาตัวอักษรแรกของชื่อจริงไปทำ avatar
function initial(string $name): string {
    $n = preg_replace('/^(นพ\.|พญ\.|ทพ\.|ทพญ\.|ภก\.|ภญ\.|ดร\.)\s*/u', '', trim($name));
    return mb_substr($n !== '' ? $n : $name, 0, 1);
}

$dbError = '';
$doctors = [];

try {
    $pdo = db();
    $doctors = $pdo->query(
        "SELECT id, name, tel, email, avatar FROM users WHERE role = 'doctor' ORDER BY name"
    )->fetchAll();
} catch (PDOException $ex) {
    error_log('[admin/doctors] ' . $ex->getMessage());
    $dbError = 'โหลดข้อมูลไม่สำเร็จ ตรวจว่าตาราง users และค่าใน db.php ถูกต้อง';
}

$adminName = $_SESSION['username'] ?? 'ผู้ดูแลระบบ';
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>รายชื่อแพทย์ | คลินิกใจดี</title>
<link href="https://fonts.googleapis.com/css2?family=Prompt:wght@500;600;700&family=Sarabun:wght@400;500;600&display=swap" rel="stylesheet">
<style>
:root{--bg:#EEF6F4;--surface:#fff;--ink:#12302F;--muted:#5C7776;--line:#D5E5E1;--brand:#0E6B66;--brand-ink:#fff;--soft:#D9EEE9;--accent:#F4A340;--danger:#C2410C;--blue:#1D4ED8;--blue-soft:#DDEBFF;--shadow:0 6px 20px rgba(14,107,102,.08)}
@media (prefers-color-scheme:dark){:root{--bg:#0C1A19;--surface:#142625;--ink:#E6F3F1;--muted:#93B0AD;--line:#244240;--brand:#3FC1B5;--brand-ink:#06201E;--soft:#1B3836;--blue:#8DB4FF;--blue-soft:#1B2A47;--shadow:0 6px 20px rgba(0,0,0,.35)}}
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

main{padding:28px 32px;min-width:0}
.top{display:flex;justify-content:space-between;align-items:flex-start;gap:16px;flex-wrap:wrap;margin-bottom:22px}
.top h1{font-size:26px;color:var(--brand)}
.top p{margin:2px 0 0;color:var(--muted)}
.burger{display:none;border:1.5px solid var(--line);background:var(--surface);color:var(--ink);border-radius:12px;padding:8px 14px;font-weight:600;cursor:pointer}

.alert{background:#FDE7DA;color:var(--danger);border-radius:14px;padding:12px 16px;margin-bottom:18px;font-size:14px}
.card{background:var(--surface);border-radius:20px;padding:22px;box-shadow:var(--shadow);border:1px solid var(--line)}
.card-head{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:14px}
.search{max-width:280px;flex:1}
.search input{width:100%;padding:10px 14px;border-radius:12px;border:1.5px solid var(--line);background:var(--bg);color:var(--ink)}
.count{font-size:13px;color:var(--muted)}

.tbl{overflow-x:auto}
table{width:100%;border-collapse:collapse;font-size:15px}
th{text-align:left;color:var(--muted);font-weight:600;font-size:14px;padding:10px;border-bottom:1.5px solid var(--line);white-space:nowrap}
td{padding:12px 10px;border-bottom:1px solid var(--line);white-space:nowrap;vertical-align:middle}
tr:last-child td{border-bottom:0}
td.no{color:var(--muted);width:48px}
.who{display:flex;align-items:center;gap:12px;font-weight:600}
.av{width:38px;height:38px;border-radius:50%;object-fit:cover;background:var(--blue-soft)}
.av-fallback{display:inline-grid;place-items:center;width:38px;height:38px;border-radius:50%;background:var(--blue-soft);color:var(--blue);font-family:'Prompt';font-weight:700;font-size:15px}
.empty{color:var(--muted);text-align:center;padding:32px 0}
.empty a{color:var(--brand);font-weight:600}
.foot{font-size:13px;color:var(--muted);margin:14px 0 0}
.foot a{color:var(--brand);font-weight:600}

@media(max-width:780px){
  .app{grid-template-columns:1fr}
  .side{position:fixed;inset:0 auto 0 0;width:260px;height:100vh;z-index:10;transform:translateX(-100%);transition:transform .2s}
  .side.open{transform:none}
  .burger{display:inline-block}
  main{padding:20px 16px}
  th:nth-child(4),td:nth-child(4){display:none}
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
        <h1>จัดการแพทย์</h1>
        <p>รายชื่อสมาชิกที่มีบทบาท "หมอ"</p>
      </div>
      <button class="burger" type="button" id="burger" aria-controls="side" aria-expanded="false">☰ เมนู</button>
    </div>

    <?php if ($dbError): ?><div class="alert" role="alert"><?= e($dbError) ?></div><?php endif; ?>

    <section class="card">
      <div class="card-head">
        <div class="search">
          <input type="text" id="search" placeholder="ค้นหาชื่อ เบอร์โทร หรืออีเมล...">
        </div>
        <div class="count"><?= count($doctors) ?> คน</div>
      </div>

      <div class="tbl">
        <table>
          <thead>
            <tr><th>#</th><th>ชื่อแพทย์</th><th>เบอร์โทร</th><th>อีเมล</th></tr>
          </thead>
          <tbody>
          <?php foreach ($doctors as $i => $d): ?>
            <tr data-row data-search="<?= e(mb_strtolower($d['name'] . ' ' . $d['tel'] . ' ' . $d['email'])) ?>">
              <td class="no"><?= $i + 1 ?></td>
              <td>
                <div class="who">
                  <?php if (!empty($d['avatar'])): ?>
                    <img class="av" src="../uploads/avatars/<?= rawurlencode($d['avatar']) ?>" alt="">
                  <?php else: ?>
                    <span class="av-fallback" aria-hidden="true"><?= e(initial($d['name'])) ?></span>
                  <?php endif; ?>
                  <span><?= e($d['name']) ?></span>
                </div>
              </td>
              <td><?= e($d['tel'] ?: '-') ?></td>
              <td><?= e($d['email']) ?></td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$doctors && !$dbError): ?>
            <tr><td colspan="4" class="empty">ยังไม่มีแพทย์ในระบบ<br>ไปที่ <a href="members.php">จัดการสมาชิก</a> แล้วเปลี่ยนบทบาทเป็น "หมอ"</td></tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>

      <p class="foot">เพิ่มหรือแก้ไขข้อมูลแพทย์ได้ที่ <a href="members.php">จัดการสมาชิก</a></p>
    </section>
  </main>
</div>

<script>
var b=document.getElementById('burger'),s=document.getElementById('side');
b.addEventListener('click',function(){var o=s.classList.toggle('open');b.setAttribute('aria-expanded',o)});
document.addEventListener('click',function(e){if(window.innerWidth<=780&&s.classList.contains('open')&&!s.contains(e.target)&&e.target!==b){s.classList.remove('open');b.setAttribute('aria-expanded',false)}});

document.getElementById('search').addEventListener('input', function(){
  var q = this.value.trim().toLowerCase();
  document.querySelectorAll('tr[data-row]').forEach(function(tr){
    tr.style.display = tr.dataset.search.indexOf(q) === -1 ? 'none' : '';
  });
});
</script>
</body>
</html>