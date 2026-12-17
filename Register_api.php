<?php
// ตั้งค่าการเชื่อมต่อ (ค่าเริ่มต้นของ XAMPP: root ไม่มีรหัสผ่าน พอร์ต 3306)
// ชื่อฐานข้อมูลต้องตรงกับใน phpMyAdmin
const DB_HOST = '127.0.0.1';
const DB_PORT = 3306;          // ถ้า MySQL ของคุณใช้พอร์ตอื่น (เช่น 3307) แก้ตรงนี้
const DB_NAME = 'doctor';
const DB_USER = 'root';
const DB_PASS = '';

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

function out(array $a): void {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($a, JSON_UNESCAPED_UNICODE);
    exit;
}

// แปลง error ของ PDO เป็นข้อความที่บอกสาเหตุจริง (รายละเอียดเต็มเก็บใน error log)
function dbErrorMessage(PDOException $e): string {
    $driverCode = $e->errorInfo[1] ?? null;   // รหัส error ของ MySQL
    $msg = $e->getMessage();

    if (stripos($msg, 'could not find driver') !== false) {
        return 'PHP ยังไม่ได้เปิด pdo_mysql (เปิด extension=pdo_mysql ใน php.ini แล้วรีสตาร์ท Apache)';
    }
    if (in_array($driverCode, [2002, 2003], true) || stripos($msg, 'refused') !== false) {
        return 'เชื่อมต่อ MySQL ไม่ได้ ตรวจว่ากด Start MySQL แล้ว และพอร์ตตรงกับ DB_PORT';
    }
    if ($driverCode === 1045) {
        return 'ชื่อผู้ใช้หรือรหัสผ่านฐานข้อมูลไม่ถูกต้อง (ตรวจ DB_USER / DB_PASS)';
    }
    if ($driverCode === 1049) {
        return 'ไม่พบฐานข้อมูล ' . DB_NAME . ' ให้นำเข้า setup.sql ก่อน';
    }
    if ($driverCode === 1146) {
        return 'ยังไม่มีตาราง users ให้นำเข้า setup.sql ก่อน';
    }
    if ($driverCode === 1054) {
        return 'ตาราง users มีคอลัมน์ไม่ครบ (ต้องมี name, tel, email, password) ให้นำเข้า setup.sql ใหม่';
    }
    return 'บันทึกข้อมูลไม่สำเร็จ กรุณาลองใหม่อีกครั้ง';
}

ini_set('display_errors', '0'); // กัน error ของ PHP ไปปน JSON

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    out(['ok' => false, 'message' => 'วิธีเรียกไม่ถูกต้อง']);
}

$in   = json_decode(file_get_contents('php://input'), true);
if (!is_array($in)) {
    $in = $_POST; // เผื่อส่งมาแบบฟอร์มปกติ
}
$name = trim((string)($in['name'] ?? ''));
$tel  = trim((string)($in['tel'] ?? ''));
$mail = strtolower(trim((string)($in['email'] ?? '')));
$pw   = (string)($in['password'] ?? '');

if (mb_strlen($name) < 2)                      out(['ok'=>false,'field'=>'name','message'=>'กรอกชื่อ-นามสกุล']);
if (!preg_match('/^0\d{9}$/', $tel))           out(['ok'=>false,'field'=>'tel','message'=>'กรอกเบอร์ 10 หลัก เริ่มด้วย 0']);
if (!filter_var($mail, FILTER_VALIDATE_EMAIL)) out(['ok'=>false,'field'=>'email','message'=>'รูปแบบอีเมลไม่ถูกต้อง']);
if (strlen($pw) < 8)                           out(['ok'=>false,'field'=>'password','message'=>'รหัสผ่านต้องมีอย่างน้อย 8 ตัวอักษร']);

try {
    $pdo = db();

    $q = $pdo->prepare('SELECT tel, email FROM users WHERE tel = ? OR email = ? LIMIT 1');
    $q->execute([$tel, $mail]);
    if ($r = $q->fetch()) {
        if ($r['tel'] === $tel) out(['ok'=>false,'field'=>'tel','message'=>'เบอร์นี้สมัครไว้แล้ว']);
        out(['ok'=>false,'field'=>'email','message'=>'อีเมลนี้สมัครไว้แล้ว']);
    }

    $pdo->prepare('INSERT INTO users (name, tel, email, password) VALUES (?,?,?,?)')
        ->execute([$name, $tel, $mail, password_hash($pw, PASSWORD_DEFAULT)]);

    // ล็อกอินให้อัตโนมัติหลังสมัคร เพื่อให้หน้า member/index.php (require_login('user')) ผ่าน
    $newId = (int)$pdo->lastInsertId();
    session_start();
    session_regenerate_id(true);
    $_SESSION['user_id']  = $newId;
    $_SESSION['id']       = $newId;
    $_SESSION['username'] = $name;
    $_SESSION['name']     = $name;
    $_SESSION['email']    = $mail;
    $_SESSION['role']     = 'user';

    out(['ok'=>true,'user'=>['name'=>$name,'tel'=>$tel,'email'=>$mail]]);
} catch (PDOException $e) {
    error_log('[register] ' . $e->getMessage());
    // สมัครซ้ำพร้อมกัน (UNIQUE ชน)
    if (($e->errorInfo[1] ?? null) === 1062) {
        out(['ok'=>false,'message'=>'เบอร์หรืออีเมลนี้สมัครไว้แล้ว']);
    }
    out(['ok'=>false,'message'=>dbErrorMessage($e)]);
}