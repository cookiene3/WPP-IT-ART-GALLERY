<?php
include 'config.php';

$id = $_SESSION['user_id'];
$student_id = $_POST['student_id'];
$name = $_POST['name'];

mysqli_query($conn,
    "UPDATE users SET student_id='$student_id', name='$name' WHERE id=$id"
);

header("Location: profile.php");
