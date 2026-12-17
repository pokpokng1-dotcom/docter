<?php
// ตั้งค่าการเชื่อมต่อฐานข้อมูล (XAMPP ค่าเริ่มต้น)
const DB_HOST = '127.0.0.1';
const DB_PORT = 3306;
const DB_NAME = 'doctor';   // ดูชื่อได้ที่แถบซ้ายของ phpMyAdmin
const DB_USER = 'root';
const DB_PASS = '';                        // XAMPP ปกติไม่มีรหัสผ่าน
const APP_DEBUG = true;                    // ขึ้นระบบจริงให้เปลี่ยนเป็น false

date_default_timezone_set('Asia/Bangkok');

try {
  $pdo = new PDO(
    'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4',
    DB_USER,
    DB_PASS,
    [
      PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
      PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
      PDO::ATTR_EMULATE_PREPARES   => false,
    ]
  );
  $pdo->exec("SET time_zone = '+07:00'");   // ให้เวลาใน MySQL ตรงกับไทย (NOW(), CURDATE())
} catch (PDOException $e) {
  http_response_code(500);
  error_log('DB connect failed: ' . $e->getMessage());
  header('Content-Type: text/plain; charset=utf-8');
  exit(APP_DEBUG ? 'เชื่อมต่อฐานข้อมูลไม่ได้: ' . $e->getMessage() : 'ระบบขัดข้อง กรุณาลองใหม่ภายหลัง');
}