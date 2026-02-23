<?php
include 'config.php'; // หน้านี้ไม่บังคับ login

$q    = trim($_GET['q'] ?? '');
$tag  = trim($_GET['tag'] ?? '');
$sort = $_GET['sort'] ?? 'popular';        // popular | latest
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 24;
$offset = ($page - 1) * $perPage;

if (!in_array($sort, ['popular','latest'], true)) $sort = 'popular';
$tag = ltrim($tag, "#");

$where = "p.visibility='public'";
$params = [];
$types  = "";

/* มีรูปเท่านั้น */
$where .= " AND EXISTS (SELECT 1 FROM post_images pi0 WHERE pi0.post_id = p.id)";

if ($q !== '') {
  $where .= " AND (p.caption LIKE ? OR u.name LIKE ? OR u.username LIKE ?)";
  $like = "%{$q}%";
  $params[] = $like; $params[] = $like; $params[] = $like;
  $types .= "sss";
}

if ($tag !== '') {
  $where .= " AND p.caption LIKE ?";
  $needle = "%#{$tag}%";
  $params[] = $needle;
  $types .= "s";
}

$orderBy = ($sort === 'popular') ? "like_count DESC, p.id DESC" : "p.id DESC";

/* count */
$countSql = "
SELECT COUNT(*) AS c
FROM posts p
JOIN users u ON u.id = p.user_id
WHERE $where
";
$stmt = $conn->prepare($countSql);
if(!$stmt) die("SQL error: ".$conn->error);
if($types !== "") $stmt->bind_param($types, ...$params);
$stmt->execute();
$totalRows = (int)($stmt->get_result()->fetch_assoc()['c'] ?? 0);
$stmt->close();

$totalPages = max(1, (int)ceil($totalRows / $perPage));

/* main */
$sql = "
SELECT
  p.id, p.user_id, p.caption, p.created_at,
  u.name, u.username, u.profile_image,
  (SELECT COUNT(*) FROM post_likes pl WHERE pl.post_id=p.id) AS like_count,
  (SELECT COUNT(*) FROM comments c WHERE c.post_id=p.id) AS cmt_count,
  (SELECT COUNT(*) FROM post_images pi WHERE pi.post_id=p.id) AS img_count,
  (SELECT image_path FROM post_images pi2 WHERE pi2.post_id=p.id ORDER BY pi2.id ASC LIMIT 1) AS first_image
FROM posts p
JOIN users u ON u.id = p.user_id
WHERE $where
ORDER BY $orderBy
LIMIT $perPage OFFSET $offset
";
$stmt = $conn->prepare($sql);
if(!$stmt) die("SQL error: ".$conn->error);
if($types !== "") $stmt->bind_param($types, ...$params);
$stmt->execute();
$res = $stmt->get_result();
$stmt->close();

function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<title>เยี่ยมชมผลงาน | WPP IT Art Gallery</title>

<link rel="stylesheet" href="assets/css/bootstrap.min.css">
<link rel="stylesheet" href="assets/css/theme.css">

