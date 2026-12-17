<?php
// API จองนัดหมาย
//   GET  booking_api.php?action=slots&doctor_id=1&date=2026-11-25   -> เวลาว่าง/ไม่ว่างของวันนั้น
//   POST booking_api.php  {action:"book", doctor_id, date, time, symptom}  -> จองนัด
// หา db.php ได้ทั้งกรณีไฟล์นี้อยู่ในโฟลเดอร์ member หรือโฟลเดอร์หลัก
require_once file_exists(__DIR__ . '/../db.php') ? __DIR__ . '/../db.php' : __DIR__ . '/db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
date_default_timezone_set('Asia/Bangkok');
ini_set('display_errors', '0'); // กัน error ของ PHP ไปปน JSON

function out(array $a): void {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($a, JSON_UNESCAPED_UNICODE);
    exit;
}

if (empty($_SESSION['user_id'])) {
    out(['ok' => false, 'login' => true, 'message' => 'กรุณาเข้าสู่ระบบก่อนจอง']);
}
if (($_SESSION['role'] ?? 'user') !== 'user') {
    out(['ok' => false, 'message' => 'บัญชีแอดมินไม่สามารถจองนัดหมายได้']);
}

// เวลาตรวจ จ.–ส. 09:00–16:30 พักเที่ยง 12:00–13:00 ช่องละ 30 นาที
const SLOTS = ['09:00','09:30','10:00','10:30','11:00','11:30','13:00','13:30','14:00','14:30','15:00','15:30','16:00','16:30'];
const MAX_DAYS_AHEAD = 30;

function parseDate(string $s): ?DateTime {
    $d = DateTime::createFromFormat('Y-m-d', $s);
    return ($d && $d->format('Y-m-d') === $s) ? $d : null;
}
function dateError(DateTime $d): ?string {
    $today = new DateTime('today');
    $d->setTime(0, 0);
    if ($d < $today) return 'ไม่สามารถจองวันที่ผ่านมาแล้ว';
    if ($d > (clone $today)->modify('+' . MAX_DAYS_AHEAD . ' days')) return 'จองล่วงหน้าได้ไม่เกิน ' . MAX_DAYS_AHEAD . ' วัน';
    if ((int)$d->format('w') === 0) return 'คลินิกปิดวันอาทิตย์';
    return null;
}

