<?php
include 'config.php';
if (!isset($_SESSION['user_id'])) { header("Location:index.php"); exit(); }
include 'navbar.php'; include 'footer.php';

function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

/* ✅ บังคับเวลาไทย เพื่อให้ “เดือนที่แล้ว” ถูกต้องแบบ real-time */
date_default_timezone_set('Asia/Bangkok');

/* ✅ default = เดือนที่แล้ว (อิงเวลาไทยจริง) */
$now = new DateTime('now', new DateTimeZone('Asia/Bangkok'));
$last = (clone $now)->modify('first day of this month')->modify('-1 month');
$defaultYear  = (int)$last->format('Y');
$defaultMonth = (int)$last->format('n');

/* รับค่าจากตัวกรอง */
$year  = (int)($_GET['year'] ?? $defaultYear);
$month = (int)($_GET['month'] ?? $defaultMonth);
if($month < 1 || $month > 12) $month = $defaultMonth;
if($year < 2000 || $year > 2100) $year = $defaultYear;

$monthName = ['','มกราคม','กุมภาพันธ์','มีนาคม','เมษายน','พฤษภาคม','มิถุนายน','กรกฎาคม','สิงหาคม','กันยายน','ตุลาคม','พฤศจิกายน','ธันวาคม'];

/* ดึงอันดับ Top10 ของเดือนนั้นจากคะแนนกิจกรรม */
$stmt = $conn->prepare("
SELECT
  u.id, u.name, u.username, u.profile_image,
  SUM(cs.total) AS points
FROM contest_scores cs
JOIN contest_submissions s ON cs.submission_id = s.id
JOIN users u ON u.id = s.user_id
WHERE YEAR(cs.scored_at)=? AND MONTH(cs.scored_at)=?
GROUP BY u.id
ORDER BY points DESC, u.id ASC
LIMIT 10
");
if(!$stmt) die("SQL error: ".$conn->error);
$stmt->bind_param("ii", $year, $month);
$stmt->execute();
$res = $stmt->get_result();

$winners = [];
while($row = $res->fetch_assoc()){
  $winners[] = $row;
}
$stmt->close();

/* helper */
function getWinner($arr, $rank){ return $arr[$rank-1] ?? null; }
function safeProfile($img){
  $img = $img ?: 'default.png';
  if(!file_exists("uploads/profile/".$img)) $img = 'default.png';
  return $img;
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<title>ของรางวัล | WPP IT Art Gallery</title>
<link rel="stylesheet" href="assets/css/bootstrap.min.css">
<link rel="stylesheet" href="assets/css/theme.css">
<style>
.wrap{max-width:980px;margin:26px auto;padding:0 12px;}
.card-soft{background:var(--surface);border:1px solid var(--border);border-radius:18px;box-shadow:var(--shadow);}
.smalltxt{color:var(--muted);font-weight:800;font-size:12px;}
.pill{display:inline-flex;align-items:center;gap:8px;padding:8px 12px;border-radius:999px;border:1px solid var(--border);background:var(--pill);font-weight:900;color:var(--text);}

.top3{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;}
@media(max-width:900px){.top3{grid-template-columns:1fr;}}
.rank-card{
  border:1px solid var(--border);border-radius:18px;box-shadow:var(--shadow);
  background:var(--surface);padding:16px;
}
.rank-badge{
  display:inline-flex;align-items:center;gap:8px;
  padding:6px 12px;border-radius:999px;font-weight:1000;
  border:1px solid var(--border);background:var(--pill);
}
.big{font-size:18px;font-weight:1000;color:var(--text);}
.avatar{width:44px;height:44px;border-radius:50%;object-fit:cover;background:rgba(127,127,127,.12);}
.table{color:var(--text)!important;margin:0!important;}
.table td,.table th{border-color:var(--border)!important;background:var(--surface)!important;color:var(--text)!important;}
.table tbody tr:hover td{background:rgba(127,127,127,.08)!important;}

.reward-box{
  border:1px solid var(--border);
  border-radius:18px;
  background:rgba(127,127,127,.06);
  padding:14px 16px;
}
:root[data-theme="dark"] .reward-box{ background:rgba(255,255,255,.05); }
.reward-item{margin:8px 0;font-weight:900;color:var(--text);}
.reward-sub{color:var(--muted);font-weight:800;font-size:12px;margin-top:6px;}
</style>
</head>
<body>

<div class="wrap">

  <div class="card card-soft p-3 mb-3">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
      <div>
        <h3 class="fw-bold mb-1">🎁 ของรางวัลประจำเดือน</h3>
        <div class="smalltxt">แสดงผู้ชนะจากคะแนนกิจกรรมที่แอดมินให้คะแนนแล้ว (อิงเวลาไทย)</div>
      </div>
      <?php if(($_SESSION['role'] ?? '') === 'admin'): ?>
        <a class="btn btn-outline-primary rounded-4 fw-bold" href="admin/rewards_manage.php">🛠️ จัดการของรางวัล</a>
      <?php endif; ?>
    </div>

    <form class="row g-2 mt-2" method="get">
      <div class="col-md-4">
        <label class="smalltxt">เดือน</label>
        <select class="form-select rounded-4" name="month">
          <?php for($m=1;$m<=12;$m++): ?>
            <option value="<?php echo $m; ?>" <?php if($m===$month) echo 'selected'; ?>>
              <?php echo $monthName[$m]; ?>
            </option>
          <?php endfor; ?>
        </select>
      </div>
      <div class="col-md-4">
        <label class="smalltxt">ปี</label>
        <select class="form-select rounded-4" name="year">
          <?php
            // แสดงช่วงปีรอบ ๆ ปี default
            for($y=$defaultYear-3; $y<=$defaultYear+1; $y++):
          ?>
            <option value="<?php echo $y; ?>" <?php if($y===$year) echo 'selected'; ?>>
              <?php echo $y; ?>
            </option>
          <?php endfor; ?>
        </select>
      </div>
      <div class="col-md-4 d-grid align-items-end">
        <button class="btn btn-primary rounded-4 fw-bold" style="margin-top:22px;">แสดงผล</button>
      </div>
    </form>

    <div class="d-flex flex-wrap gap-2 mt-3">
      <span class="pill">เดือน: <?php echo $monthName[$month]." ".$year; ?></span>
      <span class="pill">Top10: <?php echo count($winners); ?> คน</span>
    </div>
  </div>

  <!-- ✅ รายการของรางวัลตามที่กำหนด -->
  <div class="card card-soft p-3 mb-3">
    <h5 class="fw-bold mb-2">🎀 รายการของรางวัล (ประกาศใช้ในเดือนที่เลือก)</h5>
    <div class="reward-box">
      <div class="reward-item">🥇 ที่ 1: สมุดวาดรูปปกหนังแท้อย่างดี ขนาด A6</div>
      <div class="reward-item">🥈 ที่ 2: สมุดวาดรูปปกแข็งอย่างดี ขนาด A6</div>
      <div class="reward-item">🥉 ที่ 3: กระเป๋าดินสอสีดำ</div>
      <hr style="border-color:var(--border);">
      <div class="reward-item">🏅 รางวัลชมเชย (อันดับ 4–10): ดินสอ 2B และ ยางลบ อย่างละ 1 ชิ้น (7 รางวัล)</div>
      <div class="reward-sub">* ผู้มีสิทธิ์รับรางวัลต้องติดอันดับ 1–10 ของเดือนนั้น ๆ ตามคะแนนรวม</div>
    </div>
  </div>

  <!-- Top 1-3 -->
  <div class="top3 mb-3">
    <?php
      $labels = [
        1 => ['🥇 อันดับ 1','รางวัลหลัก'],
        2 => ['🥈 อันดับ 2','รางวัลหลัก'],
        3 => ['🥉 อันดับ 3','รางวัลหลัก'],
      ];
      for($r=1;$r<=3;$r++):
        $w = getWinner($winners,$r);
        $img = $w ? safeProfile($w['profile_image'] ?? 'default.png') : 'default.png';
    ?>
    <div class="rank-card">
      <div class="d-flex justify-content-between align-items-center mb-2">
        <span class="rank-badge"><?php echo $labels[$r][0]; ?></span>
        <span class="smalltxt"><?php echo $labels[$r][1]; ?></span>
      </div>

      <?php if($w): ?>
        <div class="d-flex align-items-center gap-2">
          <img class="avatar" src="uploads/profile/<?php echo h($img); ?>?v=<?php echo time(); ?>">
          <div>
            <div class="big"><?php echo h($w['name']); ?></div>
            <div class="smalltxt">@<?php echo h($w['username']); ?></div>
          </div>
        </div>
        <div class="mt-3">
          <span class="pill">คะแนนรวม: <?php echo (int)$w['points']; ?></span>
          <a class="btn btn-outline-secondary rounded-4 fw-bold ms-2"
             href="user_profile.php?id=<?php echo (int)$w['id']; ?>">ดูโปรไฟล์</a>
        </div>
      <?php else: ?>
        <div class="text-muted fw-bold">ยังไม่มีผู้ชนะในอันดับนี้</div>
      <?php endif; ?>
    </div>
    <?php endfor; ?>
  </div>

  <!-- 4-10 -->
  <div class="card card-soft overflow-hidden">
    <div class="p-3">
      <h5 class="fw-bold mb-0">🏅 อันดับ 4–10 (รางวัลชมเชย)</h5>
      <div class="smalltxt">เรียงตามคะแนนรวมของเดือนที่เลือก</div>
    </div>

    <div class="table-responsive">
      <table class="table align-middle">
        <thead>
          <tr>
            <th style="width:80px;">อันดับ</th>
            <th>ผู้ใช้งาน</th>
            <th style="width:140px;">คะแนนรวม</th>
            <th style="width:140px;">ดูโปรไฟล์</th>
          </tr>
        </thead>
        <tbody>
          <?php for($r=4;$r<=10;$r++): ?>
            <?php $w = getWinner($winners,$r); ?>
            <?php if($w): ?>
              <tr>
                <td class="fw-bold">#<?php echo $r; ?></td>
                <td class="fw-bold"><?php echo h($w['name']); ?> <span class="smalltxt">@<?php echo h($w['username']); ?></span></td>
                <td class="fw-bold"><?php echo (int)$w['points']; ?></td>
                <td><a class="btn btn-outline-secondary rounded-4 fw-bold" href="user_profile.php?id=<?php echo (int)$w['id']; ?>">เปิด</a></td>
              </tr>
            <?php else: ?>
              <tr>
                <td class="fw-bold">#<?php echo $r; ?></td>
                <td class="text-muted fw-bold">—</td>
                <td class="text-muted fw-bold">—</td>
                <td class="text-muted fw-bold">—</td>
              </tr>
            <?php endif; ?>
          <?php endfor; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card card-soft p-3 mt-3">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
      <div>
        <div class="fw-bold">✅ ยืนยันรับรางวัล</div>
        <div class="smalltxt">หน้า “ยืนยันรับรางวัล” จะจำกัดสิทธิ์ตามเงื่อนไขของระบบ</div>
      </div>
      <a class="btn btn-primary rounded-4 fw-bold" href="reward_verify.php">ไปยืนยันรับรางวัล</a>
    </div>
  </div>

</div>
<?php include 'exhibitions_button.php'; ?>
</body>
</html>
