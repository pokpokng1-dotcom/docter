<?php
// ประวัติการนัดหมายของสมาชิก
require_once __DIR__ . '/../Auth.php';
require_login('user');
require_once __DIR__ . '/../db.php';
date_default_timezone_set('Asia/Bangkok');
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

$rows = [];
$dbError = '';

// ยกเลิกนัด: ได้เฉพาะนัดของตัวเองที่ยังไม่ถึงเวลา
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $result = 'fail';
    if (hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
        try {
            $u = db()->prepare("DELETE FROM appointments
                WHERE code = ? AND user_id = ? AND status = 'booked'
                AND (appt_date > ? OR (appt_date = ? AND appt_time > ?))");
            $u->execute([(string)($_POST['code'] ?? ''), (int)($_SESSION['user_id'] ?? 0),
                date('Y-m-d'), date('Y-m-d'), date('H:i:s')]);
            if ($u->rowCount() === 1) $result = 'ok';
        } catch (PDOException $ex) {
            error_log('[history-cancel] ' . $ex->getMessage());
        }
    }
    $_SESSION['flash'] = $result;
    header('Location: ' . rawurlencode(basename(__FILE__)));
    exit;
}
// ข้อความแจ้งผลแสดงครั้งเดียว รีเฟรชแล้วจะหายไป
$cancel = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

