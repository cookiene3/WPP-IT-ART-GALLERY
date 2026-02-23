<?php include 'config.php'; ?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<title>สมัครสมาชิก | WPP IT Art Gallery</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    min-height: 100vh;
    font-family: Arial, sans-serif;
    background: linear-gradient(135deg, #00cec9, #6c5ce7);
    display: flex;
    align-items: center;
    justify-content: center;
}

.register-card {
    width: 100%;
    max-width: 480px;
    background: #ffffff;
    padding: 35px 30px;
    border-radius: 22px;
    box-shadow: 0 10px 25px rgba(0,0,0,0.2);
}

.register-card h1 {
    margin: 0;
    text-align: center;
    color: #6c5ce7;
}

.register-card p {
    text-align: center;
    color: #555;
    font-size: 14px;
    margin-bottom: 25px;
}

.form-group {
    margin-bottom: 15px;
}

.form-group label {
    display: block;
    margin-bottom: 6px;
    font-weight: bold;
    font-size: 14px;
}

.form-group input {
    width: 100%;
    padding: 12px;
    border-radius: 12px;
    border: 1px solid #ccc;
    font-size: 15px;
}

.password-hint {
    font-size: 12px;
    color: #666;
    margin-top: 4px;
}

button {
    width: 100%;
    padding: 13px;
    border-radius: 14px;
    border: none;
    background: #6c5ce7;
    color: white;
    font-size: 16px;
    font-weight: bold;
    cursor: pointer;
    margin-top: 10px;
}

button:hover {
    opacity: 0.9;
}

.back-link {
    text-align: center;
    margin-top: 18px;
}

.back-link a {
    color: #6c5ce7;
    font-weight: bold;
    text-decoration: none;
}

.back-link a:hover {
    text-decoration: underline;
}
</style>
</head>

<body>

<div class="register-card">
    <h1>📝 สมัครสมาชิก</h1>
    <p>WPP IT Art Gallery</p>

    <form action="register_process.php" method="post">

        <div class="form-group">
            <label>รหัสนักศึกษา</label>
            <input type="text" name="student_id" required>
        </div>

        <div class="form-group">
            <label>ชื่อบัญชี(ชื่อเล่น/นามปากกา)</label>
            <input type="text" name="name" required>
        </div>

        <div class="form-group">
            <label>อีเมล (Gmail)</label>
            <input type="email" name="username" required>
        </div>

        <div class="form-group">
            <label>รหัสผ่าน</label>
            <input type="password" name="password" required>
            <div class="password-hint">
                • อย่างน้อย 8 ตัว <br>
                • มีตัวอักษรอย่างน้อย 1 ตัว <br>
                • มีตัวเลขอย่างน้อย 1 ตัว
            </div>
        </div>

        <button type="submit">สมัครสมาชิก</button>
    </form>

    <div class="back-link">
        มีบัญชีแล้ว? <a href="index.php">เข้าสู่ระบบ</a>
    </div>
</div>

</body>
</html>
