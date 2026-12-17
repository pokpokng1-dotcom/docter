<?php
header('Content-Type: text/html; charset=utf-8');
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// สถานะล็อกอินมาจาก PHP session (ตั้งโดย login_api.php / register_api.php)
$loggedIn = !empty($_SESSION['user_id']);
$isAdmin  = $loggedIn && (($_SESSION['role'] ?? '') === 'admin');
$homeUrl  = $isAdmin ? 'admin/index.php' : 'member/index.php';   // แก้ path ให้ตรงกับโฟลเดอร์จริง
$homeText = $isAdmin ? 'หลังบ้านแอดมิน' : 'หน้าหลักของฉัน';
$bookUrl  = $loggedIn ? 'doctor-booking.html' : 'Booking.html';
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>คลินิก | จองนัดหมอออนไลน์</title>
<link href="https://fonts.googleapis.com/css2?family=Prompt:wght@500;600;700&family=Sarabun:wght@400;500;600&display=swap" rel="stylesheet">
<style>
:root{--bg:#EEF6F4;--surface:#fff;--ink:#12302F;--muted:#5C7776;--line:#D5E5E1;--brand:#0E6B66;--brand-ink:#fff;--soft:#D9EEE9;--accent:#F4A340;--shadow:0 14px 36px rgba(14,107,102,.14);box-sizing:border-box}
@media (prefers-color-scheme:dark){:root{--bg:#0C1A19;--surface:#142625;--ink:#E6F3F1;--muted:#93B0AD;--line:#244240;--brand:#3FC1B5;--brand-ink:#06201E;--soft:#1B3836;--shadow:0 14px 36px rgba(0,0,0,.4)}}
*{box-sizing:border-box}
html{scroll-behavior:smooth;scroll-padding-top:80px}
body{margin:0;background:var(--bg);color:var(--ink);font-family:'Sarabun','Noto Sans Thai',system-ui,sans-serif;font-size:17px;line-height:1.65;padding-top:env(safe-area-inset-top,0px)}
h1,h2,h3,.pf{font-family:'Prompt','Sarabun',sans-serif;margin:0}
a{color:inherit}
:focus-visible{outline:3px solid var(--accent);outline-offset:2px}
.wrap{max-width:1120px;margin:0 auto;padding:0 20px}
.top{position:sticky;top:env(safe-area-inset-top,0px);z-index:10;background:color-mix(in srgb,var(--bg) 88%,transparent);backdrop-filter:blur(10px);border-bottom:1px solid var(--line)}
.top .wrap{display:flex;align-items:center;gap:22px;height:66px}
.brand{display:flex;align-items:center;gap:10px;text-decoration:none;font-family:'Prompt';font-weight:600;font-size:18px}
.logo{width:40px;height:40px;border-radius:13px;background:var(--brand);color:var(--brand-ink);display:grid;place-items:center;font-size:22px}
.links{display:flex;gap:22px;margin-left:12px;font-weight:500;color:var(--muted)}
.links a{text-decoration:none}.links a:hover{color:var(--brand)}
@media(max-width:760px){.links{display:none}}
.right{margin-left:auto;display:flex;gap:10px;align-items:center}
.btn{display:inline-block;border-radius:14px;padding:10px 22px;font-family:'Prompt';font-weight:600;font-size:15px;text-decoration:none;border:1.5px solid transparent;transition:.15s;white-space:nowrap}
.btn:hover{transform:translateY(-1px)}
.btn.pri{background:var(--accent);color:#2B1A00}
.btn.line{border-color:var(--line);background:var(--surface)}
.btn.line:hover{border-color:var(--brand);color:var(--brand)}
.btn.big{padding:15px 30px;font-size:17px;border-radius:18px}
@media(max-width:480px){.right .line{display:none}}
.hero{padding:56px 0 70px}
.hero .wrap{display:grid;grid-template-columns:1.1fr .9fr;gap:44px;align-items:center}
@media(max-width:880px){.hero .wrap{grid-template-columns:1fr}}
.hero h1{font-size:clamp(34px,5.6vw,58px);font-weight:700;line-height:1.18}
.hero p.lead{font-size:19px;color:var(--muted);max-width:28em;margin:18px 0 28px}
.cta{display:flex;gap:12px;flex-wrap:wrap}
.trust{display:flex;gap:26px;margin-top:34px;flex-wrap:wrap}
.trust b{font-family:'Prompt';font-size:26px;display:block;line-height:1.2;color:var(--brand)}
.trust span{color:var(--muted);font-size:14px}
.mock{position:relative;padding:10px}
.mc{background:var(--surface);border-radius:30px;box-shadow:var(--shadow);padding:24px;transform:rotate(1.5deg)}
.mc .dr{display:flex;gap:14px;align-items:center;margin-bottom:18px}
.mc .av{width:58px;height:58px;border-radius:20px;background:var(--brand);color:var(--brand-ink);display:grid;place-items:center;font-family:'Prompt';font-weight:700;font-size:22px}
.mc h3{font-size:16px}.mc small{color:var(--brand);font-weight:500}
.dd{display:flex;gap:8px;margin-bottom:14px}
.dd div{flex:1;text-align:center;border:1.5px solid var(--line);border-radius:14px;padding:6px 0;line-height:1.3;font-size:13px;color:var(--muted)}
.dd b{display:block;font-family:'Prompt';font-size:18px;color:var(--ink)}
.dd .on{background:var(--brand);border-color:var(--brand);color:var(--brand-ink)}.dd .on b{color:inherit}
.tt{display:grid;grid-template-columns:repeat(3,1fr);gap:8px}
.tt span{text-align:center;border:1.5px solid var(--line);border-radius:12px;padding:7px 0;font-size:14px;font-weight:500}
.tt .on{background:var(--soft);border-color:var(--brand);color:var(--brand);font-weight:600}
.tt .off{text-decoration:line-through;opacity:.45}
.pop{position:absolute;left:-6px;bottom:-14px;background:var(--accent);color:#2B1A00;border-radius:18px;padding:12px 18px;box-shadow:var(--shadow);font-family:'Prompt';font-weight:600;transform:rotate(-3deg);line-height:1.3}
.pop small{display:block;font-family:'Sarabun';font-weight:500;opacity:.8}
section.sec{padding:64px 0}
.sec h2{font-size:clamp(26px,4vw,36px);font-weight:700;line-height:1.25;margin-bottom:8px}
.sec .sub{color:var(--muted);margin:0 0 30px;max-width:34em}
.docs{display:grid;grid-template-columns:repeat(auto-fill,minmax(310px,1fr));gap:14px}
.d{background:var(--surface);border-radius:22px;padding:18px;display:flex;gap:14px;align-items:center;box-shadow:var(--shadow)}
.d .av{width:56px;height:56px;border-radius:19px;display:grid;place-items:center;font-family:'Prompt';font-weight:700;font-size:21px;color:#fff;flex:none}
.d h3{font-size:16px;line-height:1.35}
.d p{margin:0;color:var(--muted);font-size:14px}
.d .sp{color:var(--brand);font-weight:600}
.steps{background:var(--surface);border-radius:32px;padding:44px 36px;box-shadow:var(--shadow)}
.sg{display:grid;grid-template-columns:repeat(3,1fr);gap:28px;margin-top:26px}
@media(max-width:760px){.sg{grid-template-columns:1fr}.steps{padding:30px 22px}}
.n{width:44px;height:44px;border-radius:50%;background:var(--soft);color:var(--brand);display:grid;place-items:center;font-family:'Prompt';font-weight:700;font-size:20px;margin-bottom:12px}
.sg h3{font-size:18px;margin-bottom:4px}.sg p{margin:0;color:var(--muted)}
.band{background:var(--brand);color:var(--brand-ink);border-radius:32px;padding:44px 36px;display:flex;gap:24px;align-items:center;justify-content:space-between;flex-wrap:wrap}
.band h2{font-size:clamp(24px,3.6vw,32px);font-weight:700;max-width:16em;line-height:1.3}
.band p{margin:6px 0 0;opacity:.9}
footer{padding:34px 0 46px;color:var(--muted);font-size:15px}
footer .wrap{display:flex;gap:30px;justify-content:space-between;flex-wrap:wrap}
footer b{color:var(--ink);font-family:'Prompt'}
@media(prefers-reduced-motion:reduce){*{transition:none!important;scroll-behavior:auto!important}}
</style>
</head>
<body>
<header class="top">
  <div class="wrap">
    <a class="brand" href="#top"><span class="logo" aria-hidden="true">🩺</span>คลินิกใจดี</a>
    <nav class="links" aria-label="เมนู"><a href="#doctors">แพทย์ของเรา</a><a href="#how">ขั้นตอนการจอง</a><a href="#contact">ติดต่อ</a></nav>
    <div class="right">
<?php if ($loggedIn): ?>
      <a class="btn line" href="logout.php">ออกจากระบบ</a>
      <a class="btn pri" href="<?= htmlspecialchars($homeUrl) ?>"><?= $homeText ?></a>
<?php else: ?>
      <a class="btn line" id="reg" href="register.php">สมัครสมาชิก</a>
      <a class="btn pri" id="login" href="login.php">เข้าสู่ระบบ</a>
<?php endif; ?>
    </div>
  </div>
</header>

<main id="top">
  <section class="hero">
    <div class="wrap">
      <div>
        <h1>จองนัดหมอ<br>ได้เองในไม่กี่คลิก</h1>
        <p class="lead">เลือกแพทย์ตามอาการ ดูเวลาว่างจริง และรับรหัสนัดหมายทันที ไม่ต้องโทรรอสายหรือยืนต่อคิวหน้าเคาน์เตอร์</p>
        <div class="cta">
          <a class="btn pri big" id="book" href="<?= $bookUrl ?>">จองนัดหมอ</a>
          <a class="btn line big" href="#doctors">ดูรายชื่อแพทย์</a>
        </div>
        <div class="trust">
          <div><b>6 สาขา</b><span>การรักษา</span></div>
          <div><b>จองได้ 24 ชม.</b><span>ทุกวัน ไม่มีวันหยุด</span></div>
          <div><b>จ.–ส.</b><span>เปิดตรวจ 09:00–16:30 น.</span></div>
        </div>
      </div>
      <div class="mock" aria-hidden="true">
        <div class="mc">
          <div class="dr"><div class="av">ณ</div><div><h3>พญ. ณัฐธิดา วงศ์ไพศาล</h3><small>อายุรกรรม</small></div></div>
          <div class="dd"><div>จ.<b>16</b></div><div class="on">อ.<b>17</b></div><div>พ.<b>18</b></div><div>พฤ.<b>19</b></div></div>
          <div class="tt"><span>09:00</span><span class="off">09:30</span><span class="on">10:00</span><span>10:30</span><span class="off">11:00</span><span>13:00</span></div>
        </div>
        <div class="pop">จองสำเร็จ ✓<small>รหัสนัดหมาย CJ-4821</small></div>
      </div>
    </div>
  </section>

  <section class="sec" id="doctors">
    <div class="wrap">
      <h2>แพทย์ของเรา</h2>
      <p class="sub">แพทย์เฉพาะทางที่พร้อมดูแลคุณและครอบครัว เข้าสู่ระบบเพื่อเลือกหมอและดูเวลาว่าง</p>
      <div class="docs" id="docList"></div>
    </div>
  </section>

  <section class="sec" id="how">
    <div class="wrap">
      <div class="steps">
        <h2>จองง่ายใน 3 ขั้นตอน</h2>
        <div class="sg">
          <div><div class="n">1</div><h3>เข้าสู่ระบบ</h3><p>สมัครสมาชิกครั้งเดียว ใช้อีเมลหรือเบอร์โทรเข้าได้ทุกครั้ง</p></div>
          <div><div class="n">2</div><h3>เลือกหมอ วัน และเวลา</h3><p>กรองตามสาขา แล้วเลือกช่วงเวลาที่ยังว่าง</p></div>
          <div><div class="n">3</div><h3>รับรหัสนัดหมาย</h3><p>แสดงรหัสที่เคาน์เตอร์ก่อนถึงเวลานัด 15 นาที</p></div>
        </div>
      </div>
    </div>
  </section>

  <section class="sec" style="padding-top:0">
    <div class="wrap">
      <div class="band">
        <div><h2>พร้อมพบหมอแล้วหรือยัง</h2><p>ใช้เวลาไม่ถึง 2 นาที และดูประวัตินัดหมายย้อนหลังได้ในบัญชีของคุณ</p></div>
<?php if ($loggedIn): ?>
        <a class="btn pri big" href="<?= $bookUrl ?>">จองนัดหมอ</a>
<?php else: ?>
        <a class="btn pri big" id="login2" href="login.php">เข้าสู่ระบบเพื่อจองนัด</a>
<?php endif; ?>
      </div>
    </div>
  </section>
</main>

<footer id="contact">
  <div class="wrap">
    <div><b>คลินิกใจดี</b><br>เปิดตรวจ จันทร์–เสาร์ 09:00–16:30 น.</div>
    <div><b>ติดต่อสอบถาม</b><br>โทร 0X-XXXX-XXXX · LINE @clinicjaidee</div>
    <div>กรณีฉุกเฉิน โทร 1669<br><a href="<?= $isAdmin ? 'admin/index.php' : 'login.php' ?>">สำหรับเจ้าหน้าที่</a></div>
  </div>
</footer>

<script>
var DOCS=[["ณ","พญ. ณัฐธิดา วงศ์ไพศาล","อายุรกรรม",12,"#0E6B66"],["ธ","นพ. ธีรพงษ์ สุขสวัสดิ์","กุมารเวช",9,"#D9822B"],["ป","พญ. ปวีณา รัตนกุล","ผิวหนัง",15,"#7A4FA3"],["ว","นพ. วีรภัทร จันทรา","กระดูกและข้อ",18,"#2F6FB0"],["อ","พญ. อรอุมา ศรีสุข","สูตินรีเวช",11,"#C24B6B"],["ก","นพ. กิตติพัฒน์ มณีรัตน์","หู คอ จมูก",7,"#3C8A4B"]];
try{var _d=JSON.parse(localStorage.getItem("cj_docs"));if(_d&&_d.length)DOCS=_d.filter(function(x){return x.active!==false}).map(function(x){return[x.n.replace(/^(นพ\.|พญ\.)\s*/,"").charAt(0),x.n,x.s,x.exp,x.c]})}catch(e){}
document.getElementById("docList").innerHTML=DOCS.map(function(d){
  return '<article class="d"><div class="av" style="background:'+d[4]+'" aria-hidden="true">'+d[0]+'</div><div><h3>'+d[1]+'</h3><p class="sp">'+d[2]+'</p><p>ประสบการณ์ '+d[3]+' ปี</p></div></article>'}).join("");
// ล้างค่าล็อกอินเก่าที่เคยเก็บใน localStorage (ตอนนี้ใช้ PHP session แทน)
try{localStorage.removeItem("cj_session")}catch(e){}
</script>
</body>
</html>