<?php
include 'config.php';
if (!isset($_SESSION['user_id'])) { header("Location:index.php"); exit(); }
include 'navbar.php';
include 'footer.php';

$user_id = (int)$_SESSION['user_id'];
$contest_id = (int)($_GET['id'] ?? 0);
if($contest_id<=0) die("ไม่พบกิจกรรม");

$today = date('Y-m-d');

$stmt = $conn->prepare("
SELECT *, CASE 
  WHEN status='cancelled' THEN 'cancelled'
  WHEN end_date < ? THEN 'ended'
  WHEN start_date <= ? AND end_date >= ? THEN 'ongoing'
  ELSE 'upcoming' END AS derived_status
FROM contests WHERE id=?
");
$stmt->bind_param("sssi",$today,$today,$today,$contest_id);
$stmt->execute();
$contest = $stmt->get_result()->fetch_assoc();
$stmt->close();
if(!$contest) die("ไม่พบกิจกรรม");

$cnt = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) AS c FROM contest_submissions WHERE contest_id=$contest_id"));
$submit_count = (int)($cnt['c'] ?? 0);

/* user submission */
$sub = null;
$sub_stmt = $conn->prepare("SELECT * FROM contest_submissions WHERE contest_id=? AND user_id=?");
$sub_stmt->bind_param("ii",$contest_id,$user_id);
$sub_stmt->execute();
$sub = $sub_stmt->get_result()->fetch_assoc();
$sub_stmt->close();

$images = null;
$score = null;

if($sub){
  $sid = (int)$sub['id'];
  $images = mysqli_query($conn,"SELECT * FROM contest_submission_images WHERE submission_id=$sid");
  $score = mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM contest_scores WHERE submission_id=$sid"));
}

/* ✅ อนุญาตส่งเฉพาะ ongoing + ไม่ถูกยกเลิก */
$canSubmit = ($contest['derived_status'] === 'ongoing');
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<title>กิจกรรม | <?php echo htmlspecialchars($contest['title']); ?></title>
<link rel="stylesheet" href="assets/css/bootstrap.min.css">
<link rel="stylesheet" href="assets/css/theme.css">

<style>
.wrap{max-width:980px;margin:26px auto;padding:0 12px;}
.card-soft{background:var(--surface);border:1px solid var(--border);border-radius:18px;box-shadow:var(--shadow);}
.grid{display:grid;grid-template-columns:repeat(2,1fr);gap:10px;}
.grid img{
  width:100%;aspect-ratio:2/1;object-fit:cover;border-radius:14px;
  border:1px solid var(--border);background:#000;
  cursor: zoom-in;
}
.badge-pill{border-radius:999px;}
</style>
</head>
<body>

