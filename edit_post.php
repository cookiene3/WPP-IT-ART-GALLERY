<?php
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$post_id = (int)($_GET['id'] ?? 0);
if ($post_id <= 0) die("Post ID ไม่ถูกต้อง");

$q = mysqli_query($conn,
    "SELECT * FROM posts 
     WHERE id=$post_id 
     AND user_id={$_SESSION['user_id']}"
);

if(!$q || mysqli_num_rows($q)==0){
    die("ไม่พบโพสต์ หรือคุณไม่มีสิทธิ์แก้ไข");
}

$post = mysqli_fetch_assoc($q);

$images = mysqli_query($conn,
    "SELECT image_path FROM post_images WHERE post_id=$post_id"
);

$caption = $post['caption'] ?? '';
$visibility = $post['visibility'] ?? 'public';
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<title>แก้ไขโพสต์</title>

<link rel="stylesheet" href="assets/css/bootstrap.min.css">
<link rel="stylesheet" href="assets/css/theme.css">

<style>
.wrap{max-width:700px;margin:28px auto;padding:0 12px;}
.card-soft{
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 18px;
  box-shadow: var(--shadow);
}
label{font-weight:900;margin:10px 0 6px;display:block;}
textarea, select{
  width:100%;
  padding:12px 14px;
  border-radius:14px;
  border:1px solid var(--border);
  background: var(--surface);
  color: var(--text);
  outline:none;
}
textarea{min-height:130px;resize:vertical;}
textarea:focus, select:focus{ box-shadow:0 0 0 3px rgba(108,92,231,.12); border-color:#6c5ce7; }

.images{
  display:grid;
  grid-template-columns:repeat(2,1fr);
  gap:10px;
  margin-top:10px;
}
.images img{
  width:100%;
  aspect-ratio:2/1;
  object-fit:cover;
  border-radius:14px;
  background:#000;
  border:1px solid var(--border);
}
.actions{display:flex;gap:12px;margin-top:16px;}
.actions .btn{flex:1;border-radius:14px;font-weight:900;}
.hint{font-size:12px;color:var(--muted);font-weight:800;margin-top:6px;}
.status{
  display:inline-block;
  font-size:12px;
  padding:6px 10px;
  border-radius:999px;
  background: var(--pill);
  color: var(--text);
  font-weight:900;
  margin-left:8px;
}
.status.ok{ background: rgba(46,204,113,.16); color:#27ae60; }
.status.err{ background: rgba(231,76,60,.16); color:#c0392b; }
.status.saving{ background: rgba(52,152,219,.16); color:#2980b9; }
</style>
</head>

<body>

<?php include 'navbar.php'; 
include 'footer.php';?>

<div class="wrap">
  <div class="card card-soft p-4">

    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
      <h4 class="mb-0 fw-bold">✏️ แก้ไขโพสต์</h4>
      <a href="profile.php" class="btn btn-outline-secondary rounded-4 fw-bold">← กลับโปรไฟล์</a>
    </div>

    <div class="text-muted fw-bold mb-3">สร้างเมื่อ: <?php echo htmlspecialchars($post['created_at']); ?></div>

    <!-- Visibility realtime -->
    <label>การมองเห็นโพสต์ <span id="visStatus" class="status">พร้อม</span></label>
    <select id="visibilitySelect">
      <option value="public"  <?php echo $visibility==='public'?'selected':''; ?>>🌍 สาธารณะ</option>
      <option value="private" <?php echo $visibility==='private'?'selected':''; ?>>🔒 ส่วนตัว</option>
    </select>
    <div class="hint">เปลี่ยนแล้วจะบันทึกทันที</div>

    <form action="edit_post_process.php" method="post" class="mt-3">
      <input type="hidden" name="post_id" value="<?php echo $post_id; ?>">

      <label>รายละเอียดผลงาน</label>
      <textarea name="content" placeholder="อธิบายผลงานของคุณ..."><?php echo htmlspecialchars($caption); ?></textarea>
      <div class="hint">ข้อความเดิมถูกใส่ไว้ให้แล้ว แก้ต่อได้เลย</div>

      <?php if($images && mysqli_num_rows($images)>0): ?>
        <label class="mt-3">รูปภาพในโพสต์</label>
        <div class="images">
          <?php while($img=mysqli_fetch_assoc($images)): ?>
            <img src="uploads/posts/<?php echo htmlspecialchars($img['image_path']); ?>">
          <?php endwhile; ?>
        </div>
      <?php endif; ?>

      <div class="actions">
        <button type="submit" class="btn btn-primary">💾 บันทึกข้อความ</button>
        <button type="button" class="btn btn-danger"
          onclick="if(confirm('คุณต้องการลบโพสต์นี้ใช่ไหม?')) location.href='delete_post.php?id=<?php echo $post_id; ?>'">
          🗑️ ลบโพสต์
        </button>
      </div>
    </form>

  </div>
</div>

<script>
const postId = <?php echo (int)$post_id; ?>;
const select = document.getElementById('visibilitySelect');
const statusEl = document.getElementById('visStatus');
let lastValue = select.value;

function setStatus(text, cls){
  statusEl.className = 'status ' + (cls || '');
  statusEl.textContent = text;
}

select.addEventListener('change', async () => {
  const newValue = select.value;
  setStatus('กำลังบันทึก...', 'saving');

  try{
    const res = await fetch('update_visibility.php', {
      method:'POST',
      headers:{'Content-Type':'application/x-www-form-urlencoded'},
      body:'post_id=' + encodeURIComponent(postId) + '&visibility=' + encodeURIComponent(newValue)
    });
    const data = await res.json();

    if(!data.ok){
      setStatus('ผิดพลาด', 'err');
      select.value = lastValue;
      alert(data.message || 'บันทึกไม่สำเร็จ');
      return;
    }

    lastValue = newValue;
    setStatus('บันทึกแล้ว', 'ok');
    setTimeout(()=>setStatus('พร้อม',''), 1200);

  }catch(e){
    setStatus('ผิดพลาด', 'err');
    select.value = lastValue;
    alert('เชื่อมต่อไม่สำเร็จ');
  }
});
</script>

</body>
</html>
