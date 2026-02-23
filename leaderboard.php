<?php
include 'config.php';
if (!isset($_SESSION['user_id'])) { header("Location:index.php"); exit(); }
include 'navbar.php'; include 'footer.php';

function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

/* ===== เดือนนี้ / เดือนที่แล้ว ===== */
$now = new DateTime('now');
$thisYear  = (int)$now->format('Y');
$thisMonth = (int)$now->format('n');

$last = new DateTime('first day of last month');
$lastYear  = (int)$last->format('Y');
$lastMonth = (int)$last->format('n');

/* default = เดือนที่แล้ว */
$year  = (int)($_GET['year'] ?? $lastYear);
$month = (int)($_GET['month'] ?? $lastMonth);
if($month < 1 || $month > 12) $month = $lastMonth;
if($year < 2000 || $year > 2100) $year = $lastYear;

$monthName = ['','มกราคม','กุมภาพันธ์','มีนาคม','เมษายน','พฤษภาคม','มิถุนายน','กรกฎาคม','สิงหาคม','กันยายน','ตุลาคม','พฤศจิกายน','ธันวาคม'];

/* ===== leaderboard ของเดือนนั้น (คะแนนจาก scored_at) ===== */
$stmt = $conn->prepare("
SELECT
  u.id, u.name, u.username, u.profile_image,
  COUNT(cs.submission_id) AS scored_count,
  SUM(cs.total) AS total_points,
  AVG(cs.total) AS avg_total
FROM contest_scores cs
JOIN contest_submissions s ON cs.submission_id = s.id
JOIN users u ON s.user_id = u.id
WHERE YEAR(cs.scored_at)=? AND MONTH(cs.scored_at)=?
GROUP BY u.id
ORDER BY total_points DESC, scored_count DESC, u.id ASC
LIMIT 50
");
if(!$stmt) die("SQL error: ".$conn->error);
$stmt->bind_param("ii",$year,$month);
$stmt->execute();
$res = $stmt->get_result();
$stmt->close();

/* ===== check สิทธิ์ยืนยันรางวัล: Top10 เดือนที่แล้ว ===== */
$viewer_id = (int)$_SESSION['user_id'];
$canVerify = false;

$stmt = $conn->prepare("
SELECT u.id, SUM(cs.total) AS points
FROM contest_scores cs
JOIN contest_submissions s ON cs.submission_id=s.id
JOIN users u ON u.id=s.user_id
WHERE YEAR(cs.scored_at)=? AND MONTH(cs.scored_at)=?
GROUP BY u.id
ORDER BY points DESC, u.id ASC
LIMIT 10
");
$stmt->bind_param("ii",$lastYear,$lastMonth);
$stmt->execute();
$top10 = $stmt->get_result();
while($row = $top10->fetch_assoc()){
  if((int)$row['id'] === $viewer_id){ $canVerify = true; break; }
}
$stmt->close();

/* ===== อ่านผลมาเก็บใส่อาเรย์ เพื่อโชว์ Top3 แบบเด่น ===== */
$rows = [];
while($r = $res->fetch_assoc()) $rows[] = $r;

function safe_profile($img){
  $img = $img ?: 'default.png';
  if(!file_exists("uploads/profile/".$img)) $img = 'default.png';
  return $img;
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<title>จัดอันดับ | WPP IT Art Gallery</title>
<link rel="stylesheet" href="assets/css/bootstrap.min.css">
<link rel="stylesheet" href="assets/css/theme.css">
<style>
.wrap{max-width:980px;margin:26px auto;padding:0 12px;}
.card-soft{background:var(--surface);border:1px solid var(--border);border-radius:18px;box-shadow:var(--shadow);}
.avatar{width:44px;height:44px;border-radius:50%;object-fit:cover;background:rgba(127,127,127,.12);}
.pill{display:inline-flex;align-items:center;gap:8px;padding:8px 12px;border-radius:999px;border:1px solid var(--border);background:var(--pill);font-weight:900;color:var(--text);}
.smalltxt{color:var(--muted);font-weight:800;font-size:12px;}
.rank{font-weight:1000;font-size:18px;width:42px;text-align:center;}

.top3{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;}
@media(max-width:900px){.top3{grid-template-columns:1fr;}}
.top-card{
  background:var(--surface);
  border:1px solid var(--border);
  border-radius:18px;
  box-shadow:var(--shadow);
  padding:16px;
}
.top-badge{
  display:inline-flex;align-items:center;gap:8px;
  padding:6px 12px;border-radius:999px;
  border:1px solid var(--border);background:var(--pill);
  font-weight:1000;color:var(--text);
}
.big{font-size:18px;font-weight:1000;color:var(--text);}
.btn-quick{border-radius:999px;font-weight:1000;}
</style>
</head>
<body>

<div class="wrap">

  <!-- Header + Actions -->
  <div class="card card-soft p-3 mb-3">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
      <div>
        <h4 class="fw-bold mb-1">🏆 จัดอันดับ (รายเดือน)</h4>
        <div class="smalltxt">คิดจากคะแนนกิจกรรมที่แอดมินให้คะแนนแล้วภายในเดือนที่เลือก</div>
      </div>

      <div class="d-flex gap-2 flex-wrap">
        <a class="btn btn-outline-secondary rounded-4 fw-bold" href="reward.php">ไปหน้าของรางวัล</a>
        <?php if($canVerify): ?>
          <a class="btn btn-primary rounded-4 fw-bold" href="reward_verify.php">✅ ยืนยันรับรางวัล</a>
        <?php endif; ?>
      </div>
    </div>

    <!-- Quick buttons -->
    <div class="d-flex gap-2 flex-wrap mt-3">
      <button type="button" class="btn btn-outline-primary btn-quick" id="btnThisMonth">
        เดือนนี้
      </button>
      <button type="button" class="btn btn-outline-primary btn-quick" id="btnLastMonth">
        เดือนที่แล้ว
      </button>

      <span class="pill">
        แสดงผล: <?php echo $monthName[$month]." ".$year; ?>
      </span>
    </div>

    <!-- Filter Form (สวยเหมือนเดิม แค่เพิ่มตัวกรอง) -->
    <form class="row g-2 mt-2" method="get" id="filterForm">
      <div class="col-md-4">
        <label class="smalltxt">เดือน</label>
        <select class="form-select rounded-4" name="month" id="monthSelect">
          <?php for($m=1;$m<=12;$m++): ?>
            <option value="<?php echo $m; ?>" <?php if($m===$month) echo 'selected'; ?>>
              <?php echo $monthName[$m]; ?>
            </option>
          <?php endfor; ?>
        </select>
      </div>

      <div class="col-md-4">
        <label class="smalltxt">ปี</label>
        <select class="form-select rounded-4" name="year" id="yearSelect">
          <?php for($y=$thisYear-3; $y<=$thisYear+1; $y++): ?>
            <option value="<?php echo $y; ?>" <?php if($y===$year) echo 'selected'; ?>><?php echo $y; ?></option>
          <?php endfor; ?>
        </select>
      </div>

      <div class="col-md-4 d-grid align-items-end">
        <button class="btn btn-primary rounded-4 fw-bold" style="margin-top:22px;">แสดงผล</button>
      </div>
    </form>

    <div class="smalltxt mt-2">
      * ยืนยันรับรางวัลได้เฉพาะ Top10 ของเดือนที่แล้ว: <?php echo $monthName[$lastMonth]." ".$lastYear; ?>
    </div>
  </div>

  <!-- Top 1-3 (เด่น) -->
  <div class="top3 mb-3">
    <?php
      $topLabels = [
        1 => ['🥇 อันดับ 1','bg-warning text-dark'],
        2 => ['🥈 อันดับ 2','bg-light text-dark'],
        3 => ['🥉 อันดับ 3','bg-secondary text-white'],
      ];

      for($r=1;$r<=3;$r++):
        $u = $rows[$r-1] ?? null;
    ?>
      <div class="top-card">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <span class="top-badge"><?php echo $topLabels[$r][0]; ?></span>
          <?php if($u): ?>
            <span class="pill">คะแนน <?php echo (int)$u['total_points']; ?></span>
          <?php endif; ?>
        </div>

        <?php if($u): ?>
          <?php $img = safe_profile($u['profile_image'] ?? 'default.png'); ?>
          <div class="d-flex align-items-center gap-2">
            <img class="avatar" src="uploads/profile/<?php echo h($img); ?>?v=<?php echo time(); ?>">
            <div>
              <div class="big"><?php echo h($u['name']); ?></div>
              <div class="smalltxt">@<?php echo h($u['username']); ?></div>
            </div>
          </div>

          <div class="d-flex flex-wrap gap-2 mt-3">
            <span class="pill">มีคะแนนแล้ว <?php echo (int)$u['scored_count']; ?> กิจกรรม</span>
            <span class="pill">เฉลี่ย <?php echo number_format((float)$u['avg_total'], 2); ?>/50</span>
            <a class="btn btn-outline-secondary rounded-4 fw-bold" href="user_profile.php?id=<?php echo (int)$u['id']; ?>">
              ดูโปรไฟล์
            </a>
          </div>
        <?php else: ?>
          <div class="text-muted fw-bold">ยังไม่มีข้อมูลอันดับนี้</div>
        <?php endif; ?>
      </div>
    <?php endfor; ?>
  </div>

  <!-- List (เหมือนเดิม สวย ๆ) -->
  <div class="card card-soft p-0 overflow-hidden">
    <div class="list-group">
      <?php
      $i=0;
      foreach($rows as $u):
        $i++;
        $img = safe_profile($u['profile_image'] ?? 'default.png');
      ?>
        <a class="list-group-item list-group-item-action"
           href="user_profile.php?id=<?php echo (int)$u['id']; ?>"
           style="background:var(--surface);border-color:var(--border);color:var(--text);">
          <div class="d-flex align-items-center gap-2">
            <div class="rank"><?php echo $i; ?></div>
            <img class="avatar" src="uploads/profile/<?php echo h($img); ?>?v=<?php echo time(); ?>">
            <div class="flex-grow-1">
              <div class="fw-bold"><?php echo h($u['name']); ?>
                <span class="smalltxt">@<?php echo h($u['username']); ?></span>
              </div>
              <div class="smalltxt">กิจกรรมที่มีคะแนน <?php echo (int)$u['scored_count']; ?> • เฉลี่ย <?php echo number_format((float)$u['avg_total'],2); ?>/50</div>
            </div>
            <span class="pill">คะแนนรวม <?php echo (int)$u['total_points']; ?></span>
          </div>
        </a>
      <?php endforeach; ?>

      <?php if(count($rows)===0): ?>
        <div class="p-4 text-center text-muted fw-bold">ยังไม่มีข้อมูลคะแนนในเดือนนี้</div>
      <?php endif; ?>
    </div>
  </div>

</div>



<script>
const monthSelect = document.getElementById('monthSelect');
const yearSelect  = document.getElementById('yearSelect');
const form        = document.getElementById('filterForm');

document.getElementById('btnThisMonth')?.addEventListener('click', () => {
  monthSelect.value = "<?php echo $thisMonth; ?>";
  yearSelect.value  = "<?php echo $thisYear; ?>";
  form.submit();
});

document.getElementById('btnLastMonth')?.addEventListener('click', () => {
  monthSelect.value = "<?php echo $lastMonth; ?>";
  yearSelect.value  = "<?php echo $lastYear; ?>";
  form.submit();
});
</script>
<?php include 'exhibitions_button.php'; ?>
</body>
</html>
