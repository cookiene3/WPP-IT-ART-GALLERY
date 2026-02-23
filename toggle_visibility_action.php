<?php
include 'config.php';

if (!isset($_SESSION['user_id'])) { header("Location:index.php"); exit(); }
$user_id = (int)$_SESSION['user_id'];
$post_id = (int)($_GET['id'] ?? 0);

$own = mysqli_fetch_assoc(mysqli_query($conn, "SELECT visibility FROM posts WHERE id=$post_id AND user_id=$user_id"));
if(!$own){ die("ไม่มีสิทธิ์"); }

$cur = $own['visibility'] ?? 'public';
$next = ($cur === 'public') ? 'private' : 'public';

mysqli_query($conn, "UPDATE posts SET visibility='$next' WHERE id=$post_id AND user_id=$user_id");

header("Location: profile.php");
exit();
