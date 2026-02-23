<?php
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$post_id = (int)($_GET['id'] ?? 0);

if ($post_id <= 0) die("Post ID ไม่ถูกต้อง");

// เช็คเจ้าของโพสต์
$own = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT id FROM posts WHERE id=$post_id AND user_id=$user_id"
));
if(!$own) die("คุณไม่มีสิทธิ์ลบโพสต์นี้");

// ฟังก์ชันเช็คตารางมีไหม
function tableExists($conn, $table){
    $table_safe = mysqli_real_escape_string($conn, $table);
    $q = mysqli_query($conn, "SHOW TABLES LIKE '$table_safe'");
    return $q && mysqli_num_rows($q) > 0;
}

// ดึงรูปทั้งหมดก่อน เพื่อลบไฟล์หลังลบ DB
$img_q = mysqli_query($conn, "SELECT image_path FROM post_images WHERE post_id=$post_id");
$files = [];
if($img_q){
    while($r = mysqli_fetch_assoc($img_q)){
        $files[] = $r['image_path'];
    }
}

// เริ่ม transaction
mysqli_begin_transaction($conn);

try {
    // ลบ likes/comments ถ้ามีตาราง
    if (tableExists($conn, 'post_likes')) {
        mysqli_query($conn, "DELETE FROM post_likes WHERE post_id=$post_id");
    }
    if (tableExists($conn, 'comments')) {
        mysqli_query($conn, "DELETE FROM comments WHERE post_id=$post_id");
    }

    // ลบรูปใน DB
    mysqli_query($conn, "DELETE FROM post_images WHERE post_id=$post_id");

    // ลบโพสต์
    mysqli_query($conn, "DELETE FROM posts WHERE id=$post_id AND user_id=$user_id");

    mysqli_commit($conn);
} catch (Exception $e) {
    mysqli_rollback($conn);
    die("ลบไม่สำเร็จ");
}

// ลบไฟล์จริงในโฟลเดอร์
foreach($files as $f){
    $path = "uploads/posts/" . $f;
    if(file_exists($path)){
        @unlink($path);
    }
}

echo "<script>
  alert('ลบโพสต์เรียบร้อย');
  window.location.href='profile.php';
</script>";
