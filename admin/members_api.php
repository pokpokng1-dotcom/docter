<?php
// วางไว้ที่ admin/members_api.php (โฟลเดอร์เดียวกับ members.php)
require_once __DIR__ . '/../auth.php';
require_login('admin');
require_once __DIR__ . '/../db.php';

// ไม่ให้ PHP warning ปนเข้าไปใน JSON
ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');

// ---- ตั้งค่า ----
const PASSWORD_COLUMN = 'password';              // ชื่อคอลัมน์รหัสผ่านในตาราง users (ถ้าใช้ password_hash ให้แก้ตรงนี้)
const ALLOWED_ROLES   = ['user', 'admin', 'doctor'];
const AVATAR_DIR      = __DIR__ . '/../uploads/avatars/';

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
$myId   = (int)($_SESSION['user_id'] ?? 0);

if ($id <= 0) {
    out(false, 'ไม่พบรหัสสมาชิก', [], 400);
}

try {
    $pdo = db();

    // ตรวจว่าสมาชิกมีอยู่จริง
    $st = $pdo->prepare('SELECT id, role, avatar FROM users WHERE id = ?');
    $st->execute([$id]);
    $target = $st->fetch();
    if (!$target) {
        out(false, 'ไม่พบสมาชิกนี้ (อาจถูกลบไปแล้ว)', [], 404);
    }

    switch ($action) {

        // ---------- แก้ไขข้อมูล ----------
        case 'update_member':
            $name  = trim((string)($in['name'] ?? ''));
            $tel   = trim((string)($in['tel'] ?? ''));
            $email = trim((string)($in['email'] ?? ''));
            $role  = (string)($in['role'] ?? '');

            if ($name === '' || mb_strlen($name) > 100) {
                out(false, 'กรุณากรอกชื่อ (ไม่เกิน 100 ตัวอักษร)', [], 422);
            }
            if (mb_strlen($tel) > 20 || ($tel !== '' && !preg_match('/^[0-9+\-\s]+$/', $tel))) {
                out(false, 'เบอร์โทรไม่ถูกต้อง', [], 422);
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
                out(false, 'อีเมลไม่ถูกต้อง', [], 422);
            }
            if (!in_array($role, ALLOWED_ROLES, true)) {
                out(false, 'บทบาทไม่ถูกต้อง', [], 422);
            }
            // กันแอดมินลดสิทธิ์ตัวเองจนเข้าหลังบ้านไม่ได้
            if ($id === $myId && $role !== 'admin') {
                out(false, 'ไม่สามารถเปลี่ยนบทบาทของบัญชีตัวเองได้', [], 422);
            }

            $dup = $pdo->prepare('SELECT 1 FROM users WHERE email = ? AND id <> ? LIMIT 1');
            $dup->execute([$email, $id]);
            if ($dup->fetchColumn()) {
                out(false, 'อีเมลนี้ถูกใช้แล้ว', [], 409);
            }

            $pdo->prepare('UPDATE users SET name = ?, tel = ?, email = ?, role = ? WHERE id = ?')
                ->execute([$name, $tel, $email, $role, $id]);

            out(true, 'บันทึกข้อมูลเรียบร้อย');

        // ---------- รีเซ็ตรหัสผ่าน ----------
        case 'reset_password':
            // ตัดตัวที่สับสนง่ายออก (0/O, 1/l/I)
            $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
            $new = '';
            for ($i = 0; $i < 10; $i++) {
                $new .= $chars[random_int(0, strlen($chars) - 1)];
            }
            $hash = password_hash($new, PASSWORD_DEFAULT);

            $pdo->prepare('UPDATE users SET ' . PASSWORD_COLUMN . ' = ? WHERE id = ?')
                ->execute([$hash, $id]);

            out(true, 'รีเซ็ตรหัสผ่านเรียบร้อย', ['new_password' => $new]);

        // ---------- ลบสมาชิก ----------
        case 'delete_member':
            if ($id === $myId) {
                out(false, 'ลบบัญชีตัวเองไม่ได้', [], 422);
            }

            try {
                $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
            } catch (PDOException $ex) {
                // 23000 = ติด foreign key (มีนัดหมาย/ข้อมูลอื่นผูกอยู่)
                if ($ex->getCode() === '23000') {
                    out(false, 'ลบไม่ได้ เพราะมีข้อมูลอื่นผูกกับสมาชิกคนนี้อยู่ (เช่น นัดหมาย)', [], 409);
                }
                throw $ex;
            }

            // ลบรูปโปรไฟล์ (ถ้ามี) หลังลบข้อมูลสำเร็จแล้ว
            if (!empty($target['avatar'])) {
                $file = AVATAR_DIR . basename($target['avatar']);
                if (is_file($file)) {
                    @unlink($file);
                }
            }
            out(true, 'ลบสมาชิกเรียบร้อย');

        default:
            out(false, 'ไม่รู้จักคำสั่งนี้', [], 400);
    }

} catch (Throwable $ex) {
    error_log('[admin/members_api] ' . $ex->getMessage());
    out(false, 'เซิร์ฟเวอร์ผิดพลาด กรุณาลองใหม่', [], 500);
}