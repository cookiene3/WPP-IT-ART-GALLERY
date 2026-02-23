<?php
include 'config.php';

$student_id = trim($_POST['student_id']);
$name       = trim($_POST['name']);
$username   = trim($_POST['username']);
$password   = $_POST['password'];

/* ตรวจรหัสผ่าน */
$pattern = "/^(?=.*[A-Za-z])(?=.*\d)[A-Za-z\d]{8,}$/";

if (!preg_match($pattern, $password)) {
    echo "<script>
        alert('รหัสผ่านต้องยาวอย่างน้อย 8 ตัว และต้องมีตัวอักษรกับตัวเลขอย่างน้อย 1 ตัว');
        window.history.back();
    </script>";
    exit();
}

/* hash password */
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

/* ตรวจ username ซ้ำ */
$check = $conn->prepare("SELECT id FROM users WHERE username = ?");
$check->bind_param("s", $username);
$check->execute();
$check->store_result();

if ($check->num_rows > 0) {
    echo "<script>
        alert('อีเมลนี้ถูกใช้งานแล้ว');
        window.location.href='register.php';
    </script>";
    exit();
}
$check->close();

/* insert */
$stmt = $conn->prepare(
    "INSERT INTO users (student_id, name, username, password) 
     VALUES (?, ?, ?, ?)"
);
$stmt->bind_param("ssss", $student_id, $name, $username, $hashedPassword);

if ($stmt->execute()) {
    echo "<script>
        alert('สมัครสมาชิกสำเร็จ');
        window.location.href='index.php';
    </script>";
} else {
    echo "<script>
        alert('เกิดข้อผิดพลาด กรุณาลองใหม่');
        window.history.back();
    </script>";
}

$stmt->close();
$conn->close();
