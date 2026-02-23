<?php
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$id = (int)$_SESSION['user_id'];
$old_password = $_POST['old_password'] ?? '';
$new_password = $_POST['new_password'] ?? '';

/* ===== validate new password rules ===== */
$errors = [];

if (strlen($new_password) < 8) {
    $errors[] = "รหัสผ่านใหม่ต้องมีอย่างน้อย 8 ตัว";
}
if (!preg_match('/[A-Za-z]/', $new_password)) {
    $errors[] = "รหัสผ่านใหม่ต้องมีตัวอักษรอย่างน้อย 1 ตัว";
}
if (!preg_match('/[0-9]/', $new_password)) {
    $errors[] = "รหัสผ่านใหม่ต้องมีตัวเลขอย่างน้อย 1 ตัว";
}

/* ห้ามตั้งรหัสใหม่ซ้ำกับรหัสเดิม (เทียบ plain text) */
if ($old_password !== '' && $new_password !== '' && $old_password === $new_password) {
    $errors[] = "รหัสผ่านใหม่ห้ามซ้ำกับรหัสผ่านเดิม";
}

if (!empty($errors)) {
    $msg = implode("\\n• ", $errors);
    echo "<script>
        alert('กรุณาตรวจสอบอีกครั้ง:\\n• {$msg}');
        window.history.back();
    </script>";
    exit();
}

/* ===== check old password with DB ===== */
$stmt = $conn->prepare("SELECT password FROM users WHERE id=?");
if(!$stmt){
    echo "<script>alert('เกิดข้อผิดพลาดในการเชื่อมต่อฐานข้อมูล'); window.history.back();</script>";
    exit();
}

$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user || !password_verify($old_password, $user['password'])) {
    echo "<script>
        alert('รหัสผ่านเดิมไม่ถูกต้อง');
        window.history.back();
    </script>";
    exit();
}

/* ===== update new password ===== */
$new_hash = password_hash($new_password, PASSWORD_DEFAULT);

$stmt = $conn->prepare("UPDATE users SET password=? WHERE id=?");
if(!$stmt){
    echo "<script>alert('เกิดข้อผิดพลาดในการบันทึก'); window.history.back();</script>";
    exit();
}

$stmt->bind_param("si", $new_hash, $id);
$stmt->execute();
$stmt->close();

echo "<script>
    alert('เปลี่ยนรหัสผ่านเรียบร้อย');
    window.location.href='profile.php';
</script>";
exit();