<div class="wrap">

  <div class="card card-soft p-4 mb-3">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
      <div>
        <h3 class="mb-1 fw-bold"><?php echo htmlspecialchars($contest['title']); ?></h3>
        <div class="text-muted fw-bold">ผู้ส่งแล้ว: <?php echo $submit_count; ?> คน</div>
        <div class="text-muted fw-bold mt-1">📅 <?php echo htmlspecialchars($contest['start_date']); ?> → <?php echo htmlspecialchars($contest['end_date']); ?></div>
      </div>
      <a class="btn btn-outline-secondary rounded-4 fw-bold" href="contests.php">← กลับหน้ากิจกรรม</a>
    </div>

    <div class="mt-3">
      <?php
        $st = $contest['derived_status'];
        $badge='secondary'; $label='ไม่ระบุ';
        if($st==='ongoing'){ $badge='success'; $label='กำลังดำเนินการ'; }
        if($st==='upcoming'){ $badge='info'; $label='ยังไม่เริ่ม'; }
        if($st==='ended'){ $badge='dark'; $label='สิ้นสุด'; }
        if($st==='cancelled'){ $badge='danger'; $label='ยกเลิก'; }
      ?>
      <span class="badge bg-<?php echo $badge; ?> badge-pill"><?php echo $label; ?></span>
    </div>

    <?php if(!empty($contest['description'])): ?>
      <hr>
      <div style="white-space:pre-line;"><?php echo htmlspecialchars($contest['description']); ?></div>
    <?php endif; ?>
  </div>

  <?php if(!$canSubmit): ?>
    <div class="alert alert-warning rounded-4 fw-bold">
      ⚠️ กิจกรรมนี้ไม่อยู่ในสถานะ “กำลังดำเนินการ” จึงไม่สามารถส่ง/แก้ไขผลงานได้
    </div>
  <?php endif; ?>

  <?php if($score): ?>
    <div class="card card-soft p-3 mb-3">
      <div class="fw-bold mb-2">✅ คะแนนที่ได้รับ (รวม <?php echo (int)$score['total']; ?>/50)</div>
      <div class="row g-2">
        <div class="col-md-4">ลายเส้น: <b><?php echo (int)$score['line_art']; ?></b></div>
        <div class="col-md-4">ความคิดสร้างสรรค์: <b><?php echo (int)$score['creativity']; ?></b></div>
        <div class="col-md-4">ตรงโจทย์: <b><?php echo (int)$score['relevance']; ?></b></div>
        <div class="col-md-4">สีสัน: <b><?php echo (int)$score['color']; ?></b></div>
        <div class="col-md-4">แสงเงา: <b><?php echo (int)$score['lighting']; ?></b></div>
      </div>
      <div class="text-muted fw-bold mt-2">อัปเดตเมื่อ: <?php echo htmlspecialchars($score['scored_at']); ?></div>
    </div>
  <?php endif; ?>

  <div class="card card-soft p-4">
    <h5 class="fw-bold mb-3"><?php echo $sub ? "✏️ แก้ไขการส่ง" : "➕ ส่งผลงาน"; ?></h5>

    <form action="contest_submit_process.php" method="post" enctype="multipart/form-data">
      <input type="hidden" name="contest_id" value="<?php echo $contest_id; ?>">

      <label class="fw-bold">คำอธิบายผลงาน</label>
      <textarea class="form-control rounded-4" name="caption" rows="4"
        <?php echo $canSubmit ? "" : "disabled"; ?>
        placeholder="อธิบายแนวคิด / วิธีทำ..."><?php echo htmlspecialchars($sub['caption'] ?? ''); ?></textarea>

      <div class="mt-3">
        <label class="fw-bold">รูปภาพ (ส่งได้หลายรูป)</label>
        <input class="form-control rounded-4" type="file" name="images[]" multiple accept="image/*"
          <?php echo $canSubmit ? "" : "disabled"; ?>>
        <?php if($sub): ?>
          <div class="text-muted fw-bold mt-1">* ถ้าอัปโหลดใหม่ ระบบจะ “แทนที่รูปเดิมทั้งหมด”</div>
        <?php endif; ?>
      </div>

      <?php if($sub && $images && mysqli_num_rows($images)>0): ?>
        <div class="mt-3">
          <div class="fw-bold mb-2">รูปที่ส่งไว้ (กดเพื่อดูชัด ๆ)</div>
          <div class="grid">
            <?php while($im=mysqli_fetch_assoc($images)): ?>
              <img src="uploads/contests/<?php echo htmlspecialchars($im['image_path']); ?>"
                   class="zoomable" data-src="uploads/contests/<?php echo htmlspecialchars($im['image_path']); ?>">
            <?php endwhile; ?>
          </div>
        </div>
      <?php endif; ?>

      <button class="btn btn-primary rounded-4 fw-bold w-100 mt-4"
        <?php echo $canSubmit ? "" : "disabled"; ?>>
        <?php echo $sub ? "บันทึกการแก้ไข" : "ส่งผลงาน"; ?>
      </button>
    </form>
  </div>

</div>

<!-- ✅ Image Popup Modal -->
<div class="modal fade" id="imgModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content" style="background:var(--surface); border:1px solid var(--border);">
      <div class="modal-header">
        <h5 class="modal-title fw-bold">ดูรูปภาพ</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body text-center">
        <img id="imgModalEl" src="" style="max-width:100%; border-radius:14px;">
      </div>
    </div>
  </div>
</div>

<script>
document.querySelectorAll('.zoomable').forEach(img=>{
  img.addEventListener('click', ()=>{
    const src = img.getAttribute('data-src') || img.src;
    document.getElementById('imgModalEl').src = src;
    const modal = new bootstrap.Modal(document.getElementById('imgModal'));
    modal.show();
  });
});
</script>

</body>
</html>
