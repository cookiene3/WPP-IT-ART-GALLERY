<?php
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die("Invalid request");
}

$user_id = (int)$_SESSION['user_id'];
$post_id = isset($_POST['post_id']) ? (int)$_POST['post_id'] : 0;

/* รับค่าจากฟอร์ม */
$caption  = $_POST['content']  ?? '';
$hashtags = $_POST['hashtags'] ?? '';

/* escape ป้องกัน SQL error */
$caption_safe  = mysqli_real_escape_string($conn, $caption);
$hashtags_safe = mysqli_real_escape_string($conn, $hashtags);

/* ตรวจสอบสิทธิ์ */
$check = mysqli_query($conn,
    "SELECT id FROM posts 
     WHERE id = $post_id 
     AND user_id = $user_id"
);

if (!$check || mysqli_num_rows($check) === 0) {
    die("คุณไม่มีสิทธิ์แก้ไขโพสต์นี้");
}

/* UPDATE */
$update = mysqli_query($conn,
    "UPDATE posts SET
        caption = '$caption_safe'
     WHERE id = $post_id
     AND user_id = $user_id"
);

if (!$update) {
    die("เกิดข้อผิดพลาดในการบันทึก: " . mysqli_error($conn));
}

/* เสร็จแล้วกลับโปรไฟล์ */
header("Location: profile.php");
exit();
