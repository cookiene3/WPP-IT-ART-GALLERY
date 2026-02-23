<?php
include 'config.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
  echo json_encode(['ok'=>false,'message'=>'ยังไม่ได้เข้าสู่ระบบ']);
  exit();
}

$user_id = (int)$_SESSION['user_id'];
$post_id = (int)($_POST['post_id'] ?? 0);

if ($post_id <= 0) {
  echo json_encode(['ok'=>false,'message'=>'post_id ไม่ถูกต้อง']);
  exit();
}

// toggle like
$liked = mysqli_fetch_assoc(mysqli_query($conn,
  "SELECT id FROM post_likes WHERE post_id=$post_id AND user_id=$user_id LIMIT 1"
));

if ($liked) {
  mysqli_query($conn, "DELETE FROM post_likes WHERE post_id=$post_id AND user_id=$user_id");
  $nowLiked = false;
} else {
  mysqli_query($conn, "INSERT IGNORE INTO post_likes (post_id,user_id) VALUES ($post_id,$user_id)");
  $nowLiked = true;
}

$row = mysqli_fetch_assoc(mysqli_query($conn,
  "SELECT COUNT(*) AS c FROM post_likes WHERE post_id=$post_id"
));

echo json_encode([
  'ok'=>true,
  'liked'=>$nowLiked,
  'like_count'=>(int)($row['c'] ?? 0)
]);
