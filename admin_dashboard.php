<?php
include 'config.php';
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
  header("Location: index_admin.php");
  exit();
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<title>Admin Dashboard</title>
<link rel="stylesheet" href="assets/css/bootstrap.min.css">
<style>
.wrap{max-width:920px;margin:28px auto;padding:0 12px;}
.card-soft{border:1px solid var(--app-border);border-radius:18px;box-shadow:var(--app-shadow);background:var(--app-surface);}
</style>
</head>
<body>
<?php include 'navbar.php'; ?>

<div class="wrap">
  <div class="card card-soft p-4">
    <h4 class="fw-bold">👑 Admin Dashboard</h4>
    <div class="text-muted fw-bold">เมนูแอดมินถูกเพิ่มใน navbar แล้ว (ทำไว้ก่อน)</div>
  </div>
</div>

</body>
</html>
