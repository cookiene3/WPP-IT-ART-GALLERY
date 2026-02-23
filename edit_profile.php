<?php
include 'config.php';

// ตรวจสอบ login
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// ดึงข้อมูลผู้ใช้
$id = $_SESSION['user_id'];
$stmt = $conn->prepare(
    "SELECT student_id, name, username, profile_image 
     FROM users WHERE id = ?"
);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

// รูปโปรไฟล์ (กันรูปหาย)
$profileImage = $user['profile_image'] ?? 'default.png';
if (!file_exists("uploads/profile/" . $profileImage)) {
    $profileImage = 'default.png';
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<title>แก้ไขโปรไฟล์</title>

<style>
/* รีเซ็ตให้คำนวณขนาดตรงกันทั้งหมด */
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    background: #ecf0f1;
    font-family: Arial, sans-serif;
}

.card {
    max-width: 480px;
    margin: 60px auto;
    background: #ffffff;
    padding: 30px;
    border-radius: 22px;
    box-shadow: 0 8px 20px rgba(0,0,0,0.15);
}

.card h2 {
    text-align: center;
    margin-bottom: 25px;
}

/* รูปโปรไฟล์ */
.profile-preview {
    text-align: center;
    margin-bottom: 25px;
}

.profile-preview img {
    width: 140px;
    height: 140px;
    border-radius: 50%;
    object-fit: cover;
    border: 4px solid #6c5ce7;
}

/* กลุ่มฟอร์ม */
.form-group {
    margin-bottom: 16px;
}

.form-group label {
    display: block;
    margin-bottom: 6px;
    font-size: 14px;
    color: #444;
    font-weight: bold;
}

.form-group small {
    display: block;
    margin-bottom: 6px;
    font-size: 12px;
    color: #777;
}

/* ช่องกรอก */
.form-group input {
    width: 100%;
    padding: 12px;
    border-radius: 12px;
    border: 1px solid #ccc;
    font-size: 15px;
}

/* ช่องที่แก้ไม่ได้ */
input[readonly] {
    background: #f1f2f6;
    color: #666;
    cursor: not-allowed;
}

/* ปุ่ม */
button {
    width: 100%;
    padding: 12px; /* เท่ากับ input */
    margin-top: 10px;
    border-radius: 12px; /* เท่ากับ input */
    border: none;
    background: #6c5ce7;
    color: #fff;
    font-size: 16px;
    font-weight: bold;
    cursor: pointer;
}

button:hover {
    opacity: 0.9;
}

</style>
</head>

<body>

<?php   include 'navbar.php';
        include 'footer.php';?>

<div class="card">
    <h2>📝 แก้ไขโปรไฟล์</h2>

    <div class="profile-preview">
        <img src="uploads/profile/<?php 
            echo htmlspecialchars($profileImage) . '?v=' . time(); 
        ?>">

    </div>

    <form action="edit_profile_process.php" method="post" enctype="multipart/form-data">

        <!-- รหัสนักศึกษา -->
        <div class="form-group">
            <label>รหัสนักศึกษา</label>
            <small>ไม่สามารถแก้ไขข้อมูลส่วนนี้ได้</small>
            <input type="text"
                   name="student_id"
                   value="<?php echo htmlspecialchars($user['student_id']); ?>"
                   readonly>
        </div>

        <!-- ชื่อ -->
        <div class="form-group">
            <label>ชื่อ - นามสกุล</label>
            <small>ชื่อที่ใช้แสดงบนโปรไฟล์</small>
            <input type="text"
                   name="name"
                   value="<?php echo htmlspecialchars($user['name']); ?>"
                   required>
        </div>

        <!-- Gmail -->
        <div class="form-group">
            <label>อีเมล (Gmail)</label>
            <small>ใช้สำหรับเข้าสู่ระบบ</small>
            <input type="email"
                   name="username"
                   value="<?php echo htmlspecialchars($user['username']); ?>"
                   required>
        </div>

        <!-- รูปโปรไฟล์ -->
        <div class="form-group">
            <label>รูปโปรไฟล์</label>
            <small>รองรับไฟล์ JPG, PNG</small>
            <input type="file" name="profile_image" accept="image/*">
        </div>

        <button type="submit">บันทึกโปรไฟล์</button>
    </form>
</div>

</body>
</html>
