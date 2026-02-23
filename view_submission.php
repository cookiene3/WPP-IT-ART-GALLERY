<?php
include 'config.php';

if (!isset($_SESSION['user_id'])) { header("Location:index.php"); exit(); }

$uid = (int)$_SESSION['user_id'];
$isAdmin = (($_SESSION['role'] ?? '') === 'admin');

$submission_id = (int)($_GET['id'] ?? 0);
$back = $_GET['back'] ?? 'score'; // score|contest
$contest_id = (int)($_GET['contest'] ?? 0);

if($submission_id<=0) die("ไม่พบการส่ง");

$sub = mysqli_fetch_assoc(mysqli_query($conn, "
SELECT s.*, u.name, u.username, u.profile_image, c.title AS contest_title, c.id AS contest_id
FROM contest_submissions s
JOIN users u ON s.user_id=u.id
JOIN contests c ON s.contest_id=c.id
WHERE s.id=$submission_id
LIMIT 1
"));
if(!$sub) die("ไม่พบการส่ง");

/* สิทธิ์: admin ดูได้ทุกคน / user ดูได้เฉพาะของตัวเอง */
if(!$isAdmin && (int)$sub['user_id'] !== $uid){
  die("คุณไม่มีสิทธิ์ดูหน้านี้");
}

$avatar = $sub['profile_image'] ?? 'default.png';
if(!file_exists("uploads/profile/".$avatar)) $avatar='default.png';

$imgs = mysqli_query($conn, "SELECT image_path FROM contest_submission_images WHERE submission_id=$submission_id ORDER BY id ASC");

$score = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM contest_scores WHERE submission_id=$submission_id"));

$backUrl = 'contests.php';
if($back === 'score' && $contest_id>0){
  $backUrl = "admin/score_contest.php?id=".$contest_id;
} elseif ($back === 'contest') {
  $backUrl = "contest.php?id=".(int)$sub['contest_id'];
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<title>ดูผลงานกิจกรรม</title>

<link rel="stylesheet" href="assets/css/bootstrap.min.css">
<link rel="stylesheet" href="assets/css/theme.css">

<style>
.wrap{max-width:980px;margin:26px auto;padding:0 12px;}
.card-soft{background:var(--surface);border:1px solid var(--border);border-radius:18px;box-shadow:var(--shadow);}
.avatar{width:44px;height:44px;border-radius:50%;object-fit:cover;background:rgba(127,127,127,.12);}

.grid{display:grid;grid-template-columns:repeat(2,1fr);gap:10px;}
.grid img{
  width:100%;
  aspect-ratio:2/1;
  object-fit:cover;
  border-radius:14px;
  border:1px solid var(--border);
  background:#000;
  cursor: zoom-in;
}

.pill{
  display:inline-flex;align-items:center;gap:8px;
  padding:6px 12px;border-radius:999px;
  border:1px solid var(--border);
  background:var(--pill);
  font-weight:900;color:var(--text);font-size:12px;
}

/* Modal gallery theme */
.modal-content{
  background: var(--surface) !important;
  border: 1px solid var(--border) !important;
}
.modal-title{ color: var(--text) !important; font-weight:900; }
.btn-close{ filter: invert(0); }
:root[data-theme="dark"] .btn-close{ filter: invert(1); }

.gallery-wrap{position:relative;display:flex;align-items:center;justify-content:center;gap:12px;}
.gallery-img{max-width:100%;max-height:70vh;border-radius:14px;border:1px solid var(--border);}
.nav-btn{
  width:44px;height:44px;border-radius:14px;
  border:1px solid var(--border);
  background: var(--pill);
  color: var(--text);
  font-weight:900;
  display:grid;place-items:center;
  cursor:pointer;
}
.nav-btn:hover{ background: rgba(127,127,127,.16); }
.counter{margin-top:10px;text-align:center;color:var(--muted);font-weight:900;}
</style>
</head>

<body>
<?php include 'navbar.php';
      include 'footer.php';?>

<div class="wrap">

  <div class="card card-soft p-3 mb-3">
    <div class="d-flex align-items-center gap-2">
      <img class="avatar" src="uploads/profile/<?php echo htmlspecialchars($avatar); ?>?v=<?php echo time(); ?>">
      <div class="flex-grow-1">
        <div class="fw-bold"><?php echo htmlspecialchars($sub['name']); ?>
          <span class="text-muted fw-bold">@<?php echo htmlspecialchars($sub['username']); ?></span>
        </div>
        <div class="text-muted fw-bold small">
          กิจกรรม: <?php echo htmlspecialchars($sub['contest_title']); ?> • ส่งเมื่อ: <?php echo htmlspecialchars($sub['created_at']); ?>
          <?php if(!empty($sub['updated_at']) && $sub['updated_at'] !== $sub['created_at']): ?>
            • แก้ไขล่าสุด: <?php echo htmlspecialchars($sub['updated_at']); ?>
          <?php endif; ?>
        </div>
      </div>
      <a href="<?php echo htmlspecialchars($backUrl); ?>" class="btn btn-outline-secondary rounded-4 fw-bold">← กลับ</a>
    </div>

    <?php if(!empty($sub['caption'])): ?>
      <hr>
      <div style="white-space:pre-line;"><?php echo htmlspecialchars($sub['caption']); ?></div>
    <?php endif; ?>

    <?php if($score): ?>
      <div class="d-flex flex-wrap gap-2 mt-3">
        <span class="pill">รวม <?php echo (int)$score['total']; ?>/50</span>
        <span class="pill">ลายเส้น <?php echo (int)$score['line_art']; ?></span>
        <span class="pill">สร้างสรรค์ <?php echo (int)$score['creativity']; ?></span>
        <span class="pill">ตรงโจทย์ <?php echo (int)$score['relevance']; ?></span>
        <span class="pill">สีสัน <?php echo (int)$score['color']; ?></span>
        <span class="pill">แสงเงา <?php echo (int)$score['lighting']; ?></span>
      </div>
    <?php endif; ?>
  </div>

  <div class="card card-soft p-3">
    <div class="fw-bold mb-2">🖼️ รูปที่ส่ง (กดรูปเพื่อดูชัด ๆ)</div>

    <?php
      $imgList = [];
      if($imgs && mysqli_num_rows($imgs)>0){
        while($im=mysqli_fetch_assoc($imgs)){
          $src = "uploads/contests/" . $im['image_path'];
          $imgList[] = $src;
        }
      }
    ?>

    <?php if(count($imgList)===0): ?>
 
      <div class="text-muted fw-bold">ยังไม่มีรูป</div>

    <?php else: ?>

      <div class="grid">
        <?php foreach($imgList as $idx=>$src): ?>
          <img class="zoomable" data-index="<?php echo $idx; ?>" src="<?php echo htmlspecialchars($src); ?>">
        <?php endforeach; ?>
      </div>

      <script>
        window.__SUB_IMAGES__ = <?php echo json_encode($imgList, JSON_UNESCAPED_SLASHES); ?>;
      </script>

    <?php endif; ?>
  </div>

</div>

<!-- Modal Gallery -->
<div class="modal fade" id="imgModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-xl">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">ดูรูปภาพ</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <div class="modal-body">
        <div class="gallery-wrap">
          <button class="nav-btn" id="prevBtn" type="button">‹</button>
          <img id="imgModalEl" class="gallery-img" src="" alt="preview">
          <button class="nav-btn" id="nextBtn" type="button">›</button>
        </div>
        <div class="counter" id="imgCounter"></div>
      </div>
    </div>
  </div>
</div>

<script>
const imgs = window.__SUB_IMAGES__ || [];
let curIdx = 0;

function renderModal(){
  if(!imgs.length) return;
  document.getElementById('imgModalEl').src = imgs[curIdx];
  document.getElementById('imgCounter').textContent = `รูปที่ ${curIdx+1} / ${imgs.length}`;
}

function openModalAt(idx){
  curIdx = Math.max(0, Math.min(imgs.length-1, idx));
  renderModal();
  const modal = new bootstrap.Modal(document.getElementById('imgModal'));
  modal.show();
}

document.querySelectorAll('.zoomable').forEach(img=>{
  img.addEventListener('click', ()=>{
    const idx = parseInt(img.dataset.index || "0", 10);
    openModalAt(idx);
  });
});

document.getElementById('prevBtn')?.addEventListener('click', ()=>{
  if(!imgs.length) return;
  curIdx = (curIdx - 1 + imgs.length) % imgs.length;
  renderModal();
});
document.getElementById('nextBtn')?.addEventListener('click', ()=>{
  if(!imgs.length) return;
  curIdx = (curIdx + 1) % imgs.length;
  renderModal();
});

document.addEventListener('keydown', (e)=>{
  const modalEl = document.getElementById('imgModal');
  const isOpen = modalEl?.classList.contains('show');
  if(!isOpen) return;

  if(e.key === 'ArrowLeft') document.getElementById('prevBtn')?.click();
  if(e.key === 'ArrowRight') document.getElementById('nextBtn')?.click();
});
</script>

</body>
</html>
