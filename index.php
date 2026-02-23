<?php
include 'config.php';

/* ถ้า login แล้ว -> ไป home ทันที */
if (isset($_SESSION['user_id'])) {
  header("Location: home.php");
  exit();
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<title>เข้าสู่ระบบ | WPP IT Art Gallery</title>

<style>
* { box-sizing: border-box; }
body {
  margin: 0;
  min-height: 100vh;
  font-family: Arial, sans-serif;
  background: linear-gradient(135deg, #6c5ce7, #00cec9);
  display: flex;
  align-items: center;
  justify-content: center;
}

/* กล่อง login */
.login-card {
  width: 100%;
  max-width: 420px;
  background: #ffffff;
  padding: 35px 30px;
  border-radius: 22px;
  box-shadow: 0 10px 25px rgba(0,0,0,0.2);
  text-align: center;
}

.login-card h1 {
  margin: 0;
  font-size: 26px;
  color: #6c5ce7;
}
.login-card p.subtitle {
  margin: 8px 0 25px;
  color: #555;
  font-size: 14px;
}

/* กลุ่มฟอร์ม */
.form-group { text-align: left; margin-bottom: 16px; }
.form-group label {
  display: block; margin-bottom: 6px;
  font-size: 14px; font-weight: bold; color: #444;
}
.form-group input {
  width: 100%; padding: 12px;
  border-radius: 12px; border: 1px solid #ccc;
  font-size: 15px;
}

/* ปุ่ม */
button {
  width: 100%;
  padding: 13px;
  margin-top: 10px;
  border-radius: 14px;
  border: none;
  background: #6c5ce7;
  color: white;
  font-size: 16px;
  font-weight: bold;
  cursor: pointer;
}
button:hover { opacity: 0.9; }

/* ปุ่มเยี่ยมชม */
.visit-btn{
  display:inline-block;
  width: 100%;
  margin-top: 10px;
  padding: 12px;
  border-radius: 14px;
  border: 2px solid #6c5ce7;
  background: #fff;
  color: #6c5ce7;
  font-weight: bold;
  text-decoration:none;
}
.visit-btn:hover{ background:#f3f0ff; }

/* ลิงก์ */
.links { margin-top: 18px; font-size: 14px; }
.links a { color: #6c5ce7; text-decoration: none; font-weight: bold; }
.links a:hover { text-decoration: underline; }
</style>
</head>

<body>

<div class="login-card">
  <h1>🎨 WPP IT Art Gallery</h1>
  <p class="subtitle">แหล่งรวมผลงานศิลปะและการสร้างสรรค์</p>

  <form action="login_process.php" method="post">
    <div class="form-group">
      <label>อีเมล (Gmail)</label>
      <input type="text" name="username" placeholder="example@gmail.com" required>
    </div>

    <div class="form-group">
      <label>รหัสผ่าน</label>
      <input type="password" name="password" placeholder="••••••••" required>
    </div>

    <button type="submit">เข้าสู่ระบบ</button>
  </form>

  <!-- ✅ ปุ่มเยี่ยมชม (ไม่ต้องล็อกอิน) -->
  <a class="visit-btn" href="preview_art.php">👀 เยี่ยมชมผลงาน</a>

  <div class="links">
    ยังไม่มีบัญชี? <a href="register.php">สมัครสมาชิก</a>
  </div>
</div>

</body>
</html>
