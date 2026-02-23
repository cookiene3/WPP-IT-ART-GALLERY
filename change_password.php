<?php
include 'config.php';
if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit(); }
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<title>เปลี่ยนรหัสผ่าน</title>

<link rel="stylesheet" href="assets/css/bootstrap.min.css">
<link rel="stylesheet" href="assets/css/theme.css">

<style>
.wrap{max-width:980px;margin:26px auto;padding:0 12px;}
.card-soft{
  max-width: 520px;
  margin: 0 auto;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 18px;
  box-shadow: var(--shadow);
}
.label{font-weight:900;color:var(--text);}
.hint{color:var(--muted);font-weight:800;font-size:12px;line-height:1.6;}
.password-wrap{position:relative;}
.password-wrap input{padding-right:44px;}
.eye-btn{
  position:absolute;
  right:10px;
  top:50%;
  transform:translateY(-50%);
  border:1px solid var(--border);
  background:var(--pill);
  width:34px;height:34px;
  border-radius:12px;
  display:grid;place-items:center;
  cursor:pointer;
}
.eye-btn svg{width:18px;height:18px;display:block;fill:none;stroke:var(--text);stroke-width:2;}
</style>
</head>

<body>

<?php include 'navbar.php'; ?><?php include 'footer.php'; ?>

<div class="wrap">
  <div class="card card-soft p-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
      <h4 class="fw-bold mb-0">🔐 เปลี่ยนรหัสผ่าน</h4>
      <a class="btn btn-outline-secondary rounded-4 fw-bold" href="profile.php">← กลับโปรไฟล์</a>
    </div>

    <div class="hint mb-3">
      • รหัสผ่านใหม่ ต้องมีอย่างน้อย 8 ตัว<br>
      • มีตัวอักษรอย่างน้อย 1 ตัว<br>
      • มีตัวเลขอย่างน้อย 1 ตัว
    </div>

    <form action="change_password_process.php" method="post">
      <div class="mb-3">
        <div class="label mb-2">รหัสผ่านเดิม</div>
        <div class="password-wrap">
          <input class="form-control rounded-4" type="password" name="old_password" id="old_password" required>
          <button class="eye-btn" type="button" onclick="togglePw('old_password', this)" aria-label="toggle">
            <svg viewBox="0 0 24 24"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><path d="M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z"/></svg>
          </button>
        </div>
      </div>

      <div class="mb-3">
        <div class="label mb-2">รหัสผ่านใหม่</div>
        <div class="password-wrap">
          <input class="form-control rounded-4" type="password" name="new_password" id="new_password" required>
          <button class="eye-btn" type="button" onclick="togglePw('new_password', this)" aria-label="toggle">
            <svg viewBox="0 0 24 24"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><path d="M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z"/></svg>
          </button>
        </div>
        <div class="hint mt-2">* ห้ามตั้ง “รหัสผ่านใหม่” ซ้ำกับ “รหัสผ่านเดิม”</div>
      </div>

      <button class="btn btn-primary w-100 py-3 rounded-4 fw-bold" type="submit">บันทึกรหัสผ่าน</button>
    </form>
  </div>
</div>

<script>
function togglePw(id, btn){
  const input = document.getElementById(id);
  input.type = (input.type === 'password') ? 'text' : 'password';
}
</script>

</body>
</html>
