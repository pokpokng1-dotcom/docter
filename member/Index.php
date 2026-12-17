<?php
require_once "../Auth.php";
require_login('user');

$BOOK = 'Doctor booking.php'; // แก้เป็นชื่อหน้าจองนัดหมายของคุณ

require_once __DIR__ . '/../db.php';

// ดึงรายชื่อแพทย์จากระบบ
$doctors = [];
try {
    $pdo = db();

    // เพิ่มหมอใหม่ (role = doctor) เข้าตาราง doctors เหมือนหน้าจองนัด
    $pdo->exec("INSERT INTO doctors (user_id, name, specialty, experience, color, active)
        SELECT u.id, u.name, 'ทั่วไป', 0, '#0E6B66', 1
        FROM users u LEFT JOIN doctors d ON d.user_id = u.id
        WHERE u.role = 'doctor' AND d.id IS NULL");

    $doctors = $pdo->query("SELECT d.id, u.name, d.specialty AS spec,
            d.experience AS exp, d.color
        FROM doctors d JOIN users u ON u.id = d.user_id
        WHERE u.role = 'doctor' AND d.active = 1
        ORDER BY d.specialty, u.name")->fetchAll();
} catch (PDOException $ex) {
    error_log('[member/index] ' . $ex->getMessage());
}
function initial($n){ $n = preg_replace('/^(พญ\.|นพ\.|ทพ\.|ทญ\.)\s*/u','',$n); return mb_substr($n,0,1); }
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>หน้าหลัก | คลินิกใจดี</title>
<link href="https://fonts.googleapis.com/css2?family=Prompt:wght@500;600;700&family=Sarabun:wght@400;500;600&display=swap" rel="stylesheet">
<style>
:root{--bg:#EEF6F4;--surface:#fff;--ink:#12302F;--muted:#5C7776;--line:#D5E5E1;--brand:#0E6B66;--brand-ink:#fff;--soft:#D9EEE9;--accent:#F4A340;--shadow:0 18px 40px rgba(14,107,102,.12)}
@media (prefers-color-scheme:dark){:root{--bg:#0C1A19;--surface:#142625;--ink:#E6F3F1;--muted:#93B0AD;--line:#244240;--brand:#3FC1B5;--brand-ink:#06201E;--soft:#1B3836;--shadow:0 18px 40px rgba(0,0,0,.4)}}
*{box-sizing:border-box}
html{scroll-behavior:smooth}
body{margin:0;background:var(--bg);color:var(--ink);font-family:'Sarabun','Noto Sans Thai',system-ui,sans-serif;font-size:16px;line-height:1.6}
h1,h2,h3{font-family:'Prompt','Sarabun',sans-serif;margin:0}
a{color:inherit;text-decoration:none}
:focus-visible{outline:3px solid var(--accent);outline-offset:2px}
.wrap{max-width:1040px;margin:0 auto;padding:0 20px}
.btn{display:inline-flex;align-items:center;justify-content:center;min-height:48px;padding:0 24px;border-radius:14px;font-family:'Prompt';font-weight:600;border:1.5px solid var(--line);background:var(--surface);color:var(--ink);transition:.15s}
.btn:hover{transform:translateY(-1px)}
.btn.main{background:var(--accent);border-color:var(--accent);color:#2B1A00}
/* hero */
.hero{display:grid;grid-template-columns:1.1fr .9fr;gap:40px;align-items:center;padding:72px 0 80px}
.hero h1{font-size:clamp(34px,5.4vw,56px);font-weight:700;line-height:1.2;color:var(--ink)}
.lead{color:var(--muted);font-size:18px;max-width:34em;margin:22px 0 28px}
.cta{display:flex;gap:12px;flex-wrap:wrap}
.stats{display:flex;gap:32px;margin-top:40px;flex-wrap:wrap}
.stats b{display:block;font-family:'Prompt';font-size:24px;color:var(--brand);line-height:1.3}
.stats span{font-size:14px;color:var(--muted)}
/* mock card */
.mock{position:relative;background:var(--surface);border-radius:28px;padding:22px;box-shadow:var(--shadow);transform:rotate(2deg);margin-bottom:34px}
.mock .doc{display:flex;gap:14px;align-items:center;margin-bottom:18px}
.ava{width:54px;height:54px;border-radius:16px;color:#fff;display:grid;place-items:center;font-family:'Prompt';font-weight:700;font-size:22px;flex:none}
.mock .doc b{display:block;font-family:'Prompt';font-size:16px}
.mock .doc span{color:var(--brand);font-size:14px;font-weight:600}
.days,.slots{display:grid;gap:10px}
.days{grid-template-columns:repeat(4,1fr);margin-bottom:12px}
.d{border:1.5px solid var(--line);border-radius:14px;text-align:center;padding:8px 0;font-family:'Prompt';font-weight:600;line-height:1.3}
.d small{display:block;font-family:'Sarabun';font-size:12px;color:var(--muted);font-weight:500}
.d.on{background:var(--brand);border-color:var(--brand);color:var(--brand-ink)}.d.on small{color:inherit}
.slots{grid-template-columns:repeat(3,1fr)}
.s{border:1.5px solid var(--line);border-radius:12px;text-align:center;padding:8px 0;font-weight:500;font-size:15px}
.s.x{color:var(--muted);text-decoration:line-through;opacity:.6}
.s.on{background:var(--soft);border-color:var(--brand);color:var(--brand)}
.done{position:absolute;left:-26px;bottom:-26px;background:var(--accent);color:#2B1A00;border-radius:16px;padding:10px 16px;transform:rotate(-4deg);box-shadow:var(--shadow);font-family:'Prompt';font-weight:600;line-height:1.35}
.done small{display:block;font-family:'Sarabun';font-weight:500;font-size:13px}
/* sections */
section{scroll-margin-top:120px}
.sec{padding:56px 0}
.sec h2{font-size:clamp(26px,3.6vw,34px);font-weight:700}
.sec .lead{margin:10px 0 28px;font-size:16px;max-width:42em}
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:16px}
.dc{display:flex;gap:16px;align-items:center;background:var(--surface);border-radius:20px;padding:18px;box-shadow:0 6px 20px rgba(14,107,102,.06);transition:.15s}
.dc:hover{transform:translateY(-2px);box-shadow:var(--shadow)}
.dc b{display:block;font-family:'Prompt';font-size:15px}
.dc .sp{color:var(--brand);font-weight:600;font-size:14px}
.dc .ex{color:var(--muted);font-size:14px}
.steps{counter-reset:s;display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:16px}
.st{background:var(--surface);border-radius:20px;padding:22px}
.st:before{counter-increment:s;content:counter(s);display:grid;place-items:center;width:36px;height:36px;border-radius:50%;background:var(--brand);color:var(--brand-ink);font-family:'Prompt';font-weight:700;margin-bottom:12px}
.st b{font-family:'Prompt'}.st p{margin:4px 0 0;color:var(--muted);font-size:15px}
footer{border-top:1px solid var(--line);padding:28px 0 40px;color:var(--muted);font-size:15px}
@media(max-width:820px){.hero{grid-template-columns:1fr;padding:40px 0 56px}.mock{transform:none;margin:0 0 30px 10px}.done{left:-10px}}
@media(prefers-reduced-motion:reduce){*{transition:none!important}html{scroll-behavior:auto}}
</style>
</head>
<body>
<?php
// แถบเมนูกลาง ใช้ร่วมกันทุกหน้า
$navPage = basename($_SERVER['PHP_SELF']);
$navLinks = [
    'doctors.php' => 'แพทย์ของเรา',
    'history.php'       => 'ประวัติการนัดหมอ',
    'index.php#contact' => 'ติดต่อ',
    'profile.php'       => 'โปรไฟล์',
];
?>
<style>
.nav{position:sticky;top:0;z-index:20;background:var(--surface,#fff);color:var(--ink,#12302F);border-bottom:1px solid var(--line,#D5E5E1);font-family:'Prompt','Noto Sans Thai',system-ui,sans-serif;line-height:1.6}
.nav-wrap{max-width:1120px;margin:0 auto;padding:10px 20px;display:flex;align-items:center;gap:8px 20px;flex-wrap:wrap}
.nav a{color:inherit;text-decoration:none}
.nav .logo{display:flex;align-items:center;gap:10px;width:auto;height:auto;background:none;font-weight:600;font-size:18px}
.nav .logo i{width:38px;height:38px;border-radius:12px;background:var(--brand,#0E6B66);display:grid;place-items:center;font-style:normal;font-size:20px}
.nav .links{display:flex;gap:4px;overflow-x:auto;font-size:14px;font-weight:500}
.nav .links a{padding:6px 12px;border-radius:999px;white-space:nowrap}
.nav .links a:hover,.nav .links a[aria-current="page"]{background:var(--soft,#D9EEE9);color:var(--brand,#0E6B66)}
.nav .me{margin-left:auto;display:flex;align-items:center;gap:10px;font-size:14px}
.nav .out{background:#F4A340;color:#2B1A00;border-radius:14px;padding:7px 16px;font-weight:600}
.nav a:focus-visible{outline:3px solid #F4A340;outline-offset:-3px}
@media(max-width:940px){.nav .links{order:3;width:100%}}
@media(max-width:560px){.nav .hi{display:none}}
</style>
<header class="nav">
  <div class="nav-wrap">
    <a class="logo" href="index.php"><i aria-hidden="true">🩺</i>คลินิกใจดี</a>
    <nav class="links" aria-label="เมนูหลัก">
      <?php foreach ($navLinks as $href => $label): ?>
        <a href="<?= $href ?>"<?= $href === $navPage ? ' aria-current="page"' : '' ?>><?= $label ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="me">
      <span class="hi">สวัสดี <b><?= htmlspecialchars((string)($_SESSION['username'] ?? ''), ENT_QUOTES, 'UTF-8') ?></b></span>
      <a class="out" href="../logout.php" onclick="return confirm('ต้องการออกจากระบบ?')">ออกจากระบบ</a>
    </div>
  </div>
</header>

<main class="wrap">
  <section class="hero">
    <div>
      <h1>จองนัดหมอ<br>ได้เองในไม่กี่คลิก</h1>
      <p class="lead">เลือกแพทย์ตามอาการ ดูเวลาว่างจริง และรับรหัสนัดหมายทันที ไม่ต้องโทรรอสายหรือยืนต่อคิวหน้าเคาน์เตอร์</p>
      <div class="cta">
        <a class="btn main" href="<?= $BOOK ?>">จองนัดหมอ</a>
        <a class="btn" href="doctors.php">ดูรายชื่อแพทย์</a>
      </div>
      <div class="stats">
        <div><b>6 สาขา</b><span>การรักษา</span></div>
        <div><b>จองได้ 24 ชม.</b><span>ทุกวัน ไม่มีวันหยุด</span></div>
        <div><b>จ.–ส.</b><span>เปิดตรวจ 09:00–16:30 น.</span></div>
      </div>
    </div>

    <div class="mock" aria-hidden="true">
      <div class="doc"><div class="ava" style="background:var(--brand);color:var(--brand-ink)">ณ</div><div><b>พญ. ณัฐธิดา วงศ์ไพศาล</b><span>อายุรกรรม</span></div></div>
      <div class="days">
        <div class="d"><small>จ.</small>16</div><div class="d on"><small>อ.</small>17</div><div class="d"><small>พ.</small>18</div><div class="d"><small>พฤ.</small>19</div>
      </div>
      <div class="slots">
        <div class="s">09:00</div><div class="s x">09:30</div><div class="s on">10:00</div>
        <div class="s">10:30</div><div class="s x">11:00</div><div class="s">13:00</div>
      </div>
      <div class="done">จองสำเร็จ ✓<small>รหัสนัดหมาย CJ-4821</small></div>
    </div>
  </section>

  <section class="sec" id="doctors">
    <h2>แพทย์ของเรา</h2>
    <p class="lead">แพทย์เฉพาะทางที่พร้อมดูแลคุณและครอบครัว เลือกหมอและดูเวลาว่างได้เลย</p>
    <?php if (!$doctors): ?><p>ยังไม่มีรายชื่อแพทย์ในขณะนี้</p><?php endif; ?>
    <div class="grid">
      <?php foreach ($doctors as $d): ?>
      <a class="dc" href="<?= $BOOK ?>?doctor=<?= (int)$d['id'] ?>">
        <div class="ava" style="background:<?= htmlspecialchars($d['color']) ?>"><?= htmlspecialchars(initial($d['name'])) ?></div>
        <div>
          <b><?= htmlspecialchars($d['name']) ?></b>
          <div class="sp"><?= htmlspecialchars($d['spec']) ?></div>
          <div class="ex">ประสบการณ์ <?= (int)$d['exp'] ?> ปี</div>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="sec" id="steps">
    <h2>ขั้นตอนการจอง</h2>
    <p class="lead">ใช้เวลาไม่กี่นาที ทำได้เองทุกขั้นตอน</p>
    <div class="steps">
      <div class="st"><b>เลือกแพทย์</b><p>เลือกตามสาขาหรืออาการที่ต้องการปรึกษา</p></div>
      <div class="st"><b>เลือกวันและเวลา</b><p>ดูเวลาว่างจริง ช่วงที่เต็มแล้วจะขีดทับไว้</p></div>
      <div class="st"><b>รับรหัสนัดหมาย</b><p>ยืนยันแล้วได้รหัสนัดทันที เก็บไว้แสดงที่คลินิก</p></div>
    </div>
  </section>
</main>

<footer id="contact">
  <div class="wrap">คลินิกใจดี · เปิดตรวจ จ.–ส. 09:00–16:30 น. · โทร [เบอร์คลินิก] · [ที่อยู่คลินิก]</div>
</footer>
</body>
</html>