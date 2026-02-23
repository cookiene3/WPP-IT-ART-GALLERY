<?php
include 'config.php';
if (!isset($_SESSION['user_id'])) { header("Location:index.php"); exit(); }
include 'navbar.php';
include 'footer.php';

$viewer_id = (int)$_SESSION['user_id'];
$post_id = (int)($_GET['id'] ?? 0);
$back = $_GET['back'] ?? 'home'; // home | profile | search
$return = $_GET['return'] ?? ''; // ถ้ามี จะกลับไป url นี้

if($post_id<=0) die("ไม่พบโพสต์");

$backUrl = "home.php";
if($return !== '') $backUrl = $return;
else if($back === 'profile') $backUrl = "profile.php";
else if($back === 'search') $backUrl = "search.php";

/* post + owner */
$post = mysqli_fetch_assoc(mysqli_query($conn,"
SELECT p.*, u.name, u.username, u.profile_image
FROM posts p JOIN users u ON p.user_id=u.id
WHERE p.id=$post_id
LIMIT 1
"));
if(!$post) die("ไม่พบโพสต์");

/* private guard */
if(($post['visibility'] ?? 'public')==='private' && (int)$post['user_id'] !== $viewer_id){
  die("โพสต์นี้เป็นส่วนตัว");
}

$avatar = $post['profile_image'] ?? 'default.png';
if(!file_exists("uploads/profile/".$avatar)) $avatar='default.png';

/* images list */
$imgRows = mysqli_query($conn,"SELECT image_path FROM post_images WHERE post_id=$post_id ORDER BY id ASC");
$imgList = [];
if($imgRows){
  while($r=mysqli_fetch_assoc($imgRows)){
    $imgList[] = "uploads/posts/".$r['image_path'];
  }
}

/* likes */
$lc = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM post_likes WHERE post_id=$post_id"));
$like_count = (int)($lc['c'] ?? 0);
$liked = mysqli_fetch_assoc(mysqli_query($conn,"SELECT id FROM post_likes WHERE post_id=$post_id AND user_id=$viewer_id LIMIT 1")) ? true : false;

/* comments */
$comments = mysqli_query($conn,"
SELECT c.*, u.name, u.profile_image
FROM comments c
JOIN users u ON c.user_id=u.id
WHERE c.post_id=$post_id
ORDER BY c.created_at ASC
");
$cc = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM comments WHERE post_id=$post_id"));
$comment_count = (int)($cc['c'] ?? 0);
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<title>ดูโพสต์ | WPP IT Art Gallery</title>

<link rel="stylesheet" href="assets/css/bootstrap.min.css">
<link rel="stylesheet" href="assets/css/theme.css">

<style>
.wrap{max-width:980px;margin:26px auto;padding:0 12px;}
.card-soft{background:var(--surface);border:1px solid var(--border);border-radius:18px;box-shadow:var(--shadow);}
.avatar{width:44px;height:44px;border-radius:50%;object-fit:cover;background:rgba(127,127,127,.12);}
.cmt-avatar{width:36px;height:36px;border-radius:50%;object-fit:cover;background:rgba(127,127,127,.12);}
.smalltxt{color:var(--muted);font-weight:800;font-size:12px;}

.pill{display:inline-flex;align-items:center;gap:8px;padding:8px 12px;border-radius:999px;border:1px solid var(--border);background:var(--pill);font-weight:900;}

.img-grid{display:grid;grid-template-columns:repeat(2,1fr);gap:10px;}
.img-grid img{
  width:100%;
  aspect-ratio:2/1;       /* ✅ มาตรฐาน 2:1 */
  object-fit:contain;      /* ✅ ไม่ยืด */
  background:#000;
  border-radius:14px;
  border:1px solid var(--border);
  cursor: zoom-in;
  display:block;
}

.like-btn{border:1px solid var(--border);background:transparent;color:var(--text);border-radius:14px;padding:8px 12px;font-weight:900;cursor:pointer;}
.like-btn:hover{background:rgba(127,127,127,.12);}
.like-btn.liked{color:#e74c3c;border-color:rgba(231,76,60,.35);}

.cmt-bubble{background:var(--surface);border:1px solid var(--border);border-radius:16px;padding:10px 12px;}

/* Modal gallery theme */
.modal-content{background:var(--surface)!important;border:1px solid var(--border)!important;}
.modal-title{color:var(--text)!important;font-weight:900;}
.btn-close{filter:invert(0);}
:root[data-theme="dark"] .btn-close{filter:invert(1);}

.gallery-wrap{display:flex;align-items:center;justify-content:center;gap:12px;}
.gallery-img{max-width:100%;max-height:72vh;object-fit:contain;background:#000;border-radius:14px;border:1px solid var(--border);}
.nav-btn{width:44px;height:44px;border-radius:14px;border:1px solid var(--border);background:var(--pill);color:var(--text);font-weight:900;display:grid;place-items:center;cursor:pointer;}
.nav-btn:hover{background:rgba(127,127,127,.16);}
.counter{margin-top:10px;text-align:center;color:var(--muted);font-weight:900;}
</style>
</head>

<body>
<div class="wrap">

  <div class="card card-soft p-3 mb-3">
    <div class="d-flex align-items-center gap-2">
      <img class="avatar" src="uploads/profile/<?php echo htmlspecialchars($avatar); ?>?v=<?php echo time(); ?>">
      <div class="flex-grow-1">
        <div class="fw-bold">
          <a href="user_profile.php?id=<?php echo (int)$post['user_id']; ?>" style="text-decoration:none;color:var(--text);">
            <?php echo htmlspecialchars($post['name']); ?>
          </a>
          <span class="smalltxt">@<?php echo htmlspecialchars($post['username']); ?></span>
        </div>
        <div class="smalltxt">
          <?php echo htmlspecialchars($post['created_at']); ?>
          <?php if(($post['visibility'] ?? 'public')==='private'): ?> • 🔒 ส่วนตัว<?php endif; ?>
        </div>
      </div>
      <a href="<?php echo htmlspecialchars($backUrl); ?>" class="btn btn-outline-secondary rounded-4 fw-bold">← กลับ</a>
    </div>

    <?php if(!empty($post['caption'])): ?>
      <div class="mt-3" style="white-space:pre-line;"><?php echo htmlspecialchars($post['caption']); ?></div>
    <?php endif; ?>

    <div class="d-flex flex-wrap gap-2 mt-3">
      <button class="like-btn <?php echo $liked?'liked':''; ?>" id="likeBtn" onclick="toggleLike()">
        ❤ <span id="likeCount"><?php echo $like_count; ?></span>
      </button>
      <span class="pill">💬 <span id="commentCount"><?php echo $comment_count; ?></span></span>
    </div>
  </div>

  <div class="card card-soft p-3 mb-3">
    <div class="fw-bold mb-2">🖼️ รูปภาพในโพสต์ (กดรูปเพื่อดูชัด ๆ)</div>

    <?php if(count($imgList)===0): ?>
      <div class="text-muted fw-bold">โพสต์นี้ไม่มีรูป</div>
    <?php else: ?>
      <div class="img-grid">
        <?php foreach($imgList as $i=>$src): ?>
          <img class="zoomable" data-index="<?php echo $i; ?>" src="<?php echo htmlspecialchars($src); ?>">
        <?php endforeach; ?>
      </div>
      <script>window.__POST_IMAGES__ = <?php echo json_encode($imgList, JSON_UNESCAPED_SLASHES); ?>;</script>
    <?php endif; ?>
  </div>

  <div class="card card-soft p-3" id="comments">
    <h5 class="mb-3 fw-bold">💬 คอมเมนต์</h5>

    <form class="d-flex gap-2 mb-3" action="add_comment.php" method="post">
      <input type="hidden" name="post_id" value="<?php echo $post_id; ?>">
      <input type="hidden" name="back" value="<?php echo htmlspecialchars($back); ?>">
      <input class="form-control rounded-4" name="content" placeholder="พิมพ์คอมเมนต์..." required>
      <button class="btn btn-primary rounded-4 fw-bold" type="submit">ส่ง</button>
    </form>

    <?php if(!$comments || mysqli_num_rows($comments)==0): ?>
      <div class="text-muted fw-bold">ยังไม่มีคอมเมนต์</div>
    <?php else: ?>
      <div class="d-flex flex-column gap-3">
        <?php while($c=mysqli_fetch_assoc($comments)): ?>
          <?php
            $ci = $c['profile_image'] ?? 'default.png';
            if(!file_exists("uploads/profile/".$ci)) $ci = 'default.png';
          ?>
          <div class="d-flex gap-2">
            <img class="cmt-avatar" src="uploads/profile/<?php echo htmlspecialchars($ci); ?>?v=<?php echo time(); ?>">
            <div class="cmt-bubble flex-grow-1">
              <div class="fw-bold small">
                <?php echo htmlspecialchars($c['name']); ?>
                <span class="text-muted fw-normal ms-2"><?php echo htmlspecialchars($c['created_at']); ?></span>
              </div>
              <div style="white-space:pre-line;"><?php echo htmlspecialchars($c['content']); ?></div>
            </div>
          </div>
        <?php endwhile; ?>
      </div>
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
/* like toggle */
async function toggleLike(){
  const res = await fetch('like_post.php', {
    method:'POST',
    headers:{'Content-Type':'application/x-www-form-urlencoded'},
    body:'post_id=' + encodeURIComponent(<?php echo $post_id; ?>)
  });
  const data = await res.json();
  if(!data.ok){ alert(data.message || 'เกิดข้อผิดพลาด'); return; }
  document.getElementById('likeCount').textContent = data.like_count;
  const btn = document.getElementById('likeBtn');
  if(data.liked) btn.classList.add('liked'); else btn.classList.remove('liked');
}

/* gallery */
const imgs = window.__POST_IMAGES__ || [];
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
    openModalAt(parseInt(img.dataset.index || "0", 10));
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
