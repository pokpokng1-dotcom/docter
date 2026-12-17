<?php
// ตัวตรวจสิทธิ์กลาง วางไว้โฟลเดอร์เดียวกับ db.php / login_api.php
//
// วิธีใช้
//   หน้า admin (admin/*.php):   require_once __DIR__ . '/../auth.php'; require_login('admin');
//   หน้าหมอ (doctor/*.php):     require_once __DIR__ . '/../auth.php'; require_login('doctor');
//   หน้าทั่วไปที่ต้องล็อกอิน:     require_once __DIR__ . '/auth.php';    require_login();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ===== แก้บรรทัดเหล่านี้ให้ตรงกับชื่อไฟล์จริง (path นับจากโฟลเดอร์ที่มี auth.php) =====
const LOGIN_PAGE  = '/login.php';         // หน้าล็อกอิน
const HOME_PAGE   = '/index.php';         // หน้าหลักของสมาชิก
const ADMIN_PAGE  = '/admin/index.php';   // หน้าหลักของ admin
const DOCTOR_PAGE = '/doctor/index.php';  // หน้าหลักของหมอ
// ======================================================================

// path ของโฟลเดอร์ที่ไฟล์นี้อยู่ เทียบกับ web root เช่น "/new"
function auth_base_url(): string {
    $root = str_replace('\\', '/', (string)realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $dir  = str_replace('\\', '/', __DIR__);
    if ($root !== '' && stripos($dir, $root) === 0) {
        return rtrim(substr($dir, strlen($root)), '/');
    }
    return '';
}

function go(string $path): void {
    header('Location: ' . auth_base_url() . $path);
    exit;
}

// คืนค่า 'admin' | 'doctor' | 'user' | null (ยังไม่ล็อกอิน)
function current_role(): ?string {
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    $r = $_SESSION['role'] ?? 'user';
    return in_array($r, ['admin', 'doctor'], true) ? $r : 'user';
}

function is_logged_in(): bool {
    return current_role() !== null;
}

// 'user'   = ล็อกอินแล้วก็เข้าได้ (ทุก role)
// 'doctor' = เฉพาะหมอ (admin เข้าได้ด้วย)
// 'admin'  = เฉพาะ admin เท่านั้น
function require_login(string $role = 'user'): void {
    $cur = current_role();

    if ($cur === null) {
        go(LOGIN_PAGE);          // ยังไม่ล็อกอิน -> หน้าล็อกอิน
    }
    if ($role === 'admin' && $cur !== 'admin') {
        go($cur === 'doctor' ? DOCTOR_PAGE : HOME_PAGE);
    }
    if ($role === 'doctor' && !in_array($cur, ['doctor', 'admin'], true)) {
        go(HOME_PAGE);           // สมาชิกทั่วไปเข้าหน้าหมอไม่ได้
    }
}

// ใช้กับหน้าล็อกอิน: ถ้าล็อกอินอยู่แล้วให้ข้ามไปหน้าของตัวเอง
function redirect_if_logged_in(): void {
    $cur = current_role();
    if ($cur === 'admin') {
        go(ADMIN_PAGE);
    }
    if ($cur === 'doctor') {
        go(DOCTOR_PAGE);
    }
    if ($cur === 'user') {
        go(HOME_PAGE);
    }
}