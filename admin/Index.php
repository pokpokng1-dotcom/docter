<?php
// หน้าแรกฝั่งผู้ดูแลหลังบ้าน  (วางไว้ที่ admin/index.php)
require_once __DIR__ . '/../auth.php';
require_login('admin');
require_once __DIR__ . '/../db.php';

date_default_timezone_set('Asia/Bangkok');

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

$thaiDays   = ['อาทิตย์', 'จันทร์', 'อังคาร', 'พุธ', 'พฤหัสบดี', 'ศุกร์', 'เสาร์'];
$thaiShort  = ['อา.', 'จ.', 'อ.', 'พ.', 'พฤ.', 'ศ.', 'ส.'];
$thaiMonths = ['', 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
$todayText  = 'วัน' . $thaiDays[(int)date('w')] . 'ที่ ' . (int)date('j') . ' ' . $thaiMonths[(int)date('n')] . ' ' . ((int)date('Y') + 543);

function thaiDateTime(string $s, array $m): string {
    $t = strtotime($s);
    return (int)date('j', $t) . ' ' . $m[(int)date('n', $t)] . ' ' . (substr((string)((int)date('Y', $t) + 543), -2)) . ' · ' . date('H:i', $t);
}

$dbError = '';
$total = $admins = $today = $week = 0;
$latest = [];
$chart = [];
$max = 1;

try {
    $pdo = db();
    $total  = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user'")->fetchColumn();
    $admins = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
    $today  = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user' AND DATE(created_at) = CURDATE()")->fetchColumn();
    $week   = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user' AND created_at >= (CURDATE() - INTERVAL 6 DAY)")->fetchColumn();

    $latest = $pdo->query("SELECT id, name, tel, email, created_at FROM users WHERE role = 'user' ORDER BY id DESC LIMIT 8")->fetchAll();

    // สมาชิกใหม่ย้อนหลัง 7 วัน
    $rows = $pdo->query(
        "SELECT DATE(created_at) AS d, COUNT(*) AS c FROM users
         WHERE role = 'user' AND created_at >= (CURDATE() - INTERVAL 6 DAY)
         GROUP BY DATE(created_at)"
    )->fetchAll();
    $byDay = [];
    foreach ($rows as $r) { $byDay[$r['d']] = (int)$r['c']; }
    for ($i = 6; $i >= 0; $i--) {
        $ts  = strtotime("-$i day");
        $key = date('Y-m-d', $ts);
        $chart[] = ['label' => $thaiShort[(int)date('w', $ts)], 'count' => $byDay[$key] ?? 0, 'today' => $i === 0];
    }
    foreach ($chart as $c) { $max = max($max, $c['count']); }
} catch (PDOException $ex) {
    error_log('[admin/index] ' . $ex->getMessage());
    $dbError = 'โหลดข้อมูลไม่สำเร็จ ตรวจว่ามีตาราง users และคอลัมน์ role แล้ว (รัน doctor_role.sql) และค่าใน db.php ถูกต้อง';
}

$adminName = $_SESSION['username'] ?? 'ผู้ดูแลระบบ';
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>หลังบ้าน | คลินิกใจดี</title>
<link href="https://fonts.googleapis.com/css2?family=Prompt:wght@500;600;700&family=Sarabun:wght@400;500;600&display=swap" rel="stylesheet">
<style>
:root{--bg:#EEF6F4;--surface:#fff;--ink:#12302F;--muted:#5C7776;--line:#D5E5E1;--brand:#0E6B66;--brand-ink:#fff;--soft:#D9EEE9;--accent:#F4A340;--danger:#C2410C;--shadow:0 6px 20px rgba(14,107,102,.08)}
@media (prefers-color-scheme:dark){:root{--bg:#0C1A19;--surface:#142625;--ink:#E6F3F1;--muted:#93B0AD;--line:#244240;--brand:#3FC1B5;--brand-ink:#06201E;--soft:#1B3836;--shadow:0 6px 20px rgba(0,0,0,.35)}}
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

.alert{background:#FDE7DA;color:var(--danger);border-radius:14px;padding:12px 16px;margin-bottom:18px;font-size:14px}

.stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:16px}
.stat{background:var(--surface);border-radius:20px;padding:20px;box-shadow:var(--shadow);border:1px solid var(--line)}
.stat .ic{width:38px;height:38px;border-radius:12px;background:var(--soft);display:grid;place-items:center;font-size:19px}
.stat .n{font-family:'Prompt';font-size:34px;font-weight:700;color:var(--brand);line-height:1.1;margin-top:12px}
.stat .l{color:var(--muted);font-size:14px}

.cols{display:grid;grid-template-columns:2fr 1fr;gap:16px;margin-top:16px}
.card{background:var(--surface);border-radius:20px;padding:22px;box-shadow:var(--shadow);border:1px solid var(--line);min-width:0}
.card h2{font-size:18px;margin-bottom:14px}
.card h2 small{font-family:'Sarabun';font-weight:400;color:var(--muted);font-size:13px;margin-left:6px}

.tbl{overflow-x:auto}
table{width:100%;border-collapse:collapse;font-size:14px}
th{text-align:left;color:var(--muted);font-weight:600;padding:8px 10px;border-bottom:1.5px solid var(--line);white-space:nowrap}
td{padding:11px 10px;border-bottom:1px solid var(--line);white-space:nowrap}
tr:last-child td{border-bottom:0}
.av{display:inline-grid;place-items:center;width:30px;height:30px;border-radius:50%;background:var(--soft);color:var(--brand);font-weight:700;font-size:13px;margin-right:10px;vertical-align:middle}
.empty{color:var(--muted);text-align:center;padding:24px 0}

.bars{display:flex;align-items:flex-end;gap:10px;height:170px;padding-top:10px}
.col{flex:1;display:flex;flex-direction:column;align-items:center;justify-content:flex-end;height:100%;gap:6px}
.bar{width:100%;max-width:34px;background:var(--soft);border-radius:8px 8px 4px 4px;min-height:4px}
.col.now .bar{background:var(--brand)}
.col b{font-size:13px;font-family:'Prompt';font-weight:600}
.col span{font-size:12px;color:var(--muted)}

.quick{display:grid;gap:10px}
.quick .q{display:flex;align-items:center;gap:12px;padding:12px 14px;border-radius:14px;background:var(--bg);border:1px dashed var(--line);color:var(--muted);font-size:14px}

@media(max-width:900px){
  .cols{grid-template-columns:1fr}
}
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
        <h1>ภาพรวมระบบ</h1>
        <p><?= e($todayText) ?></p>
      </div>
      <div class="actions">
        <button class="burger" type="button" id="burger" aria-controls="side" aria-expanded="false">☰ เมนู</button>
        <a class="logout-top" href="../logout.php" onclick="return confirm('ต้องการออกจากระบบ?')">ออกจากระบบ</a>
      </div>
    </div>

    <?php if ($dbError): ?><div class="alert" role="alert"><?= e($dbError) ?></div><?php endif; ?>

    <section class="stats" aria-label="สรุปตัวเลข">
      <div class="stat"><div class="ic">👥</div><div class="n"><?= $total ?></div><div class="l">สมาชิกทั้งหมด</div></div>
      <div class="stat"><div class="ic">🆕</div><div class="n"><?= $today ?></div><div class="l">สมัครวันนี้</div></div>
      <div class="stat"><div class="ic">📈</div><div class="n"><?= $week ?></div><div class="l">สมัคร 7 วันล่าสุด</div></div>
      <div class="stat"><div class="ic">🛡️</div><div class="n"><?= $admins ?></div><div class="l">ผู้ดูแลระบบ</div></div>
    </section>

    <div class="cols">
      <section class="card">
        <h2>สมาชิกล่าสุด<small>8 รายการล่าสุด</small></h2>
        <div class="tbl">
          <table>
            <thead><tr><th>ชื่อ-นามสกุล</th><th>เบอร์โทร</th><th>อีเมล</th><th>สมัครเมื่อ</th></tr></thead>
            <tbody>
            <?php foreach ($latest as $m): ?>
              <tr>
                <td><span class="av"><?= e(mb_substr($m['name'], 0, 1)) ?></span><?= e($m['name']) ?></td>
                <td><?= e($m['tel']) ?></td>
                <td><?= e($m['email']) ?></td>
                <td><?= e(thaiDateTime($m['created_at'], $thaiMonths)) ?></td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$latest): ?><tr><td colspan="4" class="empty">ยังไม่มีสมาชิก</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>

      <div style="display:grid;gap:16px;align-content:start">
        <section class="card">
          <h2>สมาชิกใหม่<small>7 วันล่าสุด</small></h2>
          <div class="bars" role="img" aria-label="กราฟแท่งจำนวนสมาชิกใหม่ย้อนหลัง 7 วัน">
            <?php foreach ($chart as $c): ?>
              <div class="col<?= $c['today'] ? ' now' : '' ?>">
                <b><?= $c['count'] ?></b>
                <div class="bar" style="height:<?= $c['count'] > 0 ? max(6, round($c['count'] / $max * 100)) : 0 ?>%"></div>
                <span><?= e($c['label']) ?></span>
              </div>
            <?php endforeach; ?>
          </div>
        </section>

        <section class="card">
          <h2>กำลังจะมา</h2>
          <div class="quick">
            <div class="q">📅 รายการนัดหมายวันนี้</div>
            <div class="q">🧑‍⚕️ ตารางเวรแพทย์</div>
            <div class="q">🔔 การแจ้งเตือน</div>
          </div>
        </section>
      </div>
    </div>
  </main>
</div>

<script>
var b=document.getElementById('burger'),s=document.getElementById('side');
b.addEventListener('click',function(){var o=s.classList.toggle('open');b.setAttribute('aria-expanded',o)});
document.addEventListener('click',function(e){if(window.innerWidth<=780&&s.classList.contains('open')&&!s.contains(e.target)&&e.target!==b){s.classList.remove('open');b.setAttribute('aria-expanded',false)}});
</script>
</body>
</html>