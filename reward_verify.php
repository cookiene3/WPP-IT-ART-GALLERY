<?php
include 'config.php';
if (!isset($_SESSION['user_id'])) { header("Location:index.php"); exit(); }
include 'navbar.php';

function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

date_default_timezone_set('Asia/Bangkok');

$user_id = (int)$_SESSION['user_id'];

/* เดือนที่แล้ว (อิงเวลาไทย) */
$now  = new DateTime('now', new DateTimeZone('Asia/Bangkok'));
$last = (clone $now)->modify('first day of this month')->modify('-1 month');
$year  = (int)$last->format('Y');
$month = (int)$last->format('n');

$monthName = ['','มกราคม','กุมภาพันธ์','มีนาคม','เมษายน','พฤษภาคม','มิถุนายน','กรกฎาคม','สิงหาคม','กันยายน','ตุลาคม','พฤศจิกายน','ธันวาคม'];

/* หา Top10 เดือนที่แล้ว + หา rank ของ user */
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
if(!$stmt) die("SQL error: ".$conn->error);
$stmt->bind_param("ii",$year,$month);
$stmt->execute();
$res = $stmt->get_result();

$rank = 0;
$myRank = null;
$myPoints = null;

while($row = $res->fetch_assoc()){
  $rank++;
  if((int)$row['id'] === $user_id){
    $myRank = $rank;
    $myPoints = (int)$row['points'];
    break;
  }
}
$stmt->close();

/* ถ้าไม่ติด Top10 เดือนที่แล้ว -> เข้าไม่ได้ */
if($myRank === null){
  echo "<script>
    alert('คุณไม่มีสิทธิ์ยืนยันรางวัล (ต้องติด Top10 เดือนที่แล้วก่อน)');
    window.location.href='reward.php';
  </script>";
  exit();
}

/* ดึงข้อมูลเดิมถ้ามี */
$stmt = $conn->prepare("SELECT real_name, status FROM reward_claims WHERE user_id=? AND year=? AND month=?");
$stmt->bind_param("iii",$user_id,$year,$month);
$stmt->execute();
$prev = $stmt->get_result()->fetch_assoc();
$stmt->close();

$realName = $prev['real_name'] ?? '';
$status   = $prev['status'] ?? null; // null แปลว่ายังไม่เคยกรอก
$isClaimed = ($status !== null);     // เคยมี record แล้ว
$isGiven   = ($status === 'given');  // ได้รับของแล้ว -> lock

