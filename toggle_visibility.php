<?php
include 'config.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
  echo json_encode(['ok'=>false,'message'=>'not logged in']); exit();
}

$user_id = (int)$_SESSION['user_id'];
$post_id = (int)($_POST['post_id'] ?? 0);
$vis = $_POST['visibility'] ?? 'public';

if ($post_id <= 0 || !in_array($vis, ['public','private'], true)) {
  echo json_encode(['ok'=>false,'message'=>'invalid']); exit();
}

$own = mysqli_fetch_assoc(mysqli_query($conn, "SELECT id FROM posts WHERE id=$post_id AND user_id=$user_id"));
if (!$own) { echo json_encode(['ok'=>false,'message'=>'no permission']); exit(); }

mysqli_query($conn, "UPDATE posts SET visibility='$vis' WHERE id=$post_id AND user_id=$user_id");
echo json_encode(['ok'=>true]);
