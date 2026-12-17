<?php
/**
 * API สำหรับหน้าโปรไฟล์ของแอดมิน (วางไว้ที่ admin/profile_api.php)
 * action ที่รองรับ: update_profile, change_password, upload_avatar
 */

// ---- โหมด debug ชั่วคราว: จับ fatal error ทุกชนิดแล้วตอบกลับเป็น JSON แทนที่จะปล่อยเป็นหน้า error ของ PHP ----
// ลบ register_shutdown_function บล็อกนี้ทิ้งทั้งหมดก่อนใช้งานจริง
register_shutdown_function(function () {
    $err = error_get_last();
    if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
        }
        echo json_encode([
            'ok' => false,
            'message' => 'เกิดข้อผิดพลาดร้ายแรงในเซิร์ฟเวอร์',
            'debug' => $err['message'] . ' (ไฟล์ ' . $err['file'] . ' บรรทัด ' . $err['line'] . ')',
        ], JSON_UNESCAPED_UNICODE);
    }
});
ini_set('display_errors', '0');
error_reporting(E_ALL);
// ---- จบส่วน debug ----

require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../db.php';

function out(array $a): void {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($a, JSON_UNESCAPED_UNICODE);
    exit;
}

// ต้อง login ด้วย role admin เท่านั้น (require_login จะ session_start() และเช็ค role ให้)
require_login('admin');

$userId = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    out(['ok' => false, 'message' => 'วิธีเรียกไม่ถูกต้อง']);
}

$action = $_POST['action'] ?? null;
$in = [];
if ($action === null) {
    $in = json_decode(file_get_contents('php://input'), true);
    if (!is_array($in)) $in = [];
    $action = $in['action'] ?? '';
}

try {
    $pdo = db();

    switch ($action) {

        case 'update_profile':
            $name  = trim((string)($in['name'] ?? ''));
            $tel   = trim((string)($in['tel'] ?? ''));
            $email = strtolower(trim((string)($in['email'] ?? '')));

            if ($name === '' || $email === '') {
                out(['ok' => false, 'message' => 'กรุณากรอกชื่อและอีเมล']);
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                out(['ok' => false, 'message' => 'รูปแบบอีเมลไม่ถูกต้อง']);
            }

            $dup = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1');
            $dup->execute([$email, $userId]);
            if ($dup->fetch()) {
                out(['ok' => false, 'message' => 'อีเมลนี้ถูกใช้งานแล้ว']);
            }

            $upd = $pdo->prepare('UPDATE users SET name = ?, tel = ?, email = ? WHERE id = ?');
            $upd->execute([$name, $tel, $email, $userId]);

            $_SESSION['name']     = $name;
            $_SESSION['username'] = $name;
            $_SESSION['email']    = $email;

            out(['ok' => true, 'message' => 'บันทึกข้อมูลสำเร็จ']);
            break;

        case 'change_password':
    $current = (string)($in['current_password'] ?? '');
    $new     = (string)($in['new_password'] ?? '');

    if ($current === '' || $new === '') {
        out(['ok' => false, 'message' => 'กรุณากรอกรหัสผ่านให้ครบ']);
    }
    if (strlen($new) < 8) {
        out(['ok' => false, 'message' => 'รหัสผ่านใหม่ต้องมีอย่างน้อย 8 ตัวอักษร']);
    }

    $q = $pdo->prepare('SELECT password FROM users WHERE id = ? LIMIT 1');
    $q->execute([$userId]);
    $row = $q->fetch();
    if (!$row) {
        out(['ok' => false, 'message' => 'ไม่พบบัญชีผู้ใช้']);
    }

    $stored = $row['password'];
    $isHashed = strpos($stored, '$2y$') === 0;
    $currentOk = $isHashed
        ? password_verify($current, $stored)
        : hash_equals($stored, $current);

    if (!$currentOk) {
        out(['ok' => false, 'message' => 'รหัสผ่านปัจจุบันไม่ถูกต้อง']);
    }

    // เก็บเป็นข้อความธรรมดา (plain text) เพื่อให้เห็นรหัสจริงใน phpMyAdmin
    $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')
        ->execute([$new, $userId]);

    out(['ok' => true, 'message' => 'เปลี่ยนรหัสผ่านสำเร็จ']);
    break;
        case 'upload_avatar':
            if (empty($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
                out(['ok' => false, 'message' => 'อัปโหลดรูปไม่สำเร็จ']);
            }

            $file = $_FILES['avatar'];
            $maxBytes = 3 * 1024 * 1024;
            if ($file['size'] > $maxBytes) {
                out(['ok' => false, 'message' => 'ไฟล์รูปต้องไม่เกิน 3MB']);
            }

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);
            $allowed = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp',
            ];
            if (!isset($allowed[$mime])) {
                out(['ok' => false, 'message' => 'รองรับเฉพาะไฟล์ JPG, PNG หรือ WEBP']);
            }

            // โฟลเดอร์ uploads/avatars อยู่ที่ root โปรเจกต์ (ระดับเดียวกับ db.php)
            $dir = __DIR__ . '/../uploads/avatars';
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }

            $filename = $userId . '_' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
            $dest = $dir . '/' . $filename;

            if (!move_uploaded_file($file['tmp_name'], $dest)) {
                out(['ok' => false, 'message' => 'บันทึกไฟล์ไม่สำเร็จ']);
            }

            $old = $pdo->prepare('SELECT avatar FROM users WHERE id = ?');
            $old->execute([$userId]);
            $oldAvatar = $old->fetchColumn();
            if ($oldAvatar) {
                $oldPath = $dir . '/' . basename($oldAvatar);
                if (is_file($oldPath)) {
                    @unlink($oldPath);
                }
            }

            $pdo->prepare('UPDATE users SET avatar = ? WHERE id = ?')
                ->execute([$filename, $userId]);

            out([
                'ok' => true,
                'message' => 'เปลี่ยนรูปโปรไฟล์สำเร็จ',
                // profile.php อยู่ที่ admin/ ส่วนไฟล์รูปอยู่ที่ root/uploads/avatars เลยต้องถอยกลับ 1 ระดับ
                'avatar_url' => '../uploads/avatars/' . rawurlencode($filename),
            ]);
            break;

        default:
            out(['ok' => false, 'message' => 'ไม่รู้จักคำสั่งนี้']);
    }
} catch (PDOException $e) {
    error_log('[admin/profile_api] ' . $e->getMessage());
    // ชั่วคราว: โชว์ error จริงออกมาเพื่อ debug — ลบบรรทัด 'debug' ออกก่อนใช้งานจริง
    out(['ok' => false, 'message' => 'เชื่อมต่อฐานข้อมูลไม่สำเร็จ', 'debug' => $e->getMessage()]);
} catch (Throwable $e) {
    error_log('[admin/profile_api] ' . $e->getMessage());
    out(['ok' => false, 'message' => 'เกิดข้อผิดพลาดในระบบ', 'debug' => $e->getMessage()]);
}