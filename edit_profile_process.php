<?php
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$name = trim($_POST['name'] ?? '');
$username = trim($_POST['username'] ?? '');

if ($name === '' || $username === '') {
    echo "<script>alert('กรอกข้อมูลให้ครบ'); window.history.back();</script>";
    exit();
}

// กัน username ซ้ำ (ยกเว้นตัวเอง)
$chk = $conn->prepare("SELECT id FROM users WHERE username=? AND id<>?");
$chk->bind_param("si", $username, $user_id);
$chk->execute();
$chk->store_result();
if ($chk->num_rows > 0) {
    $chk->close();
    echo "<script>alert('อีเมลนี้ถูกใช้งานแล้ว'); window.history.back();</script>";
    exit();
}
$chk->close();

// ดึงรูปเดิมไว้ลบทีหลัง (ถ้ามีการอัปโหลดใหม่)
$old = $conn->prepare("SELECT profile_image FROM users WHERE id=?");
$old->bind_param("i", $user_id);
$old->execute();
$oldRow = $old->get_result()->fetch_assoc();
$old->close();
$oldImage = $oldRow['profile_image'] ?? 'default.png';

$newImageName = null;

// ถ้ามีรูปอัปโหลด
if (!empty($_FILES['profile_image']['name'])) {

    if (!is_dir("uploads/profile")) {
        mkdir("uploads/profile", 0777, true);
    }

    // จำกัดขนาด 5MB
    if ($_FILES['profile_image']['size'] > 5 * 1024 * 1024) {
        echo "<script>alert('ไฟล์ใหญ่เกิน 5MB'); window.history.back();</script>";
        exit();
    }

    // ตรวจชนิดไฟล์แบบจริง (mime)
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $_FILES['profile_image']['tmp_name']);
    finfo_close($finfo);

    $allowed = ['image/jpeg'=>'jpg', 'image/png'=>'png', 'image/webp'=>'webp'];
    if (!isset($allowed[$mime])) {
        echo "<script>alert('รองรับเฉพาะ JPG / PNG / WEBP'); window.history.back();</script>";
        exit();
    }

    $ext = $allowed[$mime];
    $newImageName = time() . "_" . $user_id . "_" . bin2hex(random_bytes(4)) . "." . $ext;
    $target = "uploads/profile/" . $newImageName;

    if (!move_uploaded_file($_FILES['profile_image']['tmp_name'], $target)) {
        echo "<script>alert('อัปโหลดรูปไม่สำเร็จ'); window.history.back();</script>";
        exit();
    }
}

// UPDATE (ไม่แก้ student_id)
if ($newImageName) {
    $stmt = $conn->prepare("UPDATE users SET name=?, username=?, profile_image=? WHERE id=?");
    $stmt->bind_param("sssi", $name, $username, $newImageName, $user_id);
} else {
    $stmt = $conn->prepare("UPDATE users SET name=?, username=? WHERE id=?");
    $stmt->bind_param("ssi", $name, $username, $user_id);
}

$ok = $stmt->execute();
$stmt->close();

if (!$ok) {
    echo "<script>alert('บันทึกไม่สำเร็จ'); window.history.back();</script>";
    exit();
}

// ลบรูปเก่า ถ้าไม่ใช่ default
if ($newImageName && $oldImage && $oldImage !== 'default.png') {
    $oldPath = "uploads/profile/" . $oldImage;
    if (file_exists($oldPath)) @unlink($oldPath);
}

// อัปเดต session ให้ navbar เปลี่ยนทันที
$_SESSION['name'] = $name;
// (ถ้าคุณเก็บ username ใน session ก็อัปเดตได้)
$_SESSION['username'] = $username;
if ($newImageName) $_SESSION['profile_image'] = $newImageName;

echo "<script>
    alert('บันทึกโปรไฟล์เรียบร้อย');
    window.location.href='profile.php';
</script>";
