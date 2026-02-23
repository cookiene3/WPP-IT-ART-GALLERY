<?php
include 'config.php';
if (!isset($_SESSION['user_id'])) { header("Location:index.php"); exit(); }
include 'navbar.php'; include 'footer.php';

$viewer_id = (int)$_SESSION['user_id'];

/* ===== sort filter =====
   liked_desc = กดชอบ มาก>น้อย
   liked_asc  = กดชอบ น้อย>มาก
   latest     = ล่าสุด (default)
   oldest     = เก่าสุด
*/
$sort = $_GET['sort'] ?? 'latest';
$allowed = ['liked_desc','liked_asc','latest','oldest'];
if(!in_array($sort, $allowed, true)) $sort = 'latest';

/* tie-break:
   - likes tie => oldest first
*/
$orderBy = "p.created_at DESC, p.id DESC"; // latest default
if ($sort === 'oldest') {
  $orderBy = "p.created_at ASC, p.id ASC";
} elseif ($sort === 'liked_desc') {
  $orderBy = "like_count DESC, p.created_at ASC, p.id ASC"; // ✅ tie likes => oldest
} elseif ($sort === 'liked_asc') {
  $orderBy = "like_count ASC, p.created_at ASC, p.id ASC";  // ✅ tie likes => oldest
}

/* ดึงโพสต์สาธารณะทั้งหมด (feed) */
$sql = "
SELECT
  p.id, p.user_id, p.caption, p.visibility, p.created_at,
  u.name, u.username, u.profile_image,

  (SELECT COUNT(*) FROM post_images pi WHERE pi.post_id=p.id) AS img_count,
  (SELECT image_path FROM post_images pi2 WHERE pi2.post_id=p.id ORDER BY pi2.id ASC LIMIT 1) AS first_image,
  (SELECT COUNT(*) FROM comments c WHERE c.post_id=p.id) AS cmt_count,
  (SELECT COUNT(*) FROM post_likes pl WHERE pl.post_id=p.id) AS like_count,
  (SELECT COUNT(*) FROM post_likes pl2 WHERE pl2.post_id=p.id AND pl2.user_id=$viewer_id) AS liked
FROM posts p
JOIN users u ON p.user_id=u.id
WHERE p.visibility='public'
ORDER BY $orderBy
LIMIT 50
";
$res = mysqli_query($conn, $sql);

function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function activeBtn($current, $value){ return $current===$value ? 'btn-primary' : 'btn-outline-secondary'; }
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<title>หน้าแรก | WPP IT Art Gallery</title>

<link rel="stylesheet" href="assets/css/bootstrap.min.css">
<link rel="stylesheet" href="assets/css/theme.css">

<style>
.wrap{max-width:980px;margin:26px auto;padding:0 12px;}
.card-soft{background:var(--surface);border:1px solid var(--border);border-radius:18px;box-shadow:var(--shadow);}

.post-card{
  background:var(--surface);
  border:1px solid var(--border);
  border-radius:18px;
  box-shadow:var(--shadow);
  overflow:visible;
  margin-bottom:18px;
}

.post-head{
  display:flex;
  align-items:center;
  justify-content:space-between;
  gap:12px;
  padding:12px 14px;
  position:relative;
  z-index:5;
}

.avatar{width:42px;height:42px;border-radius:50%;object-fit:cover;background:rgba(127,127,127,.12);}
.smalltxt{color:var(--muted);font-weight:800;font-size:12px;}

.post-media{
  position:relative;
  width:100%;
  aspect-ratio:2/1;
  background:#000;
  overflow:hidden;
}
.post-media img{
  width:100%;
  height:100%;
  object-fit:contain; /* ✅ ไม่ยืด */
  display:block;
}

.caption-overlay{
  position:absolute;left:0;right:0;top:0;
  padding:12px 14px 18px;
  color:#fff;
  background:linear-gradient(to bottom, rgba(0,0,0,.72), rgba(0,0,0,0));
  pointer-events:none;
}
.caption-overlay .time{font-size:12px;opacity:.85;font-weight:900;}
.caption-overlay .text{margin-top:6px;font-size:14px;line-height:1.45;white-space:pre-line;}

.more-badge{
  position:absolute;right:12px;bottom:12px;
  background:rgba(0,0,0,.65);color:#fff;
  padding:6px 12px;border-radius:999px;
  font-weight:900;font-size:13px;
}

.post-foot{
  display:flex;align-items:center;justify-content:space-between;gap:12px;
  padding:12px 14px;
  border-top:1px solid var(--border);
}

