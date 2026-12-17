<?php
/**
 * API สำหรับหน้าโปรไฟล์ (profile.php)
 * action ที่รองรับ: update_profile, change_password, upload_avatar
 *
 * ต้อง login ก่อน (ใช้ session เดียวกับ login_api.php)
 *
 * หมายเหตุ: โค้ดนี้สมมติว่าตาราง users มีคอลัมน์ avatar (VARCHAR, เก็บชื่อไฟล์รูป)
 * ถ้ายังไม่มี ให้รัน: ALTER TABLE users ADD COLUMN avatar VARCHAR(255) NULL AFTER password;
 */
require_once __DIR__ . '/db.php';

ini_set('display_errors', '0');
session_start();

function out(array $a): void {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($a, JSON_UNESCAPED_UNICODE);
    exit;
}

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    out(['ok' => false, 'message' => 'กรุณาเข้าสู่ระบบก่อน']);
}

$userId = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    out(['ok' => false, 'message' => 'วิธีเรียกไม่ถูกต้อง']);
}

// action มาได้ทั้งจาก JSON body (update_profile / change_password)
// และจาก multipart form-data (upload_avatar)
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

        // ---------------------------------------------------------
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

            // กันอีเมลซ้ำกับผู้ใช้คนอื่น
            $dup = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1');
            $dup->execute([$email, $userId]);
            if ($dup->fetch()) {
                out(['ok' => false, 'message' => 'อีเมลนี้ถูกใช้งานแล้ว']);
            }

            $upd = $pdo->prepare('UPDATE users SET name = ?, tel = ?, email = ? WHERE id = ?');
            $upd->execute([$name, $tel, $email, $userId]);

            // sync session ให้ตรงกับข้อมูลใหม่
            $_SESSION['name']     = $name;
            $_SESSION['username'] = $name;
            $_SESSION['email']    = $email;

            out(['ok' => true, 'message' => 'บันทึกข้อมูลสำเร็จ']);
            break;

        // ---------------------------------------------------------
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
            // รองรับทั้งแถวที่ hash แล้ว (bcrypt) และแถวที่เป็น plain text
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

        // ---------------------------------------------------------
        case 'upload_avatar':
            if (empty($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
                out(['ok' => false, 'message' => 'อัปโหลดรูปไม่สำเร็จ']);
            }

            $file = $_FILES['avatar'];
            $maxBytes = 3 * 1024 * 1024; // 3MB
            if ($file['size'] > $maxBytes) {
                out(['ok' => false, 'message' => 'ไฟล์รูปต้องไม่เกิน 3MB']);
            }

            // ตรวจชนิดไฟล์จริงด้วย finfo ไม่เชื่อแค่ชื่อไฟล์/MIME ที่ client ส่งมา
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

            $dir = __DIR__ . '/uploads/avatars';
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }

            // ชื่อไฟล์สุ่มเอง ไม่ใช้ชื่อไฟล์ต้นฉบับ กัน path traversal / ชื่อซ้ำ
            $filename = $userId . '_' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
            $dest = $dir . '/' . $filename;

            if (!move_uploaded_file($file['tmp_name'], $dest)) {
                out(['ok' => false, 'message' => 'บันทึกไฟล์ไม่สำเร็จ']);
            }

            // ลบรูปเก่าทิ้ง (ถ้ามี) เพื่อไม่ให้ไฟล์ค้างสะสม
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
                'avatar_url' => 'uploads/avatars/' . rawurlencode($filename),
            ]);
            break;

        // ---------------------------------------------------------
        default:
            out(['ok' => false, 'message' => 'ไม่รู้จักคำสั่งนี้']);
    }
} catch (PDOException $e) {
    error_log('[profile_api] ' . $e->getMessage());
    out(['ok' => false, 'message' => 'เชื่อมต่อฐานข้อมูลไม่สำเร็จ']);
}