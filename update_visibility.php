<?php
include 'config.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['ok'=>false,'message'=>'ยังไม่ได้เข้าสู่ระบบ']);
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$post_id = (int)($_POST['post_id'] ?? 0);
$visibility = $_POST['visibility'] ?? '';

if ($post_id <= 0 || !in_array($visibility, ['public','private'], true)) {
    echo json_encode(['ok'=>false,'message'=>'ข้อมูลไม่ถูกต้อง']);
    exit();
}

// เช็คเจ้าของโพสต์
$own = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT id FROM posts WHERE id=$post_id AND user_id=$user_id"
));
if (!$own) {
    echo json_encode(['ok'=>false,'message'=>'คุณไม่มีสิทธิ์แก้ไขโพสต์นี้']);
    exit();
}

// อัปเดตทันที
$vis_safe = mysqli_real_escape_string($conn, $visibility);
$ok = mysqli_query($conn,
    "UPDATE posts SET visibility='$vis_safe' WHERE id=$post_id AND user_id=$user_id"
);

if (!$ok) {
    echo json_encode(['ok'=>false,'message'=>'บันทึกไม่สำเร็จ: '.mysqli_error($conn)]);
    exit();
}

echo json_encode(['ok'=>true,'visibility'=>$visibility]);