try {
    $q = db()->prepare('SELECT a.code, a.appt_date, a.appt_time, a.symptom, a.status, a.paid_at, d.name, d.specialty
        FROM appointments a LEFT JOIN doctors d ON d.id = a.doctor_id
        WHERE a.user_id = ? AND a.status <> \'cancelled\'
        ORDER BY a.appt_date DESC, a.appt_time DESC');
    $q->execute([(int)($_SESSION['user_id'] ?? 0)]);
    $rows = $q->fetchAll();
} catch (PDOException $ex) {
    error_log('[history] ' . $ex->getMessage());
    $dbError = 'โหลดประวัติการนัดไม่สำเร็จ กรุณาลองใหม่อีกครั้ง';
}

// แยกกลุ่ม: นัดที่จะถึง / ผ่านมาแล้ว
$groups = ['upcoming' => [], 'past' => []];
$now = date('Y-m-d H:i:s');
foreach ($rows as $r) {
    if ($r['status'] === 'booked' && $r['appt_date'] . ' ' . $r['appt_time'] >= $now) $key = 'upcoming';
    else $key = 'past';
    $groups[$key][] = $r;
}
$groups['upcoming'] = array_reverse($groups['upcoming']); // นัดที่ใกล้ที่สุดขึ้นก่อน

$tabs = ['upcoming' => 'นัดที่จะถึง', 'past' => 'ผ่านมาแล้ว'];
$badges = ['upcoming' => 'รอเข้าตรวจ', 'past' => 'ผ่านมาแล้ว'];
$months = [1 => 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
$days = ['อาทิตย์', 'จันทร์', 'อังคาร', 'พุธ', 'พฤหัสบดี', 'ศุกร์', 'เสาร์'];
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>ประวัติการนัด | คลินิกใจดี</title>
<link href="https://fonts.googleapis.com/css2?family=Prompt:wght@500;600;700&family=Sarabun:wght@400;500;600&display=swap" rel="stylesheet">
<style>
:root{--bg:#EEF6F4;--surface:#fff;--ink:#12302F;--muted:#5C7776;--line:#D5E5E1;--brand:#0E6B66;--brand-ink:#fff;--soft:#D9EEE9;--accent:#F4A340;--danger:#C2410C;--shadow:0 10px 30px rgba(14,107,102,.10)}
@media (prefers-color-scheme:dark){:root{--bg:#0C1A19;--surface:#142625;--ink:#E6F3F1;--muted:#93B0AD;--line:#244240;--brand:#3FC1B5;--brand-ink:#06201E;--soft:#1B3836;--shadow:0 10px 30px rgba(0,0,0,.35)}}
*{box-sizing:border-box}
body{margin:0;background:var(--bg);color:var(--ink);font-family:'Sarabun','Noto Sans Thai',system-ui,sans-serif;font-size:16px;line-height:1.6}
h1{font-family:'Prompt','Sarabun',sans-serif;margin:0;font-size:clamp(26px,4vw,36px);color:var(--brand)}
a{color:inherit}
button{font:inherit;color:inherit}
:focus-visible{outline:3px solid var(--accent);outline-offset:2px}
.wrap{max-width:860px;margin:0 auto;padding:0 20px}
.btn{display:inline-block;border-radius:14px;padding:9px 18px;font-family:'Prompt';font-weight:600;font-size:14px;text-decoration:none;border:1.5px solid var(--line);background:var(--surface);color:var(--ink)}
.btn:hover{border-color:var(--brand);color:var(--brand)}
.btn.pri{background:var(--accent);border-color:var(--accent);color:#2B1A00}
.head{display:flex;justify-content:space-between;align-items:end;gap:16px;flex-wrap:wrap;padding:30px 0 20px}
.head p{margin:4px 0 0;color:var(--muted)}
.tabs{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:18px}
.tab{border:1.5px solid var(--line);background:var(--surface);border-radius:999px;padding:7px 18px;cursor:pointer;font-weight:600;font-size:14px}
.tab[aria-pressed="true"]{background:var(--brand);border-color:var(--brand);color:var(--brand-ink)}
.card{display:flex;gap:18px;background:var(--surface);border-radius:22px;padding:18px;box-shadow:var(--shadow);margin-bottom:14px}
.date{flex:none;width:78px;text-align:center;background:var(--soft);color:var(--brand);border-radius:16px;padding:10px 0;align-self:flex-start;line-height:1.3}
.date b{display:block;font-family:'Prompt';font-size:28px}
.date small{display:block;font-size:12px}
.info{flex:1;min-width:0;overflow-wrap:anywhere}
.info h2{margin:0;font-family:'Prompt';font-size:17px}
.meta{color:var(--muted);font-size:14px}
.sym{margin-top:8px;border-top:1px solid var(--line);padding-top:8px;font-size:14px;white-space:pre-line}
.side{text-align:right;display:flex;flex-direction:column;align-items:flex-end;gap:8px}
.badge{border-radius:999px;padding:3px 12px;font-size:13px;font-weight:600;background:var(--soft);color:var(--brand);white-space:nowrap}
.badge.past{background:var(--line);color:var(--muted)}
.code{font-family:'Prompt';font-weight:700;font-size:18px;color:var(--brand);white-space:nowrap}
.empty{background:var(--surface);border:1.5px dashed var(--line);border-radius:22px;padding:40px 20px;text-align:center;color:var(--muted)}
.alert{background:#FDE7DA;color:var(--danger);border-radius:14px;padding:12px 16px;margin-bottom:16px}
@media(max-width:560px){.card{flex-wrap:wrap}.side{width:100%;flex-direction:row;justify-content:space-between;align-items:center}}
.btn.danger{color:var(--danger);border-color:var(--danger);cursor:pointer}
.btn.danger:hover{background:#FDE7DA;color:var(--danger);border-color:var(--danger)}
.done{background:var(--soft);color:var(--brand);border-radius:14px;padding:12px 16px;margin-bottom:16px;font-weight:600}
</style>
</head>
<body>
<?php include __DIR__ . '/nav.php'; ?>
<main class="wrap">
  <div class="head">
    <div>
      <h1>ประวัติการนัด</h1>
      <p>ดูนัดหมายของคุณและรหัสสำหรับแสดงที่เคาน์เตอร์</p>
    </div>
    <a class="btn pri" href="Doctor%20booking.php">+ จองนัดใหม่</a>
  </div>

  <?php if ($dbError): ?><div class="alert" role="alert"><?= e($dbError) ?></div><?php endif; ?>
  <?php if ($cancel === 'ok'): ?><div class="done" role="status">ยกเลิกนัดเรียบร้อยแล้ว</div><?php endif; ?>
  <?php if ($cancel === 'fail'): ?><div class="alert" role="alert">ยกเลิกนัดไม่สำเร็จ กรุณาลองใหม่อีกครั้ง</div><?php endif; ?>

  <div class="tabs" role="group" aria-label="กรองนัดหมาย">
    <?php foreach ($tabs as $key => $label): ?>
      <button type="button" class="tab" data-tab="<?= $key ?>" aria-pressed="<?= $key === 'upcoming' ? 'true' : 'false' ?>"><?= $label ?> (<?= count($groups[$key]) ?>)</button>
    <?php endforeach; ?>
  </div>

  <?php foreach ($groups as $key => $list): ?>
    <section data-panel="<?= $key ?>" <?= $key === 'upcoming' ? '' : 'hidden' ?>>
      <?php if (!$list): ?><div class="empty">ไม่มีรายการ<?= $tabs[$key] ?></div><?php endif; ?>
      <?php foreach ($list as $r): $t = strtotime($r['appt_date']); ?>
        <article class="card">
          <div class="date">
            <small><?= $days[(int)date('w', $t)] ?></small>
            <b><?= date('j', $t) ?></b>
            <small><?= $months[(int)date('n', $t)] ?> <?= (int)date('Y', $t) + 543 ?></small>
          </div>
          <div class="info">
            <h2><?= e($r['name'] ?? 'ไม่พบข้อมูลแพทย์') ?></h2>
            <div class="meta"><?= e($r['specialty']) ?></div>
            <div class="meta">เวลา <?= e(substr($r['appt_time'], 0, 5)) ?> น.</div>
            <?php if (trim((string)$r['symptom']) !== ''): ?><div class="sym">อาการ: <?= e($r['symptom']) ?></div><?php endif; ?>
          </div>
          <div class="side">
            <span class="badge <?= $key ?>"><?= $key === 'upcoming' ? ($r['paid_at'] ? 'จองแล้ว' : 'รอชำระเงิน') : $badges[$key] ?></span>
            <span class="code"><?= e($r['code']) ?></span>
            <?php if ($key === 'upcoming' && !$r['paid_at']): ?><a class="btn pri" href="payment.php?code=<?= urlencode($r['code']) ?>">ชำระเงิน</a><?php endif; ?>
            <?php if ($key === 'upcoming'): ?>
              <form method="post" onsubmit="return confirm('<?= $r['paid_at'] ? 'นัดนี้แจ้งชำระเงินแล้ว การยกเลิกไม่คืนเงินอัตโนมัติ กรุณาติดต่อคลินิก\\n' : '' ?>ต้องการยกเลิกนัด <?= e($r['code']) ?> ใช่หรือไม่?')">
                <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
                <input type="hidden" name="code" value="<?= e($r['code']) ?>">
                <button class="btn danger" type="submit">ยกเลิกนัด</button>
              </form>
            <?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </section>
  <?php endforeach; ?>
</main>

<script>
document.querySelectorAll('.tab').forEach(function (tab) {
  tab.addEventListener('click', function () {
    document.querySelectorAll('.tab').forEach(function (x) { x.setAttribute('aria-pressed', x === tab); });
    document.querySelectorAll('[data-panel]').forEach(function (p) { p.hidden = p.dataset.panel !== tab.dataset.tab; });
  });
});
// ซ่อนข้อความแจ้งว่ายกเลิกแล้วเองใน 3 วินาที
var done = document.querySelector('.done');
if (done) setTimeout(function () { done.remove(); }, 3000);
</script>
</body>
</html>