try {
    $pdo = db();
    $method = $_SERVER['REQUEST_METHOD'];

    // ---------- ดูเวลาว่าง ----------
    if ($method === 'GET' && ($_GET['action'] ?? '') === 'slots') {
        $docId = (int)($_GET['doctor_id'] ?? 0);
        $d = parseDate((string)($_GET['date'] ?? ''));
        if (!$docId || !$d) out(['ok' => false, 'message' => 'ข้อมูลไม่ถูกต้อง']);
        if ($err = dateError($d)) out(['ok' => false, 'message' => $err]);

        $q = $pdo->prepare("SELECT TIME_FORMAT(appt_time, '%H:%i') AS t FROM appointments WHERE doctor_id = ? AND appt_date = ? AND status = 'booked'");
        $q->execute([$docId, $d->format('Y-m-d')]);
        $taken = array_column($q->fetchAll(), 't');

        $isToday = $d->format('Y-m-d') === date('Y-m-d');
        $now = date('H:i');
        $slots = [];
        foreach (SLOTS as $t) {
            $slots[] = ['t' => $t, 'taken' => in_array($t, $taken, true), 'past' => $isToday && $t <= $now];
        }
        out(['ok' => true, 'slots' => $slots]);
    }

    // ---------- จองนัด ----------
    if ($method === 'POST') {
        $in = json_decode(file_get_contents('php://input'), true);
        if (!is_array($in) || ($in['action'] ?? '') !== 'book') out(['ok' => false, 'message' => 'ข้อมูลไม่ถูกต้อง']);

        $docId   = (int)($in['doctor_id'] ?? 0);
        $d       = parseDate((string)($in['date'] ?? ''));
        $time    = (string)($in['time'] ?? '');
        $symptom = mb_substr(trim((string)($in['symptom'] ?? '')), 0, 500);

        if (!$docId || !$d) out(['ok' => false, 'message' => 'กรุณาเลือกแพทย์และวันที่']);
        if ($err = dateError($d)) out(['ok' => false, 'message' => $err]);
        if (!in_array($time, SLOTS, true)) out(['ok' => false, 'message' => 'กรุณาเลือกเวลา']);
        $dateStr = $d->format('Y-m-d');
        if ($dateStr === date('Y-m-d') && $time <= date('H:i')) out(['ok' => false, 'message' => 'เวลานี้ผ่านไปแล้ว กรุณาเลือกเวลาอื่น']);

        $q = $pdo->prepare("SELECT d.name, d.specialty FROM doctors d JOIN users u ON u.id = d.user_id
            WHERE d.id = ? AND d.active = 1 AND u.role = 'doctor'");
        $q->execute([$docId]);
        $doc = $q->fetch();
        if (!$doc) out(['ok' => false, 'message' => 'ไม่พบแพทย์ที่เลือก']);

        $userId = (int)$_SESSION['user_id'];
        $q = $pdo->prepare("SELECT id FROM appointments WHERE user_id = ? AND appt_date = ? AND appt_time = ? AND status = 'booked'");
        $q->execute([$userId, $dateStr, $time . ':00']);
        if ($q->fetch()) out(['ok' => false, 'message' => 'คุณมีนัดหมายอื่นในวันและเวลานี้แล้ว']);

        $ins = $pdo->prepare('INSERT INTO appointments (code, user_id, doctor_id, appt_date, appt_time, symptom) VALUES (?,?,?,?,?,?)');
        for ($i = 0; $i < 8; $i++) {
            $code = 'CJ-' . random_int(1000, 9999);
            try {
                $ins->execute([$code, $userId, $docId, $dateStr, $time . ':00', $symptom]);
                out(['ok' => true, 'appointment' => [
                    'code' => $code, 'doctor' => $doc['name'], 'specialty' => $doc['specialty'],
                    'date' => $dateStr, 'time' => $time,
                ]]);
            } catch (PDOException $e) {
                if (($e->errorInfo[1] ?? null) !== 1062) throw $e;
                if (strpos($e->getMessage(), 'uq_slot') !== false) {
                    out(['ok' => false, 'slotTaken' => true, 'message' => 'ขออภัย เวลานี้มีผู้จองไปก่อนแล้ว กรุณาเลือกเวลาอื่น']);
                }
                // รหัสนัดหมายซ้ำ -> สุ่มใหม่
            }
        }
        out(['ok' => false, 'message' => 'สร้างรหัสนัดหมายไม่สำเร็จ กรุณาลองใหม่']);
    }

    out(['ok' => false, 'message' => 'วิธีเรียกไม่ถูกต้อง']);
} catch (PDOException $e) {
    error_log('[booking] ' . $e->getMessage());
    $code = $e->errorInfo[1] ?? null;
    if ($code === 1146) {
        out(['ok' => false, 'message' => 'ยังไม่มีตารางนัดหมาย ให้รัน doctor_booking.sql ก่อน']);
    }
    out(['ok' => false, 'message' => 'บันทึกไม่สำเร็จ กรุณาลองใหม่อีกครั้ง']);
} catch (Throwable $t) {
    // error ร้ายแรงอื่น ๆ (เช่น ฟังก์ชัน db() ไม่มี เพราะ db.php เป็นเวอร์ชันเก่า) ตอบเป็น JSON แทนหน้าว่าง
    error_log('[booking] ' . $t->getMessage());
    $local = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
    out(['ok' => false, 'message' => 'เกิดข้อผิดพลาดบนเซิร์ฟเวอร์' . ($local ? ': ' . $t->getMessage() : '')]);
}