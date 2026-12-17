<?php
// ตัวตรวจสิทธิ์กลาง วางไว้โฟลเดอร์เดียวกับ db.php / login_api.php
//
// วิธีใช้
//   หน้า admin (admin/*.php):  require_once __DIR__ . '/../auth.php'; require_login('admin');
//   หน้าทั่วไปที่ต้องล็อกอิน:    require_once __DIR__ . '/auth.php';    require_login();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ===== แก้ 3 บรรทัดนี้ให้ตรงกับชื่อไฟล์จริง (path นับจากโฟลเดอร์ที่มี auth.php) =====
const LOGIN_PAGE = '/login.php';        // หน้าล็อกอิน (เช่น /login.php หรือ /gologin.php)
const HOME_PAGE  = '/index.php';        // หน้าหลักของสมาชิก
const ADMIN_PAGE = '/admin/index.php';  // หน้าหลักของ admin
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

function current_role(): ?string {
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    return ($_SESSION['role'] ?? 'user') === 'admin' ? 'admin' : 'user';
}

function is_logged_in(): bool {
    return current_role() !== null;
}

// 'user'  = ล็อกอินแล้วก็เข้าได้ (admin เข้าได้ด้วย)
// 'admin' = เฉพาะ admin เท่านั้น
function require_login(string $role = 'user'): void {
    $cur = current_role();

    if ($cur === null) {
        go(LOGIN_PAGE);          // ยังไม่ล็อกอิน -> หน้าล็อกอิน
    }
    if ($role === 'admin' && $cur !== 'admin') {
        go(HOME_PAGE);           // ไม่ใช่ admin -> หน้าหลัก
    }
}

// ใช้กับหน้าล็อกอิน: ถ้าล็อกอินอยู่แล้วให้ข้ามไปหน้าของตัวเอง
function redirect_if_logged_in(): void {
    $cur = current_role();
    if ($cur === 'admin') {
        go(ADMIN_PAGE);
    }
    if ($cur === 'user') {
        go(HOME_PAGE);
    }
}