<?php
include 'config.php';
if (!isset($_SESSION['user_id'])) { header("Location:index.php"); exit(); }

$user_id = (int)$_SESSION['user_id'];
$post_id = (int)($_POST['post_id'] ?? 0);
$content = trim($_POST['content'] ?? '');
$back = $_POST['back'] ?? 'home';

if($post_id <= 0 || $content === '') { header("Location:home.php"); exit(); }

$content_safe = mysqli_real_escape_string($conn, $content);

mysqli_query($conn,
  "INSERT INTO comments (post_id, user_id, content, created_at)
   VALUES ($post_id, $user_id, '$content_safe', NOW())"
);

header("Location: view_post.php?id=$post_id&back=$back#comments");
exit();
