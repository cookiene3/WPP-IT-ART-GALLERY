<?php
include 'config.php';

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

if ($username === '' || $password === '') {
  echo "<script>alert('กรอกข้อมูลให้ครบ'); window.history.back();</script>";
  exit();
}

$stmt = $conn->prepare("SELECT id, name, username, password, role, profile_image FROM users WHERE username=? AND role='admin' LIMIT 1");
$stmt->bind_param("s", $username);
$stmt->execute();
$res = $stmt->get_result();
$u = $res->fetch_assoc();
$stmt->close();

if (!$u || !password_verify($password, $u['password'])) {
  echo "<script>alert('ข้อมูลไม่ถูกต้อง หรือไม่ใช่บัญชีแอดมิน'); window.history.back();</script>";
  exit();
}

$_SESSION['user_id'] = (int)$u['id'];
$_SESSION['name'] = $u['name'];
$_SESSION['username'] = $u['username'];
$_SESSION['role'] = $u['role'];
$_SESSION['profile_image'] = $u['profile_image'] ?? 'default.png';

header("Location: admin_dashboard.php");
exit();
