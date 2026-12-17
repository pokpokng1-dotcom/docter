<?php
// วางไฟล์นี้ในโฟลเดอร์เดียวกับ auth.php (โฟลเดอร์แม่ของหน้าผู้ใช้)
// เพราะหน้าผู้ใช้เรียก ../logout.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ล้างข้อมูลใน session ทั้งหมด
$_SESSION = [];

// ลบคุกกี้ session ออกจากเบราว์เซอร์
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}

// ทำลาย session บนเซิร์ฟเวอร์
session_destroy();

// ล้างสถานะล็อกอินฝั่งเบราว์เซอร์ แล้วกลับไปหน้า index
$to = 'index.php'; // แก้ชื่อไฟล์ตรงนี้ถ้าหน้าแรกของคุณชื่ออื่น
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="utf-8">
<title>กำลังออกจากระบบ</title>
<noscript><meta http-equiv="refresh" content="0;url=<?= $to ?>"></noscript>
</head>
<body>
<script>
try { localStorage.removeItem("cj_session"); } catch (e) {}
location.replace(<?= json_encode($to) ?>);
</script>
</body>
</html>