.like-btn{
  border:1px solid var(--border);
  background:transparent;
  color:var(--text);
  border-radius:14px;
  padding:8px 12px;
  font-weight:900;
  cursor:pointer;
}
.like-btn:hover{background:rgba(127,127,127,.12);}
.like-btn.liked{color:#e74c3c;border-color:rgba(231,76,60,.35);}

.pill{display:inline-flex;align-items:center;gap:8px;padding:8px 12px;border-radius:999px;border:1px solid var(--border);background:var(--pill);font-weight:900;}
.view-btn{
  text-decoration:none;
  border:1px solid var(--border);
  border-radius:14px;
  padding:8px 12px;
  font-weight:900;
  color:var(--text);
}
.view-btn:hover{background:rgba(127,127,127,.12);}

.filter-bar .btn{
  border-radius:999px;
  font-weight:1000;
}
</style>
</head>

<body>

<div class="wrap">

  <!-- Header + Filters -->
  <div class="card card-soft p-3 mb-3">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
      <div>
        <div class="fw-bold" style="font-size:18px;">🏠 หน้าแรก</div>
        <div class="text-muted fw-bold">โพสต์สาธารณะทั้งหมด</div>
      </div>
      <a class="btn btn-outline-secondary rounded-4 fw-bold" href="contests.php">ไปหน้ากิจกรรม</a>
    </div>

    <div class="filter-bar d-flex gap-2 flex-wrap mt-3">
      <a class="btn <?php echo activeBtn($sort,'latest'); ?>" href="home.php?sort=latest">ล่าสุด</a>
      <a class="btn <?php echo activeBtn($sort,'oldest'); ?>" href="home.php?sort=oldest">เก่าสุด</a>
      <a class="btn <?php echo activeBtn($sort,'liked_desc'); ?>" href="home.php?sort=liked_desc">กดชอบ มาก&gt;น้อย</a>
      <a class="btn <?php echo activeBtn($sort,'liked_asc'); ?>" href="home.php?sort=liked_asc">กดชอบ น้อย&gt;มาก</a>
      

      <span class="pill ms-auto">กำลังจัดเรียง: <?php
        echo match($sort){
          'liked_desc' => 'ไลก์มากไปน้อย (ไลก์เท่ากัน → เก่าก่อน)',
          'liked_asc'  => 'ไลก์น้อยไปมาก (ไลก์เท่ากัน → เก่าก่อน)',
          'oldest'     => 'เก่าสุดก่อน',
          default      => 'ล่าสุดก่อน',
        };
      ?></span>
    </div>
  </div>

  <?php if(!$res || mysqli_num_rows($res)==0): ?>
    <div class="text-center text-muted fw-bold py-5">ยังไม่มีโพสต์สาธารณะ</div>
  <?php else: ?>

    <?php while($p=mysqli_fetch_assoc($res)): ?>
      <?php
        $pid = (int)$p['id'];
        $uimg = $p['profile_image'] ?: 'default.png';
        if(!file_exists("uploads/profile/".$uimg)) $uimg = 'default.png';

        $first = $p['first_image'] ? ("uploads/posts/".$p['first_image']) : null;
        $imgCount = (int)$p['img_count'];
        $liked = ((int)$p['liked'] > 0);
      ?>

      <div class="post-card">

        <div class="post-head">
          <div class="d-flex align-items-center gap-2">
            <img class="avatar" src="uploads/profile/<?php echo h($uimg); ?>?v=<?php echo time(); ?>">
            <div>
              <div class="fw-bold">
                <a href="user_profile.php?id=<?php echo (int)$p['user_id']; ?>" style="text-decoration:none;color:var(--text);">
                  <?php echo h($p['name']); ?>
                </a>
                <span class="smalltxt">@<?php echo h($p['username']); ?></span>
              </div>
              <div class="smalltxt"><?php echo h($p['created_at']); ?></div>
            </div>
          </div>

          <span class="pill">Post #<?php echo $pid; ?></span>
        </div>

        <a href="view_post.php?id=<?php echo $pid; ?>&back=home" style="text-decoration:none;">
          <div class="post-media">
            <?php if($first): ?>
              <img src="<?php echo h($first); ?>" alt="">
            <?php endif; ?>

            <?php if(!empty($p['caption'])): ?>
              <div class="caption-overlay">
                <div class="time"><?php echo h($p['created_at']); ?></div>
                <div class="text"><?php echo h($p['caption']); ?></div>
              </div>
            <?php endif; ?>

            <?php if($imgCount > 1): ?>
              <div class="more-badge">+<?php echo $imgCount-1; ?></div>
            <?php endif; ?>
          </div>
        </a>

        <div class="post-foot">
          <div class="d-flex align-items-center gap-2">
            <button class="like-btn <?php echo $liked?'liked':''; ?>"
                    id="likeBtn-<?php echo $pid; ?>"
                    onclick="toggleLike(<?php echo $pid; ?>)">
              ❤ <span id="likeCount-<?php echo $pid; ?>"><?php echo (int)$p['like_count']; ?></span>
            </button>
            <span class="pill">💬 <?php echo (int)$p['cmt_count']; ?></span>
          </div>

          <a class="view-btn" href="view_post.php?id=<?php echo $pid; ?>&back=home">ดูโพสต์</a>
        </div>

      </div>
    <?php endwhile; ?>

  <?php endif; ?>

</div>

<script>
async function toggleLike(postId){
  const res = await fetch('like_post.php', {
    method:'POST',
    headers:{'Content-Type':'application/x-www-form-urlencoded'},
    body:'post_id=' + encodeURIComponent(postId)
  });
  const data = await res.json();
  if(!data.ok){ alert(data.message || 'เกิดข้อผิดพลาด'); return; }

  document.getElementById('likeCount-'+postId).textContent = data.like_count;
  const btn = document.getElementById('likeBtn-'+postId);
  if(data.liked) btn.classList.add('liked'); else btn.classList.remove('liked');
}
</script>
<?php include 'exhibitions_button.php'; ?>
</body>
</html>