<style>
/* ===== Theme switch (เหมือน navbar.php) ===== */
.theme-switch{
  display:flex; align-items:center; gap:10px;
  padding: 6px 10px;
  border-radius: 999px;
  background: var(--pill);
  border: 1px solid var(--border);
}
.theme-label{ font-size: 12px; font-weight: 900; color: var(--text) !important; }
.switch{
  width: 46px; height: 24px;
  border-radius: 999px;
  background: rgba(127,127,127,.25);
  position: relative;
  cursor: pointer;
}
:root[data-theme="dark"] .switch{ background: rgba(255,255,255,.18); }
.knob{
  width: 18px; height: 18px;
  border-radius: 50%;
  background: var(--text);
  position:absolute; top: 3px; left: 3px;
  transition: .18s ease;
}
:root[data-theme="dark"] .knob{ left: 25px; background:#fff; }

.wrap{max-width:1100px;margin:22px auto;padding:0 12px;}
.card-soft{background:var(--surface);border:1px solid var(--border);border-radius:18px;box-shadow:var(--shadow);}
.smalltxt{color:var(--muted);font-weight:800;font-size:12px;}
.pill{display:inline-flex;align-items:center;gap:8px;padding:8px 12px;border-radius:999px;border:1px solid var(--border);background:var(--pill);font-weight:900;color:var(--text);}

.hero{
  border-radius:18px;
  border:1px solid var(--border);
  background: linear-gradient(135deg, rgba(127,127,127,.12), rgba(127,127,127,.04));
  box-shadow: var(--shadow);
  padding: 18px;
  display:flex;
  align-items:flex-start;
  justify-content:space-between;
  gap:12px;
  flex-wrap:wrap;
}
.hero h1{font-size:22px;margin:0;color:var(--text);font-weight:1000;}
.hero p{margin:6px 0 0;color:var(--muted);font-weight:800;font-size:13px;}

.grid{
  display:grid;
  grid-template-columns: repeat(3, 1fr);
  gap:12px;
}
@media (max-width: 992px){ .grid{grid-template-columns: repeat(2,1fr);} }
@media (max-width: 576px){ .grid{grid-template-columns: 1fr;} }

.art-card{
  background:var(--surface);
  border:1px solid var(--border);
  border-radius:18px;
  box-shadow: var(--shadow);
  overflow:hidden;
  cursor:pointer;
  transition: transform .12s ease;
}
.art-card:hover{ transform: translateY(-2px); }

.thumb{
  width:100%;
  aspect-ratio: 2/1;
  background:#000;
  position:relative;
  overflow:hidden;
}
.thumb img{
  width:100%;
  height:100%;
  object-fit: contain; /* ✅ ไม่ยืด */
  display:block;
}
.badges{
  position:absolute;
  left:10px;
  top:10px;
  display:flex;
  gap:8px;
  flex-wrap:wrap;
}
.badge-pill{
  border-radius:999px;
  padding:6px 10px;
  font-weight:900;
  font-size:12px;
  color:#fff;
  background: rgba(0,0,0,.55);
}
.more{
  position:absolute;
  right:10px;
  bottom:10px;
  border-radius:999px;
  padding:6px 10px;
  font-weight:900;
  font-size:12px;
  color:#fff;
  background: rgba(0,0,0,.65);
}

.meta{ padding: 12px 14px 14px; }
.meta .title{ font-weight:1000; color:var(--text); font-size:14px; margin:0; }
.meta .sub{ margin-top:3px; color:var(--muted); font-weight:800; font-size:12px; }
.meta .caption{ margin-top:10px; color:var(--text); font-weight:800; font-size:13px; white-space:pre-line; }

/* Modal */
.modal-content{ background: var(--surface) !important; border: 1px solid var(--border) !important; }
.modal-title{ color: var(--text) !important; font-weight: 1000; }
.btn-close{ filter: invert(0); }
:root[data-theme="dark"] .btn-close{ filter: invert(1); }
.modal-img{
  width:100%;
  max-height:72vh;
  object-fit: contain;
  background:#000;
  border-radius:16px;
  border:1px solid var(--border);
}
</style>

<script>
/* ตั้งธีมตั้งแต่เริ่ม */
(function(){
  const saved = localStorage.getItem('wpp_theme') || 'light';
  document.documentElement.dataset.theme = saved;
})();
</script>

</head>
<body>

<div class="wrap">

  <div class="hero mb-3">
    <div>
      <h1>👀 เยี่ยมชมผลงาน</h1>
      <p>ดูผลงานสาธารณะยอดนิยม/ล่าสุดจาก WPP IT Art Gallery — (กดรูปเพื่อดูแบบเต็ม)</p>
    </div>

    <div class="d-flex gap-2 flex-wrap align-items-center">
      <!-- Theme switch (ไม่มี navbar แต่หน้าตาเดียวกัน) -->
      <div class="theme-switch">
        <span class="theme-label">ธีม</span>
        <div class="switch" id="themeToggle"><div class="knob"></div></div>
      </div>

      <a class="btn btn-outline-secondary rounded-4 fw-bold" href="index.php">เข้าสู่ระบบ</a>
      <a class="btn btn-outline-primary rounded-4 fw-bold" href="register.php">สมัครสมาชิก</a>
    </div>
  </div>

  <div class="card card-soft p-3 mb-3">
    <form class="row g-2" method="get">
      <div class="col-md-5">
        <input class="form-control rounded-4" name="q" value="<?php echo h($q); ?>"
               placeholder="ค้นหา (caption / ชื่อผู้ใช้ / username)">
      </div>
      <div class="col-md-3">
        <input class="form-control rounded-4" name="tag" value="<?php echo h($tag ? '#'.$tag : ''); ?>"
               placeholder="กรอง #hashtag เช่น #cute">
      </div>
      <div class="col-md-2">
        <select class="form-select rounded-4" name="sort">
          <option value="popular" <?php if($sort==='popular') echo 'selected'; ?>>ยอดนิยม</option>
          <option value="latest" <?php if($sort==='latest') echo 'selected'; ?>>ล่าสุด</option>
        </select>
      </div>
      <div class="col-md-2 d-grid">
        <button class="btn btn-primary rounded-4 fw-bold">ค้นหา</button>
      </div>
    </form>

    <div class="d-flex flex-wrap gap-2 mt-3">
      <span class="pill">ผลลัพธ์ทั้งหมด: <?php echo $totalRows; ?> โพสต์</span>
      <?php if($q !== ''): ?><span class="pill">คำค้น: <?php echo h($q); ?></span><?php endif; ?>
      <?php if($tag !== ''): ?><span class="pill">Hashtag: #<?php echo h($tag); ?></span><?php endif; ?>
    </div>
  </div>

  <?php if($totalRows === 0): ?>
    <div class="text-center text-muted fw-bold py-5">ไม่พบผลงานที่ตรงกับเงื่อนไข</div>
  <?php else: ?>
    <div class="grid">
      <?php while($p = $res->fetch_assoc()): ?>
        <?php
          $thumb = "uploads/posts/".$p['first_image'];
          $imgCount = (int)$p['img_count'];
          $cap = (string)($p['caption'] ?? '');
          $capShort = mb_strimwidth($cap, 0, 90, '...');
        ?>
        <div class="art-card"
             data-img="<?php echo h($thumb); ?>"
             data-title="<?php echo h($p['name']); ?> (@<?php echo h($p['username']); ?>)"
             data-sub="<?php echo h($p['created_at']); ?>"
             data-cap="<?php echo h($cap); ?>">
          <div class="thumb">
            <img src="<?php echo h($thumb); ?>" alt="art">
            <div class="badges">
              <span class="badge-pill">❤ <?php echo (int)$p['like_count']; ?></span>
              <span class="badge-pill">💬 <?php echo (int)$p['cmt_count']; ?></span>
            </div>
            <?php if($imgCount > 1): ?>
              <div class="more">+<?php echo $imgCount-1; ?></div>
            <?php endif; ?>
          </div>
          <div class="meta">
            <p class="title"><?php echo h($p['name']); ?> <span class="smalltxt">@<?php echo h($p['username']); ?></span></p>
            <div class="sub"><?php echo h($p['created_at']); ?></div>
            <?php if(trim($cap) !== ''): ?>
              <div class="caption"><?php echo h($capShort); ?></div>
            <?php else: ?>
              <div class="caption smalltxt">ไม่มีคำอธิบาย</div>
            <?php endif; ?>
          </div>
        </div>
      <?php endwhile; ?>
    </div>

    <div class="d-flex justify-content-center gap-2 mt-4 flex-wrap">
      <?php
        $base = "?q=".urlencode($q)."&tag=".urlencode($tag ? "#".$tag : "")."&sort=".urlencode($sort);
        $prev = max(1, $page-1);
        $next = min($totalPages, $page+1);
      ?>
      <a class="btn btn-outline-secondary rounded-4 fw-bold <?php if($page<=1) echo 'disabled'; ?>"
         href="<?php echo $base."&page=".$prev; ?>">← ก่อนหน้า</a>

      <span class="pill">หน้า <?php echo $page; ?> / <?php echo $totalPages; ?></span>

      <a class="btn btn-outline-secondary rounded-4 fw-bold <?php if($page>=$totalPages) echo 'disabled'; ?>"
         href="<?php echo $base."&page=".$next; ?>">ถัดไป →</a>
    </div>
  <?php endif; ?>

</div>

<!-- Modal preview -->
<div class="modal fade" id="artModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-xl">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">ดูผลงาน</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <img id="mImg" class="modal-img" src="" alt="preview">
        <div class="mt-3">
          <div class="fw-bold" id="mUser"></div>
          <div class="smalltxt" id="mSub"></div>
          <div class="mt-2" style="white-space:pre-line;" id="mCap"></div>
        </div>
      </div>
      <div class="modal-footer">
        <a href="index.php" class="btn btn-outline-secondary rounded-4 fw-bold">เข้าสู่ระบบเพื่อดูเต็ม</a>
        <a href="register.php" class="btn btn-primary rounded-4 fw-bold">สมัครสมาชิก</a>
      </div>
    </div>
  </div>
</div>

<script src="assets/js/bootstrap.bundle.min.js"></script>
<script>
/* theme toggle (เหมือน navbar) */
document.getElementById('themeToggle')?.addEventListener('click', () => {
  const cur = document.documentElement.dataset.theme || 'light';
  const next = (cur === 'dark') ? 'light' : 'dark';
  document.documentElement.dataset.theme = next;
  localStorage.setItem('wpp_theme', next);
});

/* preview modal */
const modal = new bootstrap.Modal(document.getElementById('artModal'));
document.querySelectorAll('.art-card').forEach(card=>{
  card.addEventListener('click', ()=>{
    document.getElementById('mImg').src = card.dataset.img || '';
    document.getElementById('mUser').textContent = card.dataset.title || '';
    document.getElementById('mSub').textContent = card.dataset.sub || '';
    document.getElementById('mCap').textContent = card.dataset.cap || '';
    modal.show();
  });
});
</script>

</body>
</html>
