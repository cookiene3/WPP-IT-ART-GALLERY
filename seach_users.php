<?php
include 'config.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
  echo json_encode(['ok'=>false]);
  exit();
}

$q = trim($_GET['q'] ?? '');
if ($q === '') {
  echo json_encode(['ok'=>true,'users'=>[]]);
  exit();
}

$like = "%{$q}%";

// จัดอันดับให้ “ตรงต้นคำ” มาก่อน
$stmt = $conn->prepare("
  SELECT id, name, username, profile_image
  FROM users
  WHERE username LIKE ? OR name LIKE ?
  ORDER BY
    CASE WHEN username LIKE CONCAT(?, '%') THEN 0 ELSE 1 END,
    username ASC
  LIMIT 3
");
$stmt->bind_param("sss", $like, $like, $q);
$stmt->execute();
$res = $stmt->get_result();

$users = [];
while($row = $res->fetch_assoc()){
  $img = $row['profile_image'] ?: 'default.png';
  if(!file_exists("uploads/profile/".$img)) $img = 'default.png';
  $users[] = [
    'id' => (int)$row['id'],
    'name' => $row['name'],
    'username' => $row['username'],
    'profile_image' => $img
  ];
}
$stmt->close();

echo json_encode(['ok'=>true,'users'=>$users]);
