<?php
include 'config.php';

if (!isset($_SESSION['user_id'])) { header("Location:index.php"); exit(); }
$user_id = (int)$_SESSION['user_id'];
$post_id = (int)($_GET['id'] ?? 0);

$own = mysqli_fetch_assoc(mysqli_query($conn, "SELECT is_pinned FROM posts WHERE id=$post_id AND user_id=$user_id"));
if(!$own){ die("ไม่มีสิทธิ์"); }

if ((int)$own['is_pinned'] === 1) {
    mysqli_query($conn, "UPDATE posts SET is_pinned=0, pinned_at=NULL WHERE id=$post_id AND user_id=$user_id");
} else {
    mysqli_query($conn, "UPDATE posts SET is_pinned=1, pinned_at=NOW() WHERE id=$post_id AND user_id=$user_id");
}

header("Location: profile.php");
exit();
