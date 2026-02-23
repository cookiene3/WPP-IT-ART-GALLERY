<?php
include 'config.php';

if (!isset($_SESSION['user_id'])) { header("Location:index.php"); exit(); }

$q = trim($_GET['q'] ?? '');
$filter = $_GET['status'] ?? 'all'; // all|ongoing|ended|cancelled|upcoming
$today = date('Y-m-d');

// ===== Inner WHERE (search) =====
$innerWhere = "1=1";
$params = [];
$types = "";

if ($q !== '') {
    $innerWhere .= " AND (title LIKE ? OR description LIKE ?)";
    $like = "%{$q}%";
    $params[] = $like;
    $params[] = $like;
    $types .= "ss";
}

// ===== Inner SQL: สร้าง derived_status ครั้งเดียว =====
$innerSql = "
SELECT
  id, title, description, start_date, end_date, status, created_at,
  CASE
    WHEN status='cancelled' THEN 'cancelled'
    WHEN end_date < '$today' THEN 'ended'
    WHEN start_date <= '$today' AND end_date >= '$today' THEN 'ongoing'
    ELSE 'upcoming'
  END AS derived_status
FROM contests
WHERE $innerWhere
";

// ===== Outer SQL: filter + order =====
$sql = "SELECT * FROM ($innerSql) t";
if ($filter !== 'all') {
    $sql .= " WHERE derived_status = ?";
    $params[] = $filter;
    $types .= "s";
}
$sql .= " ORDER BY FIELD(derived_status,'ongoing','upcoming','ended','cancelled'), end_date ASC";

// ===== Prepare + Bind =====
$stmt = $conn->prepare($sql);
if (!$stmt) {
    die("SQL prepare error: " . $conn->error);
}

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$res = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<title>กิจกรรม | WPP IT Art Gallery</title>

<link rel="stylesheet" href="assets/css/bootstrap.min.css">
<link rel="stylesheet" href="assets/css/theme.css">

<style>
.wrap{max-width:980px;margin:26px auto;padding:0 12px;}
.card-soft{background:var(--surface);border:1px solid var(--border);border-radius:18px;box-shadow:var(--shadow);}
.badge-pill{border-radius:999px;}
</style>
</head>
<body>

<?php include 'navbar.php';
      include 'footer.php';?>

<div class="wrap">
  <div class="d-flex flex-wrap align-items-end justify-content-between gap-2 mb-3">
    <div>
      <h3 class="mb-0 fw-bold">📌 กิจกรรม</h3>
      <div class="text-muted fw-bold">ค้นหา/กรองสถานะได้</div>
    </div>
  </div>

  <div class="card card-soft p-3 mb-3">
    <form class="row g-2" method="get">
      <div class="col-md-5">
        <input class="form-control rounded-4" name="q"
               value="<?php echo htmlspecialchars($q); ?>"
               placeholder="ค้นหาชื่อกิจกรรม...">
      </div>
      <div class="col-md-4">
        <select class="form-select rounded-4" name="status">
          <option value="all" <?php if($filter==='all') echo 'selected'; ?>>ทั้งหมด</option>
          <option value="ongoing" <?php if($filter==='ongoing') echo 'selected'; ?>>กำลังดำเนินการ</option>
          <option value="upcoming" <?php if($filter==='upcoming') echo 'selected'; ?>>ยังไม่เริ่ม</option>
          <option value="ended" <?php if($filter==='ended') echo 'selected'; ?>>สิ้นสุด</option>
          <option value="cancelled" <?php if($filter==='cancelled') echo 'selected'; ?>>ยกเลิก</option>
        </select>
      </div>
      <div class="col-md-3 d-grid">
        <button class="btn btn-primary rounded-4 fw-bold">ค้นหา</button>
      </div>
    </form>
  </div>

  <?php if($res->num_rows===0): ?>
    <div class="text-center text-muted fw-bold py-5">ไม่พบกิจกรรม</div>
  <?php else: ?>
    <div class="row g-3">
      <?php while($c=$res->fetch_assoc()): ?>
        <?php
          $st = $c['derived_status'];
          $badge = 'secondary'; $label='ไม่ระบุ';
          if($st==='ongoing'){ $badge='success'; $label='กำลังดำเนินการ'; }
          if($st==='upcoming'){ $badge='info'; $label='ยังไม่เริ่ม'; }
          if($st==='ended'){ $badge='dark'; $label='สิ้นสุด'; }
          if($st==='cancelled'){ $badge='danger'; $label='ยกเลิก'; }
        ?>
        <div class="col-md-6">
          <a href="contest.php?id=<?php echo (int)$c['id']; ?>" style="text-decoration:none;">
            <div class="card card-soft p-3 h-100">
              <div class="d-flex justify-content-between align-items-start">
                <div class="fw-bold" style="font-size:18px;"><?php echo htmlspecialchars($c['title']); ?></div>
                <span class="badge bg-<?php echo $badge; ?> badge-pill"><?php echo $label; ?></span>
              </div>
              <div class="text-muted mt-2" style="min-height:44px;">
                <?php echo htmlspecialchars(mb_strimwidth($c['description'] ?? '',0,120,'...')); ?>
              </div>
              <div class="mt-2 text-muted fw-bold">
                📅 <?php echo htmlspecialchars($c['start_date']); ?> → <?php echo htmlspecialchars($c['end_date']); ?>
              </div>
            </div>
          </a>
        </div>
      <?php endwhile; ?>
    </div>
  <?php endif; ?>

</div>
<?php include 'exhibitions_button.php'; ?>
</body>
</html>
<?php
$stmt->close();
?>
