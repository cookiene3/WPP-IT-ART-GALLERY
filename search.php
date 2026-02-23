<?php
include 'config.php';
if (!isset($_SESSION['user_id'])) { header("Location:index.php"); exit(); }
include 'navbar.php';
include 'footer.php';

$q = trim($_GET['q'] ?? '');
$type = $_GET['type'] ?? 'posts';      // posts | users | hashtag
$sort = $_GET['sort'] ?? 'new';        // new | old
$sortDir = ($sort === 'old') ? 'ASC' : 'DESC';

$results_posts = null;
$results_users = null;
$total_rows = 0;

function safe_profile_img($path){
  if(!$path) return 'default.png';
  return file_exists("uploads/profile/".$path) ? $path : 'default.png';
}

if ($q !== '') {

  if ($type === 'users') {
    $sql = "SELECT id, name, username, profile_image
            FROM users
            WHERE name LIKE ? OR username LIKE ? OR student_id LIKE ?
            ORDER BY id $sortDir
            LIMIT 60";
    $stmt = $conn->prepare($sql);
    $like = "%$q%";
    $stmt->bind_param("sss", $like, $like, $like);
    $stmt->execute();
    $results_users = $stmt->get_result();
    $total_rows = $results_users->num_rows;
    $stmt->close();
  }

  if ($type === 'posts') {
    $sql = "
      SELECT
        p.id, p.user_id, p.caption, p.created_at,
        u.name, u.username, u.profile_image,
        (SELECT COUNT(*) FROM post_images pi WHERE pi.post_id=p.id) AS img_count,
        (SELECT COUNT(*) FROM comments c WHERE c.post_id=p.id) AS cmt_count,
        (SELECT COUNT(*) FROM post_likes pl WHERE pl.post_id=p.id) AS like_count,
        (SELECT image_path FROM post_images pi2 WHERE pi2.post_id=p.id ORDER BY pi2.id ASC LIMIT 1) AS first_image
      FROM posts p
      JOIN users u ON p.user_id=u.id
      WHERE p.visibility='public'
        AND (p.caption LIKE ? OR u.name LIKE ? OR u.username LIKE ?)
      ORDER BY p.id $sortDir
      LIMIT 60";
    $stmt = $conn->prepare($sql);
    $like = "%$q%";
    $stmt->bind_param("sss", $like, $like, $like);
    $stmt->execute();
    $results_posts = $stmt->get_result();
    $total_rows = $results_posts->num_rows;
    $stmt->close();
  }

  if ($type === 'hashtag') {
    $tag = ltrim($q, "#");
    $needle = "%#" . $tag . "%";

    $sql = "
      SELECT
        p.id, p.user_id, p.caption, p.created_at,
        u.name, u.username, u.profile_image,
        (SELECT COUNT(*) FROM post_images pi WHERE pi.post_id=p.id) AS img_count,
        (SELECT COUNT(*) FROM comments c WHERE c.post_id=p.id) AS cmt_count,
        (SELECT COUNT(*) FROM post_likes pl WHERE pl.post_id=p.id) AS like_count,
        (SELECT image_path FROM post_images pi2 WHERE pi2.post_id=p.id ORDER BY pi2.id ASC LIMIT 1) AS first_image
      FROM posts p
      JOIN users u ON p.user_id=u.id
      WHERE p.visibility='public'
        AND p.caption LIKE ?
      ORDER BY p.id $sortDir
      LIMIT 60";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $needle);
    $stmt->execute();
    $results_posts = $stmt->get_result();
    $total_rows = $results_posts->num_rows;
    $stmt->close();
  }
}

$typeLabel = ($type==='users') ? 'ผู้ใช้งาน' : (($type==='hashtag') ? '#hashtag' : 'โพสต์');
$sortLabel = ($sort==='old') ? 'เก่าสุด' : 'ล่าสุด';
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<title>ค้นหา | WPP IT Art Gallery</title>
<link rel="stylesheet" href="assets/css/bootstrap.min.css">
<link rel="stylesheet" href="assets/css/theme.css">

