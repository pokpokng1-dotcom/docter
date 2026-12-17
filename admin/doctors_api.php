<?php
// วางไว้ที่ admin/doctors_api.php
require_once __DIR__ . '/../auth.php';
require_login('admin');
require_once __DIR__ . '/../db.php';

ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');

function out(bool $ok, string $message, array $extra = [], int $code = 200): void {
    http_response_code($code);
    echo json_encode(['ok' => $ok, 'message' => $message] + $extra, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    out(false, 'ต้องส่งแบบ POST เท่านั้น', [], 405);
}

$in = json_decode(file_get_contents('php://input'), true);
if (!is_array($in)) {
    out(false, 'รูปแบบข้อมูลไม่ถูกต้อง', [], 400);
}

$action = (string)($in['action'] ?? '');
$id     = (int)($in['id'] ?? 0);
if ($id <= 0) {
    out(false, 'ไม่พบรหัสแพทย์', [], 400);
}

try {
    $pdo = db();

    // ต้องเป็นสมาชิกที่มีบทบาท doctor เท่านั้น
    $st = $pdo->prepare("SELECT id FROM users WHERE id = ? AND role = 'doctor'");
    $st->execute([$id]);
    if (!$st->fetch()) {
        out(false, 'ไม่พบแพทย์คนนี้ (บทบาทอาจถูกเปลี่ยนแล้ว)', [], 404);
    }

    if ($action === 'update_profile') {
        $specialty = trim((string)($in['specialty'] ?? ''));
        if (mb_strlen($specialty) > 100) {
            out(false, 'สาขายาวเกินไป (ไม่เกิน 100 ตัวอักษร)', [], 422);
        }

        $exp = $in['experience_years'] ?? null;
        if ($exp === null || $exp === '') {
            $exp = null;
        } else {
            $exp = filter_var($exp, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 60]]);
            if ($exp === false) {
                out(false, 'ประสบการณ์ต้องเป็นตัวเลข 0-60 ปี', [], 422);
            }
        }

        $pdo->prepare(
            'INSERT INTO doctor_profiles (user_id, specialty, experience_years) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE specialty = VALUES(specialty), experience_years = VALUES(experience_years)'
        )->execute([$id, $specialty === '' ? null : $specialty, $exp]);

        out(true, 'บันทึกโปรไฟล์แพทย์เรียบร้อย');
    }

    out(false, 'ไม่รู้จักคำสั่งนี้', [], 400);

} catch (Throwable $ex) {
    error_log('[admin/doctors_api] ' . $ex->getMessage());
    out(false, 'เซิร์ฟเวอร์ผิดพลาด กรุณาลองใหม่', [], 500);
}