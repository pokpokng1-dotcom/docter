<?php
// แถบเมนูกลาง ใช้ร่วมกันทุกหน้า
$navPage = basename($_SERVER['PHP_SELF']);
$navLinks = [
    'index.php#doctors' => 'แพทย์ของเรา',
    'history.php'       => 'ประวัติการนัดหมอ',
    'index.php#steps'   => 'ขั้นตอนการจอง',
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