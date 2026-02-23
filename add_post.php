<?php
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];

/* ===== บันทึกโพสต์ ===== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $caption    = trim($_POST['caption'] ?? '');
    $visibility = $_POST['visibility'] ?? 'public';
    if (!in_array($visibility, ['public','private'], true)) $visibility = 'public';

    // สร้างโพสต์
    $stmt = $conn->prepare(
        "INSERT INTO posts (user_id, caption, visibility, created_at)
         VALUES (?, ?, ?, NOW())"
    );
    if(!$stmt) die("SQL error: " . $conn->error);

    $stmt->bind_param("iss", $user_id, $caption, $visibility);
    $stmt->execute();
    $post_id = $stmt->insert_id;
    $stmt->close();

    // อัปโหลดรูป (หลายรูป)
    if (!empty($_FILES['images']['name'][0])) {

        if(!is_dir("uploads/posts")) mkdir("uploads/posts", 0777, true);

        foreach ($_FILES['images']['name'] as $i => $name) {

            if (($_FILES['images']['error'][$i] ?? 1) === 0) {

                $tmp = $_FILES['images']['tmp_name'][$i];
                $mime = mime_content_type($tmp);

                // อนุญาตเฉพาะรูป
                $allow = [
                    'image/jpeg' => 'jpg',
                    'image/png'  => 'png',
                    'image/webp' => 'webp'
                ];
                if (!isset($allow[$mime])) continue;

                $ext = $allow[$mime];
                $newName = time() . "_" . bin2hex(random_bytes(4)) . "." . $ext;
                $target = "uploads/posts/" . $newName;

                if (move_uploaded_file($tmp, $target)) {
                    $stmtImg = $conn->prepare(
                        "INSERT INTO post_images (post_id, image_path)
                         VALUES (?, ?)"
                    );
                    if($stmtImg){
                        $stmtImg->bind_param("is", $post_id, $newName);
                        $stmtImg->execute();
                        $stmtImg->close();
                    }
                }
            }
        }
    }

    echo "<script>
        alert('โพสต์ผลงานเรียบร้อย 🎨');
        window.location.href='profile.php';
    </script>";
    exit();
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<title>เพิ่มผลงาน | WPP IT Art Gallery</title>

<link rel="stylesheet" href="assets/css/bootstrap.min.css">
<link rel="stylesheet" href="assets/css/theme.css">

<style>
.wrap{max-width:980px;margin:26px auto;padding:0 12px;}
.card-soft{
  max-width: 680px;
  margin: 0 auto;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 18px;
  box-shadow: var(--shadow);
}
.hint{color:var(--muted);font-weight:800;font-size:12px;}
label{font-weight:900;color:var(--text);}
.form-control, .form-select{
  border-radius: 14px;
  border: 1px solid var(--border);
  background: var(--surface);
  color: var(--text);
  font-weight: 800;
}
.form-control::placeholder{color:var(--muted);font-weight:800;}
.btn-primary{
  border-radius: 14px;
  font-weight: 900;
}
.preview{
  display:grid;
  grid-template-columns: repeat(2, 1fr);
  gap:10px;
}
.preview img{
  width:100%;
  aspect-ratio:2/1;
  object-fit:contain;
  background:#000;
  border:1px solid var(--border);
  border-radius:14px;
}
</style>
</head>

<body>

<?php include 'navbar.php'; include 'footer.php';?>

<div class="wrap">
  <div class="card card-soft p-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
      <h4 class="fw-bold mb-0">🎨 เพิ่มผลงานใหม่</h4>
      <a class="btn btn-outline-secondary rounded-4 fw-bold" href="profile.php">← กลับโปรไฟล์</a>
    </div>
    <div class="hint mb-3">ใส่คำอธิบาย + #hashtag และอัปโหลดรูปได้หลายรูป</div>

    <form method="post" enctype="multipart/form-data">

      <div class="mb-3">
        <label class="mb-2">คำอธิบายผลงาน</label>
        <textarea class="form-control" name="caption" rows="4"
          placeholder="พิมพ์คำอธิบายผลงาน เช่น #cute #cool #realistic"></textarea>
        <div class="hint mt-1">ใช้ # เพื่อแยกหมวดหมู่ (เช่น #cute #cool)</div>
      </div>

      <div class="mb-3">
        <label class="mb-2">รูปผลงาน</label>
        <input class="form-control" type="file" name="images[]" accept="image/*" multiple required id="imagesInput">
        <div class="hint mt-1">รองรับหลายรูป • คลิกเลือกได้มากกว่า 1 รูป</div>

        <div class="preview mt-3" id="preview" style="display:none;"></div>
      </div>

      <div class="mb-3">
        <label class="mb-2">การมองเห็น</label>
        <select class="form-select" name="visibility">
          <option value="public">🌍 สาธารณะ</option>
          <option value="private">🔒 ส่วนตัว</option>
        </select>
        <div class="hint mt-1">ถ้าเป็น “ส่วนตัว” คนอื่นจะมองไม่เห็น</div>
      </div>

      <button type="submit" class="btn btn-primary w-100 py-3">โพสต์ผลงาน</button>
    </form>
  </div>
</div>

<script>
// preview รูปก่อนโพสต์ (ให้ดูพอดี 2:1)
const input = document.getElementById('imagesInput');
const preview = document.getElementById('preview');

input?.addEventListener('change', () => {
  preview.innerHTML = '';
  const files = Array.from(input.files || []);
  if(files.length === 0){
    preview.style.display = 'none';
    return;
  }
  preview.style.display = 'grid';

  files.slice(0, 6).forEach(file => {
    if(!file.type.startsWith('image/')) return;
    const img = document.createElement('img');
    img.src = URL.createObjectURL(file);
    preview.appendChild(img);
  });
});
</script>

</body>
</html>
