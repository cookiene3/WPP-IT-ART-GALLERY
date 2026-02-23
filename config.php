<?php
// config.php
date_default_timezone_set('Asia/Bangkok');
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ===== DB CONFIG =====
$db_host = "localhost";
$db_user = "root";
$db_pass = "";                  // ถ้ามีรหัสผ่านให้ใส่
$db_name = "college_contest_new";  // ✅ ใช้ฐานข้อมูลใหม่

$conn = mysqli_connect($db_host, $db_user, $db_pass, $db_name);
if (!$conn) {
    die("เชื่อมต่อฐานข้อมูลไม่สำเร็จ: " . mysqli_connect_error());
}

mysqli_set_charset($conn, "utf8mb4");
// date_default_timezone_set("Asia/Bangkok");