/* POST: บันทึกชื่อผู้รับ (เฉพาะตอนยังไม่ given) */
if($_SERVER['REQUEST_METHOD']==='POST'){
  if($isGiven){
    echo "<script>
      alert('เจ้าของบัญชีได้รับของรางวัลแล้ว ไม่สามารถแก้ไขข้อมูลได้');
      window.location.href='reward_verify.php';
    </script>";
    exit();
  }

  $newName = trim($_POST['real_name'] ?? '');
  if($newName === ''){
    echo "<script>alert('กรุณากรอกชื่อผู้รับ'); window.history.back();</script>";
    exit();
  }

  $stmt = $conn->prepare("
    INSERT INTO reward_claims (user_id, year, month, rank_no, points, real_name, status)
    VALUES (?, ?, ?, ?, ?, ?, 'pending')
    ON DUPLICATE KEY UPDATE
      rank_no=VALUES(rank_no),
      points=VALUES(points),
      real_name=VALUES(real_name),
      status=status
  ");
  if(!$stmt) die('SQL error: '.$conn->error);
  $stmt->bind_param("iiiiis",$user_id,$year,$month,$myRank,$myPoints,$newName);
  $stmt->execute();
  $stmt->close();

  echo "<script>
    alert('บันทึกชื่อผู้รับเรียบร้อย ✅');
    window.location.href='reward_verify.php';
  </script>";
  exit();
}

/* สถานะแสดงผล */
$stateText = "ยังไม่ใส่ชื่อผู้รับ";
$stateBadge = "secondary";

if($isGiven){
  $stateText = "เจ้าของบัญชีได้รับของรางวัลแล้ว ✅";
  $stateBadge = "success";
} elseif($isClaimed && trim($realName) !== ''){
  $stateText = "ใส่ชื่อผู้รับแล้ว";
  $stateBadge = "primary";
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<title>ยืนยันรับรางวัล | WPP IT Art Gallery</title>
<link rel="stylesheet" href="assets/css/bootstrap.min.css">
<link rel="stylesheet" href="assets/css/theme.css">
<style>
.wrap{max-width:980px;margin:26px auto;padding:0 12px;}
.card-soft{max-width:680px;margin:0 auto;background:var(--surface);border:1px solid var(--border);border-radius:18px;box-shadow:var(--shadow);}
.pill{display:inline-flex;align-items:center;gap:8px;padding:8px 12px;border-radius:999px;border:1px solid var(--border);background:var(--pill);font-weight:900;color:var(--text);}
.smalltxt{color:var(--muted);font-weight:800;font-size:12px;line-height:1.7;}
label{font-weight:900;color:var(--text);}
.readbox{
  border:1px solid var(--border);
  border-radius:14px;
  padding:12px;
  background:rgba(127,127,127,.06);
  color:var(--text);
  font-weight:900;
}
:root[data-theme="dark"] .readbox{background:rgba(255,255,255,.05);}
</style>
</head>
<body>

<div class="wrap">
  <div class="card card-soft p-4">

    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
      <div>
        <h4 class="fw-bold mb-1">✅ ยืนยันรับรางวัล</h4>
        <div class="smalltxt">ใช้ได้เฉพาะผู้ที่ติด Top10 ของ “เดือนที่แล้ว” เท่านั้น</div>
      </div>
      <a class="btn btn-outline-secondary rounded-4 fw-bold" href="reward.php">← กลับหน้าของรางวัล</a>
    </div>

    <div class="d-flex flex-wrap gap-2 mb-3">
      <span class="pill">เดือน: <?php echo $monthName[$month]." ".$year; ?></span>
      <span class="pill">อันดับของคุณ: #<?php echo $myRank; ?></span>
      <span class="pill">คะแนนรวม: <?php echo $myPoints; ?></span>
      <span class="badge rounded-pill bg-<?php echo $stateBadge; ?> px-3 py-2 fw-bold">
        <?php echo h($stateText); ?>
      </span>
    </div>

    <?php if($isClaimed && trim($realName) !== ''): ?>
      <div class="mb-3">
        <div class="fw-bold mb-2">👤 ชื่อผู้รับล่าสุด</div>
        <div class="readbox"><?php echo h($realName); ?></div>
        <div class="smalltxt mt-2">
          * ชื่อนี้จะถูกใช้ในการตรวจสอบ/มอบของรางวัล (ควรสะกดให้ถูกต้อง)
        </div>
      </div>
    <?php else: ?>
      <div class="mb-3">
        <div class="fw-bold mb-2">👤 ชื่อผู้รับล่าสุด</div>
        <div class="readbox text-muted">ยังไม่ใส่ชื่อผู้รับ</div>
      </div>
    <?php endif; ?>

    <?php if($isGiven): ?>
      <!-- ✅ LOCK MODE -->
      <div class="alert alert-success rounded-4 fw-bold">
        🎉 เจ้าของบัญชีได้รับของรางวัลแล้ว — ระบบล็อคไม่ให้แก้ไขข้อมูลอีก
      </div>

      <div class="smalltxt">
        หากมีข้อผิดพลาดเกี่ยวกับการรับของรางวัล กรุณาติดต่อแอดมินผ่านช่องทางในหน้า “กฎระเบียบ”
      </div>

      <div class="d-flex gap-2 mt-3 flex-wrap">
        <a class="btn btn-outline-secondary rounded-4 fw-bold" href="rule.php">ไปหน้ากฎระเบียบ/ติดต่อแอดมิน</a>
        <a class="btn btn-primary rounded-4 fw-bold" href="leaderboard.php">กลับไปหน้า Leaderboard</a>
      </div>

    <?php else: ?>
      <!-- ✅ EDIT MODE -->
      <form method="post">
        <div class="mb-3">
          <label class="mb-2">กรอกชื่อผู้รับ (ชื่อจริง)</label>
          <input class="form-control rounded-4" name="real_name"
                 value="<?php echo h($realName); ?>"
                 placeholder="กรอกชื่อจริงสำหรับรับของรางวัล" required>
          <div class="smalltxt mt-2">
            * กรอกชื่อจริงให้ตรงกับผู้มารับของ / ผู้รับของรางวัล
          </div>
        </div>

        <button class="btn btn-primary w-100 py-3 rounded-4 fw-bold" type="submit">
          <?php echo ($isClaimed && trim($realName)!=='') ? 'บันทึกการแก้ไขชื่อผู้รับ' : 'บันทึกชื่อผู้รับ'; ?>
        </button>

        <div class="smalltxt mt-3">
          สถานะตอนนี้: <?php echo ($isClaimed && trim($realName)!=='') ? 'ใส่ชื่อผู้รับแล้ว (รอแอดมินให้ของ)' : 'ยังไม่ใส่ชื่อผู้รับ'; ?>
        </div>
      </form>
    <?php endif; ?>

  </div>
</div>

<?php include 'footer.php'; ?>

</body>
</html>