<style>
.wrap{max-width:1100px;margin:26px auto;padding:0 12px;}
.card-soft{background:var(--surface);border:1px solid var(--border);border-radius:18px;box-shadow:var(--shadow);}
.muted{color:var(--muted);font-weight:800;}
.pill{
  display:inline-flex;align-items:center;gap:8px;
  padding:8px 12px;border-radius:999px;border:1px solid var(--border);
  background:var(--pill);font-weight:900;color:var(--text);
}
.avatar{width:44px;height:44px;border-radius:50%;object-fit:cover;background:rgba(127,127,127,.12);}
.thumb{
  width:140px;height:90px;border-radius:14px;border:1px solid var(--border);
  object-fit:cover;background:#000;flex:0 0 auto;
}
.result-card{border:1px solid var(--border);border-radius:18px;background:var(--surface);box-shadow:var(--shadow);}
.result-card:hover{transform: translateY(-1px); transition:.12s ease;}
.chip{
  border:1px solid var(--border);
  background:transparent;
  color:var(--text);
  border-radius:999px;
  padding:8px 12px;
  font-weight:900;
}
.chip.active{background:var(--pill);}
.query-badge{
  display:inline-block;
  padding:6px 12px;border-radius:999px;
  border:1px solid var(--border);
  background:rgba(127,127,127,.10);
  font-weight:900;
}
</style>
</head>
<body>

