<?php
// ตรวจล็อกอิน แล้วบอกหน้าปลายทางตามบทบาท (admin / doctor / user)
require_once __DIR__ . '/db.php';

// หน้าปลายทางของแต่ละบทบาท (แก้ path ให้ตรงกับโฟลเดอร์จริง)
const PAGE_ADMIN  = 'admin/index.php';
const PAGE_MEMBER = 'member/index.php';
const PAGE_DOCTOR = 'doctor/index.php';

function out(array $a): void {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($a, JSON_UNESCAPED_UNICODE);
    exit;
}

ini_set('display_errors', '0'); // กัน error ของ PHP ไปปน JSON

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    out(['ok' => false, 'message' => 'วิธีเรียกไม่ถูกต้อง']);
}

$in = json_decode(file_get_contents('php://input'), true);
if (!is_array($in)) {
    $in = $_POST;
}
$id = strtolower(trim((string)($in['id'] ?? '')));   // อีเมลหรือเบอร์โทร
$pw = (string)($in['password'] ?? '');

if ($id === '' || $pw === '') {
    out(['ok' => false, 'message' => 'กรอกอีเมลหรือเบอร์โทร และรหัสผ่าน']);
}

try {
    $pdo = db();
    $q = $pdo->prepare('SELECT id, name, tel, email, password, role FROM users WHERE email = ? OR tel = ? LIMIT 1');
    $q->execute([$id, $id]);
    $u = $q->fetch();

    $storedPw = $u['password'] ?? '';
    // bcrypt hash ของ PHP ขึ้นต้นด้วย $2y$ เสมอ
    $isHashed = (strpos($storedPw, '$2y$') === 0);

    $passOk = false;
    if ($u) {
        if ($isHashed) {
            $passOk = password_verify($pw, $storedPw);
        } else {
            // รหัสผ่านที่เก็บเป็น plain text
            $passOk = hash_equals($storedPw, $pw);
        }
    }

    if (!$u || !$passOk) {
        out(['ok' => false, 'message' => 'อีเมล/เบอร์โทร หรือรหัสผ่านไม่ถูกต้อง']);
    }

    // รองรับ 3 บทบาท: admin / doctor / user
    $role = in_array($u['role'], ['admin', 'doctor'], true) ? $u['role'] : 'user';

    if ($role === 'admin') {
        $redirect = PAGE_ADMIN;
    } elseif ($role === 'doctor') {
        $redirect = PAGE_DOCTOR;
    } else {
        $redirect = PAGE_MEMBER;
    }

    session_start();
    session_regenerate_id(true);
    $_SESSION['user_id']  = (int)$u['id'];
    $_SESSION['id']       = (int)$u['id'];
    $_SESSION['username'] = $u['name'];
    $_SESSION['name']     = $u['name'];
    $_SESSION['email']    = $u['email'];
    $_SESSION['role']     = $role;

    out([
        'ok'       => true,
        'role'     => $role,
        'redirect' => $redirect,
        'user'     => ['name' => $u['name'], 'tel' => $u['tel'], 'email' => $u['email']],
    ]);
} catch (PDOException $e) {
    error_log('[login] ' . $e->getMessage());
    $code = $e->errorInfo[1] ?? null;
    if ($code === 1054) {
        out(['ok' => false, 'message' => 'ตาราง users ยังไม่มีคอลัมน์ role ให้รัน doctor_role.sql ก่อน']);
    }
    if ($code === 1146) {
        out(['ok' => false, 'message' => 'ยังไม่มีตาราง users ให้นำเข้า SQL ก่อน']);
    }
    if ($code === 1049) {
        out(['ok' => false, 'message' => 'ไม่พบฐานข้อมูล ' . DB_NAME]);
    }
    out(['ok' => false, 'message' => 'เชื่อมต่อฐานข้อมูลไม่ได้ ตรวจว่าเปิด MySQL และค่าใน db.php ถูกต้อง']);
}