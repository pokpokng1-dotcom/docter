<?php
// ไฟล์เชื่อมต่อฐานข้อมูลตัวเดียวของทั้งระบบ
// ทุกหน้าที่ต้องใช้ฐานข้อมูลให้ require ไฟล์นี้ แล้วเรียก db()
//   หน้าในโฟลเดอร์หลัก:  require_once __DIR__ . '/db.php';
//   หน้าในโฟลเดอร์ย่อย (member/, admin/):  require_once __DIR__ . '/../db.php';
// ต้องการเปลี่ยนค่าเชื่อมต่อ แก้ที่นี่ที่เดียว

if (!defined('DB_HOST')) {
    define('DB_HOST', '127.0.0.1');
    define('DB_PORT', 3306);        // ถ้า MySQL ใช้พอร์ตอื่น (เช่น 3307) แก้ตรงนี้
    define('DB_NAME', 'doctor');
    define('DB_USER', 'root');
    define('DB_PASS', '');          // XAMPP ค่าเริ่มต้นคือรหัสผ่านว่าง
}

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
    return $pdo;
}