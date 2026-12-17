<?php
require_once __DIR__ . '/../Auth.php';
require_login('user');
require_once __DIR__ . '/../db.php';

function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function initial($n){ return mb_substr(preg_replace('/^(พญ\.|นพ\.|ทพ\.|ทญ\.)\s*/u', '', $n), 0, 1); }

$doctors = [];
$error = false;
try {
    $doctors = db()->query("SELECT d.id, d.name, d.specialty, d.experience, d.color
        FROM doctors d JOIN users u ON u.id = d.user_id
        WHERE d.active = 1 AND u.role = 'doctor'
        ORDER BY d.specialty, d.name")->fetchAll();
} catch (PDOException $e) {
    error_log('doctors.php: ' . $e->getMessage());
    $error = true;
}
$specs = array_unique(array_column($doctors, 'specialty'));
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>แพทย์ของเรา | คลินิกใจดี</title>
<link href="https://fonts.googleapis.com/css2?family=Prompt:wght@500;600;700&family=Sarabun:wght@400;500;600&display=swap" rel="stylesheet">
<style>
:root{--bg:#EEF6F4;--surface:#fff;--ink:#12302F;--muted:#5C7776;--line:#D5E5E1;--brand:#0E6B66;--brand-ink:#fff;--soft:#D9EEE9;--accent:#F4A340}
@media (prefers-color-scheme:dark){:root{--bg:#0C1A19;--surface:#142625;--ink:#E6F3F1;--muted:#93B0AD;--line:#244240;--brand:#3FC1B5;--brand-ink:#06201E;--soft:#1B3836}}
*{box-sizing:border-box}
body{margin:0;background:var(--bg);color:var(--ink);font:16px/1.6 'Sarabun',system-ui,sans-serif}
.page{max-width:860px;margin:0 auto;padding:40px 20px 64px}
h1,h2{font-family:'Prompt',sans-serif;margin:0}
h1{font-size:clamp(28px,5vw,40px);line-height:1.3}
.sub{color:var(--muted);margin:6px 0 24px}
input{width:100%;min-height:52px;padding:0 18px;border:1.5px solid var(--line);border-radius:14px;background:var(--surface);color:var(--ink);font:inherit}
.chips{display:flex;gap:8px;flex-wrap:wrap;margin:14px 0 24px}
.chip{min-height:40px;padding:0 16px;border-radius:999px;border:1.5px solid var(--line);background:var(--surface);color:var(--ink);font:500 14px 'Prompt',sans-serif;cursor:pointer}
.chip[aria-pressed="true"]{background:var(--brand);border-color:var(--brand);color:var(--brand-ink)}
.list{background:var(--surface);border-radius:24px;overflow:hidden;list-style:none;margin:0;padding:0}
.row{display:flex;align-items:center;gap:16px;padding:18px 20px;border-top:1px solid var(--line)}
.row:first-child{border-top:0}
.ava{flex:none;width:60px;height:60px;border-radius:50%;display:grid;place-items:center;color:#fff;font:700 24px 'Prompt',sans-serif}
.info{flex:1;min-width:0}
.info h2{font-size:17px}
.info p{margin:0;color:var(--muted);font-size:14px}
.info b{color:var(--brand)}
.book{flex:none;padding:10px 20px;border-radius:14px;background:var(--accent);color:#2B1A00;text-decoration:none;font:600 15px 'Prompt',sans-serif}
.empty{text-align:center;color:var(--muted);padding:32px 0}
[hidden]{display:none!important}
:focus-visible{outline:3px solid var(--accent);outline-offset:2px}
@media(max-width:520px){.row{flex-wrap:wrap}.book{width:100%;text-align:center}}
</style>
</head>
<body>
<?php include __DIR__ . '/nav.php'; ?>
<main class="page">
  <h1>แพทย์ของเรา</h1>
  <p class="sub">ค้นหาหรือเลือกสาขา แล้วกดจองนัดกับแพทย์ที่ต้องการ</p>

<?php if ($error): ?>
  <p class="empty">โหลดรายชื่อแพทย์ไม่สำเร็จ กรุณาลองใหม่อีกครั้ง</p>
<?php elseif (!$doctors): ?>
  <p class="empty">ยังไม่มีแพทย์เปิดรับนัด กรุณาติดต่อคลินิก</p>
<?php else: ?>
  <input type="search" id="q" placeholder="ค้นหาชื่อแพทย์หรือสาขา" aria-label="ค้นหาชื่อแพทย์หรือสาขา">
  <div class="chips">
    <button type="button" class="chip" data-spec="" aria-pressed="true">ทุกสาขา</button>
    <?php foreach ($specs as $s): ?>
    <button type="button" class="chip" data-spec="<?= h($s) ?>" aria-pressed="false"><?= h($s) ?></button>
    <?php endforeach; ?>
  </div>

  <ul class="list" id="list">
    <?php foreach ($doctors as $d): ?>
    <li class="row" data-spec="<?= h($d['specialty']) ?>" data-text="<?= h(mb_strtolower($d['name'] . ' ' . $d['specialty'])) ?>">
      <div class="ava" style="background:<?= h($d['color'] ?: '#0E6B66') ?>" aria-hidden="true"><?= h(initial($d['name'])) ?></div>
      <div class="info">
        <h2><?= h($d['name']) ?></h2>
        <p><b><?= h($d['specialty']) ?></b><br>ประสบการณ์ <?= (int)$d['experience'] ?> ปี</p>
      </div>
      <a class="book" href="Doctor%20booking.php?doctor=<?= (int)$d['id'] ?>">จองนัด</a>
    </li>
    <?php endforeach; ?>
  </ul>
  <p class="empty" id="none" hidden>ไม่พบแพทย์ที่ตรงกับการค้นหา ลองคำอื่นหรือเลือก “ทุกสาขา”</p>

  <script>
  (function(){
    var q = document.getElementById('q'), spec = '';
    var chips = document.querySelectorAll('.chip'), rows = document.querySelectorAll('.row');
    function filter(){
      var word = q.value.trim().toLowerCase(), shown = 0;
      rows.forEach(function(r){
        var ok = (!spec || r.dataset.spec === spec) && r.dataset.text.indexOf(word) > -1;
        r.hidden = !ok; if (ok) shown++;
      });
      document.getElementById('list').hidden = !shown;
      document.getElementById('none').hidden = shown > 0;
    }
    q.addEventListener('input', filter);
    chips.forEach(function(c){
      c.addEventListener('click', function(){
        spec = c.dataset.spec;
        chips.forEach(function(x){ x.setAttribute('aria-pressed', x === c); });
        filter();
      });
    });
  })();
  </script>
<?php endif; ?>
</main>
</body>
</html>