<div class="wrap">

  <!-- Header -->
  <div class="card card-soft p-3 mb-3">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
      <div>
        <h4 class="fw-bold mb-1">🔎 ค้นหา</h4>
        <div class="muted">หาโพสต์ / ผู้ใช้งาน / #hashtag พร้อมตัวกรองและเรียงลำดับ</div>
      </div>

      <?php if($q !== ''): ?>
        <div class="d-flex flex-wrap gap-2 align-items-center">
          <span class="query-badge">คำค้น: <?php echo htmlspecialchars($q); ?></span>
          <span class="pill"><?php echo $typeLabel; ?></span>
          <span class="pill"><?php echo $sortLabel; ?></span>
          <span class="pill">ผลลัพธ์ <?php echo (int)$total_rows; ?></span>
        </div>
      <?php endif; ?>
    </div>

    <hr style="border-top:1px solid var(--border);opacity:1;">

    <!-- Search form -->
    <form method="get" class="row g-2">
      <div class="col-md-6">
        <input class="form-control rounded-4 fw-bold" name="q"
               value="<?php echo htmlspecialchars($q); ?>"
               placeholder="พิมพ์เพื่อค้นหา... เช่น #cute หรือชื่อผู้ใช้">
      </div>

      <div class="col-md-3">
        <select class="form-select rounded-4 fw-bold" name="type">
          <option value="posts" <?php if($type==='posts') echo 'selected'; ?>>หาโพสต์</option>
          <option value="users" <?php if($type==='users') echo 'selected'; ?>>หาผู้ใช้งาน</option>
          <option value="hashtag" <?php if($type==='hashtag') echo 'selected'; ?>>หา #hashtag</option>
        </select>
      </div>

      <div class="col-md-3">
        <select class="form-select rounded-4 fw-bold" name="sort">
          <option value="new" <?php if($sort==='new') echo 'selected'; ?>>ล่าสุด (ID มาก → น้อย)</option>
          <option value="old" <?php if($sort==='old') echo 'selected'; ?>>เก่าสุด (ID น้อย → มาก)</option>
        </select>
      </div>

      <div class="col-12 d-grid">
        <button class="btn btn-primary rounded-4 fw-bold">ค้นหา</button>
      </div>
    </form>
  </div>

  <?php if($q === ''): ?>
    <div class="text-center muted py-5">
      พิมพ์คำค้นหาแล้วกดค้นหาได้เลย ✨
      <div class="mt-2 d-flex justify-content-center gap-2 flex-wrap">
        <span class="pill">ตัวอย่าง: #cute</span>
        <span class="pill">ตัวอย่าง: realistic</span>
        <span class="pill">ตัวอย่าง: username</span>
      </div>
    </div>

  <?php else: ?>

    <?php if($type === 'users'): ?>

      <div class="d-flex flex-column gap-2">
        <?php if(!$results_users || $results_users->num_rows===0): ?>
          <div class="card card-soft p-4 text-center muted">ไม่พบผู้ใช้งาน</div>
        <?php else: ?>
          <?php while($u=$results_users->fetch_assoc()): ?>
            <?php $img = safe_profile_img($u['profile_image'] ?? 'default.png'); ?>
            <a class="result-card p-3 d-flex align-items-center gap-2"
               href="user_profile.php?id=<?php echo (int)$u['id']; ?>"
               style="text-decoration:none;color:var(--text);">
              <img class="avatar" src="uploads/profile/<?php echo htmlspecialchars($img); ?>?v=<?php echo time(); ?>">
              <div class="flex-grow-1">
                <div class="fw-bold"><?php echo htmlspecialchars($u['name']); ?></div>
                <div class="muted">@<?php echo htmlspecialchars($u['username']); ?></div>
              </div>
              <span class="pill">ดูโปรไฟล์</span>
            </a>
          <?php endwhile; ?>
        <?php endif; ?>
      </div>

    <?php else: ?>

      <div class="d-flex flex-column gap-2">
        <?php if(!$results_posts || $results_posts->num_rows===0): ?>
          <div class="card card-soft p-4 text-center muted">ไม่พบโพสต์</div>
        <?php else: ?>
          <?php while($p=$results_posts->fetch_assoc()): ?>
            <?php
              $pid = (int)$p['id'];
              $img = safe_profile_img($p['profile_image'] ?? 'default.png');
              $thumb = $p['first_image'] ? ("uploads/posts/".$p['first_image']) : "";
              $snippet = mb_strimwidth($p['caption'] ?? '', 0, 220, '...');
            ?>
            <a href="view_post.php?id=<?php echo $pid; ?>&back=home"
               class="result-card p-3"
               style="text-decoration:none;color:var(--text);">
              <div class="d-flex gap-3 flex-wrap">
                <?php if($thumb): ?>
                  <img class="thumb" src="<?php echo htmlspecialchars($thumb); ?>">
                <?php else: ?>
                  <div class="thumb d-grid place-items-center text-white fw-bold">NO IMG</div>
                <?php endif; ?>

                <div class="flex-grow-1" style="min-width:260px;">
                  <div class="d-flex align-items-center gap-2 mb-1">
                    <img class="avatar" src="uploads/profile/<?php echo htmlspecialchars($img); ?>?v=<?php echo time(); ?>">
                    <div>
                      <div class="fw-bold">
                        <?php echo htmlspecialchars($p['name']); ?>
                        <span class="muted">@<?php echo htmlspecialchars($p['username']); ?></span>
                      </div>
                      <div class="muted">Post ID: <?php echo $pid; ?> • <?php echo htmlspecialchars($p['created_at']); ?></div>
                    </div>
                  </div>

                  <div class="muted" style="white-space:pre-line;"><?php echo htmlspecialchars($snippet); ?></div>

                  <div class="d-flex flex-wrap gap-2 mt-2">
                    <span class="pill">❤ <?php echo (int)$p['like_count']; ?></span>
                    <span class="pill">💬 <?php echo (int)$p['cmt_count']; ?></span>
                    <span class="pill">🖼️ <?php echo (int)$p['img_count']; ?></span>
                  </div>
                </div>

                <div class="d-flex align-items-center ms-auto">
                  <span class="pill">ดูโพสต์</span>
                </div>
              </div>
            </a>
          <?php endwhile; ?>
        <?php endif; ?>
      </div>

    <?php endif; ?>

  <?php endif; ?>

</div>
</body>
</html>
