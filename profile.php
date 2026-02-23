<?php
include 'config.php';
if (!isset($_SESSION['user_id'])) { header("Location:index.php"); exit(); }
include 'navbar.php';
include 'footer.php';

$user_id = (int)$_SESSION['user_id'];

/* USER */
$user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE id=$user_id"));
if(!$user) die("ไม่พบผู้ใช้");
$profile_img = $user['profile_image'] ?? 'default.png';
if(!file_exists("uploads/profile/".$profile_img)) $profile_img = 'default.png';

/* totals ❤ / 💬 */
$stmt = $conn->prepare("SELECT COUNT(*) c FROM post_likes pl JOIN posts p ON pl.post_id=p.id WHERE p.user_id=?");
$stmt->bind_param("i",$user_id); $stmt->execute();
$likeSum = (int)($stmt->get_result()->fetch_assoc()['c'] ?? 0); $stmt->close();

$stmt = $conn->prepare("SELECT COUNT(*) c FROM comments c JOIN posts p ON c.post_id=p.id WHERE p.user_id=?");
$stmt->bind_param("i",$user_id); $stmt->execute();
$commentSum = (int)($stmt->get_result()->fetch_assoc()['c'] ?? 0); $stmt->close();

/* คะแนนกิจกรรม avg */
$avg = ['line_art'=>0,'creativity'=>0,'relevance'=>0,'color'=>0,'lighting'=>0,'avg_total'=>0,'count'=>0];
$stmt = $conn->prepare("
SELECT
  AVG(cs.line_art) line_art,
  AVG(cs.creativity) creativity,
  AVG(cs.relevance) relevance,
  AVG(cs.color) color,
  AVG(cs.lighting) lighting,
  AVG(cs.total) avg_total,
  COUNT(*) cnt
FROM contest_scores cs
JOIN contest_submissions s ON cs.submission_id=s.id
WHERE s.user_id=?
");
$stmt->bind_param("i",$user_id);
$stmt->execute();
$r = $stmt->get_result()->fetch_assoc();
$stmt->close();
if($r && (int)$r['cnt']>0){
  $avg['line_art']=(float)$r['line_art'];
  $avg['creativity']=(float)$r['creativity'];
  $avg['relevance']=(float)$r['relevance'];
  $avg['color']=(float)$r['color'];
  $avg['lighting']=(float)$r['lighting'];
  $avg['avg_total']=(float)$r['avg_total'];
  $avg['count']=(int)$r['cnt'];
}

/* POSTS (own, include private) */
$sql = "
SELECT
  p.*,
  (SELECT COUNT(*) FROM post_images pi WHERE pi.post_id=p.id) AS img_count,
  (SELECT image_path FROM post_images pi2 WHERE pi2.post_id=p.id ORDER BY pi2.id ASC LIMIT 1) AS first_image,
  (SELECT COUNT(*) FROM comments c WHERE c.post_id=p.id) AS cmt_count,
  (SELECT COUNT(*) FROM post_likes pl WHERE pl.post_id=p.id) AS like_count,
  (SELECT COUNT(*) FROM post_likes pl2 WHERE pl2.post_id=p.id AND pl2.user_id=$user_id) AS liked
FROM posts p
WHERE p.user_id=$user_id
ORDER BY p.is_pinned DESC, p.pinned_at DESC, p.id DESC
";
$posts = mysqli_query($conn,$sql);
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<title>โปรไฟล์</title>
<link rel="stylesheet" href="assets/css/bootstrap.min.css">
<link rel="stylesheet" href="assets/css/theme.css">

<style>
.wrap{max-width:980px;margin:26px auto;padding:0 12px;}
.card-soft{background:var(--surface);border:1px solid var(--border);border-radius:18px;box-shadow:var(--shadow);}
.avatar{width:88px;height:88px;border-radius:50%;object-fit:cover;background:rgba(127,127,127,.12);}

.pill{display:inline-flex;align-items:center;gap:8px;padding:8px 12px;border-radius:999px;border:1px solid var(--border);background:var(--pill);font-weight:900;}
.smalltxt{color:var(--muted);font-weight:800;font-size:12px;}

.post-card{background:var(--surface);border:1px solid var(--border);border-radius:18px;box-shadow:var(--shadow);overflow:visible;margin-bottom:18px;}
.post-head{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 14px;position:relative;z-index:5;}
.settings-btn{border:1px solid var(--border);background:var(--pill);color:var(--text);border-radius:14px;padding:8px 12px;font-weight:900;}
.settings-btn:hover{background:rgba(127,127,127,.14);}

.post-media{
  position:relative;
  width:100%;
  aspect-ratio:2/1;  /* ✅ มาตรฐาน 2:1 */
  background:#000;
  overflow:hidden;
}
.post-media img{width:100%;height:100%;object-fit:contain;display:block;} /* ✅ contain */

.caption-overlay{
  position:absolute;left:0;right:0;top:0;
  padding:12px 14px 18px;color:#fff;
  background:linear-gradient(to bottom, rgba(0,0,0,.72), rgba(0,0,0,0));
  pointer-events:none;
}
.caption-overlay .time{font-size:12px;opacity:.85;font-weight:900;}
.caption-overlay .text{margin-top:6px;font-size:14px;line-height:1.45;white-space:pre-line;}
.more-badge{position:absolute;right:12px;bottom:12px;background:rgba(0,0,0,.65);color:#fff;padding:6px 12px;border-radius:999px;font-weight:900;font-size:13px;}

.post-foot{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 14px;border-top:1px solid var(--border);}
.like-btn{border:1px solid var(--border);background:transparent;color:var(--text);border-radius:14px;padding:8px 12px;font-weight:900;cursor:pointer;}
.like-btn:hover{background:rgba(127,127,127,.12);}
.like-btn.liked{color:#e74c3c;border-color:rgba(231,76,60,.35);}
.view-btn{text-decoration:none;border:1px solid var(--border);border-radius:14px;padding:8px 12px;font-weight:900;color:var(--text);}
.view-btn:hover{background:rgba(127,127,127,.12);}

/* Radar */
.radar-wrap{display:grid;grid-template-columns: 1.1fr .9fr;gap:12px;}
@media (max-width: 900px){.radar-wrap{grid-template-columns:1fr;}}
.radar-stat{border:1px solid var(--border);border-radius:16px;padding:14px;background:rgba(127,127,127,.06);}
:root[data-theme="dark"] .radar-stat{background:rgba(255,255,255,.05);}
.radar-canvas{border:1px solid var(--border);border-radius:16px;padding:12px;background:rgba(127,127,127,.06);height:280px;}
:root[data-theme="dark"] .radar-canvas{background:rgba(255,255,255,.05);}
</style>
</head>

<body>
<div class="wrap">

  <div class="card card-soft p-3 mb-3">
    <div class="d-flex align-items-center gap-3">
      <img class="avatar" src="uploads/profile/<?php echo htmlspecialchars($profile_img); ?>?v=<?php echo time(); ?>">
      <div class="flex-grow-1">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
          <div>
            <h4 class="mb-1 fw-bold"><?php echo htmlspecialchars($user['name']); ?></h4>
            <div class="text-muted fw-bold">@<?php echo htmlspecialchars($user['username']); ?></div>
            <div class="d-flex flex-wrap gap-2 mt-2">
              <span class="pill">❤ รวม <?php echo $likeSum; ?></span>
              <span class="pill">💬 รวม <?php echo $commentSum; ?></span>
              <span class="pill">📊 เฉลี่ย <?php echo number_format($avg['avg_total'], 2); ?>/50</span>
              <span class="pill">✅ มีคะแนนแล้ว <?php echo (int)$avg['count']; ?> กิจกรรม</span>
            </div>
          </div>
          <div class="d-flex gap-2">
            <a href="add_post.php" class="btn btn-primary rounded-4 fw-bold">➕ เพิ่มผลงาน</a>
            <a href="edit_profile.php" class="btn btn-outline-secondary rounded-4 fw-bold">✏️ โปรไฟล์</a>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="card card-soft p-3 mb-4">
    <div class="fw-bold mb-1">📊 คะแนนเฉลี่ยจากกิจกรรม</div>
    <div class="text-muted fw-bold small">หัวข้อละ 0–10 (สีเปลี่ยนตามธีม)</div>

    <div class="radar-wrap mt-2">
      <div class="radar-stat">
        <div class="fw-bold mb-2">ค่าเฉลี่ยรายหัวข้อ</div>
        <div class="row g-2">
          <div class="col-6">ลายเส้น: <b><?php echo number_format($avg['line_art'],2); ?></b>/10</div>
          <div class="col-6">สร้างสรรค์: <b><?php echo number_format($avg['creativity'],2); ?></b>/10</div>
          <div class="col-6">ตรงโจทย์: <b><?php echo number_format($avg['relevance'],2); ?></b>/10</div>
          <div class="col-6">สีสัน: <b><?php echo number_format($avg['color'],2); ?></b>/10</div>
          <div class="col-6">แสงเงา: <b><?php echo number_format($avg['lighting'],2); ?></b>/10</div>
        </div>
        <?php if((int)$avg['count']===0): ?>
          <div class="text-muted fw-bold mt-3">ยังไม่มีคะแนนกิจกรรม</div>
        <?php endif; ?>
      </div>
      <div class="radar-canvas"><canvas id="radarChart"></canvas></div>
    </div>
  </div>

  <?php if(!$posts || mysqli_num_rows($posts)==0): ?>
    <div class="text-center text-muted fw-bold py-5">ยังไม่มีผลงาน 🎨</div>
  <?php else: ?>
    <?php while($p=mysqli_fetch_assoc($posts)): ?>
      <?php
        $pid = (int)$p['id'];
        $first = $p['first_image'] ? ("uploads/posts/".$p['first_image']) : null;
        $imgCount = (int)$p['img_count'];
        $liked = ((int)$p['liked']>0);
      ?>
      <div class="post-card">

        <div class="post-head">
          <div class="d-flex align-items-center gap-2">
            <img src="uploads/profile/<?php echo htmlspecialchars($profile_img); ?>?v=<?php echo time(); ?>"
                 style="width:42px;height:42px;border-radius:50%;object-fit:cover;">
            <div>
              <div class="fw-bold">
                <?php echo htmlspecialchars($user['name']); ?>
                <?php if((int)$p['is_pinned']===1): ?><span class="badge bg-warning text-dark ms-2 rounded-pill">📌 ปักหมุด</span><?php endif; ?>
                <?php if(($p['visibility'] ?? 'public')==='private'): ?><span class="badge bg-secondary ms-2 rounded-pill">🔒 ส่วนตัว</span><?php endif; ?>
              </div>
              <div class="smalltxt"><?php echo htmlspecialchars($p['created_at']); ?></div>
            </div>
          </div>

          <div class="dropdown">
            <button class="settings-btn" data-bs-toggle="dropdown" data-bs-display="static">⚙️ ตั้งค่า</button>
            <ul class="dropdown-menu dropdown-menu-end">
              <li><a class="dropdown-item" href="edit_post.php?id=<?php echo $pid; ?>">✏️ แก้ไขโพสต์</a></li>
              <li><a class="dropdown-item" href="pin_post_action.php?id=<?php echo $pid; ?>">
                <?php echo ((int)$p['is_pinned']===1) ? '📌 ยกเลิกปักหมุด' : '📌 ปักหมุด'; ?>
              </a></li>
            </ul>
          </div>
        </div>

        <a href="view_post.php?id=<?php echo $pid; ?>&back=profile" style="text-decoration:none;">
          <div class="post-media">
            <?php if($first): ?><img src="<?php echo htmlspecialchars($first); ?>"><?php endif; ?>

            <?php if(!empty($p['caption'])): ?>
              <div class="caption-overlay">
                <div class="time"><?php echo htmlspecialchars($p['created_at']); ?></div>
                <div class="text"><?php echo htmlspecialchars($p['caption']); ?></div>
              </div>
            <?php endif; ?>

            <?php if($imgCount>1): ?><div class="more-badge">+<?php echo $imgCount-1; ?></div><?php endif; ?>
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
          <a class="view-btn" href="view_post.php?id=<?php echo $pid; ?>&back=profile">ดูโพสต์</a>
        </div>

      </div>
    <?php endwhile; ?>
  <?php endif; ?>

</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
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

/* radar chart: สีตามธีม + ไม่มีกรอบหลังตัวหนังสือ */
let radarChart = null;
function chartColors(){
  const s = getComputedStyle(document.documentElement);
  return {
    text: (s.getPropertyValue('--text').trim() || '#111'),
    border: (s.getPropertyValue('--border').trim() || '#ddd')
  };
}
function buildRadar(){
  const el = document.getElementById('radarChart');
  if(!el) return;
  const c = chartColors();
  const data = [
    <?php echo json_encode($avg['line_art']); ?>,
    <?php echo json_encode($avg['creativity']); ?>,
    <?php echo json_encode($avg['relevance']); ?>,
    <?php echo json_encode($avg['color']); ?>,
    <?php echo json_encode($avg['lighting']); ?>
  ];
  if(radarChart) radarChart.destroy();
  radarChart = new Chart(el.getContext('2d'), {
    type:'radar',
    data:{
      labels:['ลายเส้น','ความคิดสร้างสรรค์','ตรงโจทย์','สีสัน','แสงเงา'],
      datasets:[{
        label:'ค่าเฉลี่ย (0-10)',
        data,
        borderWidth:2,
        borderColor:c.text,
        backgroundColor:'rgba(127,127,127,0.18)',
        pointBackgroundColor:c.text,
        pointBorderColor:c.text
      }]
    },
    options:{
      responsive:true,
      maintainAspectRatio:false,
      scales:{
        r:{
          min:0,max:10,
          ticks:{stepSize:2,color:c.text},
          grid:{color:c.border},
          angleLines:{color:c.border},
          pointLabels:{
            color:c.text,
            font:{weight:'bold'},
            backdropColor:'rgba(0,0,0,0)',
            backdropPadding:0
          }
        }
      },
      plugins:{legend:{labels:{color:c.text,font:{weight:'bold'}}}}
    }
  });
}
buildRadar();
new MutationObserver(()=>buildRadar()).observe(document.documentElement,{attributes:true,attributeFilter:['data-theme']});
</script>

</body>
</html>
