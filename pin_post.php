<?php
include 'config.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
  echo json_encode(['ok'=>false,'message'=>'not logged in']); exit();
}

$user_id = (int)$_SESSION['user_id'];
$post_id = (int)($_POST['post_id'] ?? 0);
$action  = $_POST['action'] ?? 'pin';

if ($post_id <= 0) {
  echo json_encode(['ok'=>false,'message'=>'invalid post']); exit();
}

// ต้องเป็นเจ้าของโพสต์เท่านั้น
$own = mysqli_fetch_assoc(mysqli_query($conn, "SELECT id FROM posts WHERE id=$post_id AND user_id=$user_id"));
if (!$own) { echo json_encode(['ok'=>false,'message'=>'no permission']); exit(); }

if ($action === 'unpin') {
  mysqli_query($conn, "UPDATE posts SET is_pinned=0, pinned_at=NULL WHERE id=$post_id AND user_id=$user_id");
} else {
  mysqli_query($conn, "UPDATE posts SET is_pinned=1, pinned_at=NOW() WHERE id=$post_id AND user_id=$user_id");
}

echo json_encode(['ok'=>true]);
