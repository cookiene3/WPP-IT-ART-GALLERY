<?php
include 'config.php';

/*
ตาราง exhibitions:
id, image_path, title, owner_name, tags (nullable), artist_link (nullable),
created_by (nullable), created_at, is_active
*/

// โฟลเดอร์อัปโหลด (ตามที่คุณใช้)
$UPLOAD_DIR = "uploads/exhibitions/";

// ดึงข้อมูลนิทรรศการที่ active
$q = mysqli_query($conn, "
  SELECT id, image_path, title, owner_name, tags, artist_link, created_at
  FROM exhibitions
  WHERE is_active = 1
  ORDER BY created_at DESC
");

$items = [];
while($row = mysqli_fetch_assoc($q)){
  // normalize tags -> array
  $rawTags = $row['tags'] ?? '';
  $arr = [];
  if($rawTags !== ''){
    $rawTags = str_replace('#',' ', $rawTags);
    $parts = preg_split('/[,|\s]+/u', $rawTags, -1, PREG_SPLIT_NO_EMPTY);
    foreach($parts as $t){
      $t = trim($t);
      if($t !== '') $arr[] = $t;
    }
    $arr = array_values(array_unique($arr));
  }
  $row['tags_arr'] = $arr;
  $items[] = $row;
}

// ล็อคแท็กไว้ตามที่คุยกัน
$LOCKED_TAGS = [
  'สีสันสวยงาม',
  'สมจริง',
  'เลขาคณิต',
  'การ์ตูน',
  'มีความหมาย',
  'ลึกซึ้ง'
];
?>
<!doctype html>
<html lang="th">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>นิทรรศการ | WPP IT Art Gallery</title>

<style>
:root{
  --text:#111827;
  --muted:#6b7280;
  --page-bg:#eef2f7;

  --glass: rgba(255,255,255,.55);
  --surface: rgba(255,255,255,.78);

  --border: rgba(0,0,0,.10);
  --shadow: 0 18px 55px rgba(0,0,0,.14);
  --radius: 22px;

  --chip-bg: rgba(255,255,255,.72);
  --chip-border: rgba(0,0,0,.12);
  --chip-active: #111827;
  --chip-active-text: #fff;

  --backdrop: rgba(0,0,0,.62);
  --link-blue: #1d4ed8;
  --link-blue-hover: #1e40af;
}

*{ box-sizing:border-box; }
body{
  margin:0;
  font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", Arial, sans-serif;
  color: var(--text);
  min-height:100vh;
  overflow-x:hidden;
  background: var(--page-bg);
}

/* Background = รูปที่ hover + transition */
.bg-stage{
  position:fixed;
  inset:0;
  z-index:-2;
  background: radial-gradient(1200px 700px at 20% 10%, #ffffff, var(--page-bg));
}
.bg-stage::before{
  content:"";
  position:absolute;
  inset:0;
  background-image: var(--bg-img, none);
  background-size: cover;
  background-position: center;
  background-repeat:no-repeat;
  filter: blur(10px) saturate(1.05);
  transform: scale(1.08);
  opacity: var(--bg-op, 0);
  transition: opacity 650ms ease;
}
.bg-stage::after{
  content:"";
  position:absolute;
  inset:0;
  background: linear-gradient(180deg, rgba(238,242,247,.74), rgba(238,242,247,.92));
}

.page{
  max-width: 1250px;
  margin: 18px auto 90px;
  padding: 0 14px;
  position:relative;
  z-index:1;
}

.hero{
  border-radius: var(--radius);
  background: var(--glass);
  backdrop-filter: blur(10px);
  border: 1px solid var(--border);
  box-shadow: var(--shadow);
  padding: 18px;
  margin-bottom: 14px;
}
.hero h1{ margin:0; font-size:22px; font-weight:900; }
.hero p{ margin:6px 0 0; color:var(--muted); font-weight:700; line-height:1.4; }

.tools{
  display:flex;
  flex-wrap:wrap;
  gap:10px;
  align-items:center;
  justify-content:space-between;
  margin: 12px 0 10px;
}
.filters{
  display:flex;
  flex-wrap:wrap;
  gap:10px;
  align-items:center;
}

.chip{
  border: 1px solid var(--chip-border);
  background: var(--chip-bg);
  backdrop-filter: blur(10px);
  padding: 10px 14px;
  border-radius: 999px;
  font-weight: 900;
  cursor:pointer;
  user-select:none;
  transition: transform .14s ease, background .18s ease, color .18s ease, border-color .18s ease;
}
.chip:hover{ transform: translateY(-2px) scale(1.01); }
.chip.active{
  background: var(--chip-active);
  color: var(--chip-active-text);
  border-color: rgba(0,0,0,0);
}

.clear-btn{
  border: 1px solid var(--chip-border);
  background: var(--chip-bg);
  backdrop-filter: blur(10px);
  padding: 10px 14px;
  border-radius: 999px;
  font-weight: 900;
  cursor:pointer;
  transition: transform .14s ease, opacity .2s ease;
}
.clear-btn:hover{ transform: translateY(-2px); }
.clear-btn:disabled{ opacity:.45; cursor:not-allowed; }

.result-box{
  border-radius: 18px;
  background: rgba(255,255,255,.78);
  border: 1px solid var(--border);
  box-shadow: var(--shadow);
  padding: 12px 14px;
  display:flex;
  align-items:center;
  justify-content:space-between;
  gap:12px;
  margin-bottom: 12px;
}
.result-box .left{ font-weight: 900; }
.result-box .right{ color: var(--muted); font-weight: 800; }

/* Masonry ให้ “สูงยาว” แบบ Pinterest */
.masonry{
  columns: 4 270px;
  column-gap: 14px;
}
@media (max-width: 1050px){ .masonry{ columns: 3 240px; } }
@media (max-width: 680px){ .masonry{ columns: 2 180px; } }

.card{
  break-inside: avoid;
  margin: 0 0 14px;
  border-radius: 18px;
  overflow:hidden;
  background: rgba(255,255,255,.80);
  backdrop-filter: blur(10px);
  border: 1px solid var(--border);
  box-shadow: var(--shadow);
  cursor:pointer;
  transition: transform .16s ease, box-shadow .16s ease;
}
.card:hover{
  transform: translateY(-3px);
  box-shadow: 0 24px 70px rgba(0,0,0,.18);
}

/* ✅ นิทรรศการให้ “ยาวตามรูป” (ไม่ fix 4:3) */
.thumb{
  width:100%;
  background:#fff;
}
.thumb img{
  width:100%;
  height:auto;
  display:block;
}

.meta{ padding: 12px 12px 14px; }
.meta .title{ margin:0; font-weight:1000; font-size:14px; }
.meta .owner{ margin:6px 0 0; color:var(--muted); font-weight:800; font-size:12px; }
.meta .tagline{
  margin:8px 0 0;
  display:flex; flex-wrap:wrap; gap:6px;
}
.pill{
  font-size: 11px;
  font-weight: 900;
  padding: 6px 10px;
  border-radius: 999px;
  border:1px solid var(--chip-border);
  background: rgba(255,255,255,.72);
}

.back-home{
  position: fixed;
  left: 18px;
  bottom: 18px;
  z-index: 9990;
  width: 56px;
  height: 56px;
  border-radius: 999px;
  border: 1px solid rgba(0,0,0,.10);
  background: rgba(255,255,255,.85);
  backdrop-filter: blur(8px);
  box-shadow: 0 18px 40px rgba(0,0,0,.16);
  display:grid;
  place-items:center;
  font-size: 22px;
  cursor:pointer;
  transition: transform .12s ease;
  text-decoration:none;
  color:#111;
}
.back-home:hover{ transform: translateY(-2px); }

/* Lightbox */
.lightbox{
  position: fixed;
  inset:0;
  z-index: 99999;
  display:none;
}
.lightbox.show{ display:block; }

.lightbox-backdrop{
  position:absolute;
  inset:0;
  background: var(--backdrop);
  backdrop-filter: blur(10px);
}

/* panel */
.lb-panel{
  position:absolute;
  inset: 22px;
  margin:auto;
  max-width: 1200px;
  background: rgba(255,255,255,.95);
  border-radius: 22px;
  border: 1px solid rgba(255,255,255,.25);
  box-shadow: 0 26px 80px rgba(0,0,0,.40);
  display:flex;
  flex-direction:column;
  overflow:hidden;
  animation: pop .20s ease forwards;
}
@keyframes pop{
  from{ transform: translateY(10px) scale(.985); opacity:0; }
  to{ transform: translateY(0) scale(1); opacity:1; }
}

.lb-head{
  display:flex;
  justify-content:space-between;
  align-items:center;
  gap:12px;
  padding: 14px 14px;
  border-bottom: 1px solid rgba(0,0,0,.08);
  background: rgba(255,255,255,.98);
}
.lb-title{ font-weight:1000; margin:0; font-size:16px; }
.lb-owner{ margin:6px 0 0; color:#6b7280; font-weight:900; font-size:12px; }

.lb-close{
  border:none;
  background: rgba(0,0,0,.06);
  width: 44px;
  height: 44px;
  border-radius: 16px;
  cursor:pointer;
  font-weight: 1000;
  font-size:16px;
}
.lb-close:hover{ background: rgba(0,0,0,.10); }

/* ✅ โซนรูป: ไม่มีพื้นดำแล้ว */
.lb-body{
  flex: 1;
  min-height: 0;
  background: rgba(255,255,255,.98);
  display:flex;
  align-items:center;
  justify-content:center;
  overflow: hidden; /* สำคัญสำหรับ pan */
  position: relative;
}

/* ✅ img ซูม/ลาก */
#lbImg{
  max-width: 100%;
  max-height: 100%;
  width: auto;
  height: auto;
  transform-origin: center;
  will-change: transform;
  cursor: grab;
  user-select:none;
  -webkit-user-drag: none;
}
#lbImg.dragging{ cursor: grabbing; }

/* footer ใต้รูป */
.lb-foot{
  padding: 12px 14px 14px;
  background: rgba(255,255,255,.98);
  border-top: 1px solid rgba(0,0,0,.08);
}
.tag-box{
  border:1px solid rgba(0,0,0,.10);
  background: rgba(255,255,255,.86);
  border-radius: 16px;
  padding: 10px 12px;
  margin-bottom: 10px;
}
.lb-tags{
  font-weight: 900;
  color:#6b7280;
  font-size: 12px;
  line-height: 1.5;
}

/* ปุ่มลิงก์ 2 สถานะ */
.lb-link{
  width: 100%;
  font-weight: 1000;
  padding: 12px 14px;
  border-radius: 999px;
  border:1px solid rgba(29,78,216,.25);
  background: rgba(29,78,216,.10);
  color: var(--link-blue);
  text-decoration:none;
  display:inline-flex;
  align-items:center;
  justify-content:center;
  gap:8px;
  cursor:pointer;
}
.lb-link:hover{
  background: rgba(29,78,216,.14);
  color: var(--link-blue-hover);
}
.lb-link.disabled{
  border-color: rgba(0,0,0,.12);
  background: rgba(0,0,0,.06);
  color: rgba(0,0,0,.50);
  pointer-events:none;
  cursor:not-allowed;
}
.lb-note{
  margin-top: 8px;
  font-size: 12px;
  color:#6b7280;
  font-weight: 800;
}

/* hint zoom */
.zoom-hint{
  position:absolute;
  right: 12px;
  bottom: 12px;
  font-size: 12px;
  font-weight: 900;
  color: rgba(17,24,39,.65);
  background: rgba(255,255,255,.85);
  border:1px solid rgba(0,0,0,.10);
  padding: 8px 10px;
  border-radius: 999px;
  user-select:none;
}
</style>
</head>

<body>
<div class="bg-stage" aria-hidden="true"></div>

<div class="page">
  <div class="hero">
    <div>
      <h1>🎉 นิทรรศการผลงาน</h1>
      <p>เลือกตัวกรองได้หลายแบบ • คลิกเพื่อดูเต็ม • พื้นหลังเปลี่ยนตามรูปที่เมาส์ชี้</p>
    </div>
  </div>

  <div class="tools">
    <div class="filters" id="filters">
      <?php foreach($LOCKED_TAGS as $t): ?>
        <div class="chip" data-tag="<?php echo htmlspecialchars($t); ?>">
          <?php echo htmlspecialchars($t); ?>
        </div>
      <?php endforeach; ?>
    </div>
    <button class="clear-btn" id="clearBtn" type="button" disabled>ล้างตัวกรอง</button>
  </div>

  <div class="result-box">
    <div class="left" id="resultText">แสดงทั้งหมด</div>
    <div class="right" id="resultCount"><?php echo count($items); ?> รายการ</div>
  </div>

  <div class="masonry" id="grid">
    <?php foreach($items as $row): ?>
      <?php
        $imgPath = $UPLOAD_DIR . ($row['image_path'] ?? '');
        $title   = $row['title'] ?? '';
        $owner   = $row['owner_name'] ?? '';
        $link    = $row['artist_link'] ?? '';
        $tagsArr = $row['tags_arr'] ?? [];
        $tagsStr = implode(',', $tagsArr);
      ?>
      <div class="card item"
           data-tags="<?php echo htmlspecialchars($tagsStr); ?>"
           data-img="<?php echo htmlspecialchars($imgPath); ?>"
           data-title="<?php echo htmlspecialchars($title); ?>"
           data-owner="<?php echo htmlspecialchars($owner); ?>"
           data-link="<?php echo htmlspecialchars($link); ?>"
           tabindex="0">
        <div class="thumb">
          <img src="<?php echo htmlspecialchars($imgPath); ?>" alt="exhibit" loading="lazy">
        </div>

        <div class="meta">
          <p class="title"><?php echo htmlspecialchars($title); ?></p>
          <p class="owner">โดย <?php echo htmlspecialchars($owner); ?></p>

          <?php if(!empty($tagsArr)): ?>
            <div class="tagline">
              <?php foreach($tagsArr as $tg): ?>
                <span class="pill"><?php echo htmlspecialchars($tg); ?></span>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<a class="back-home" href="home.php" title="กลับหน้า Home">↩️</a>

<!-- Lightbox -->
<div class="lightbox" id="lightbox" aria-hidden="true">
  <div class="lightbox-backdrop" id="lbBackdrop"></div>

  <div class="lb-panel" role="dialog" aria-modal="true" aria-label="preview" id="lbPanel">
    <div class="lb-head">
      <div>
        <p class="lb-title" id="lbTitle">ผลงาน</p>
        <p class="lb-owner" id="lbOwner">โดย -</p>
      </div>
      <button class="lb-close" id="lbClose" type="button" aria-label="close">✕</button>
    </div>

    <div class="lb-body" id="lbBody">
      <img id="lbImg" src="" alt="preview">
      <div class="zoom-hint">🖱️ ซูมล้อเมาส์ • ลากเพื่อเลื่อน • ดับเบิลคลิกรีเซ็ต</div>
    </div>

    <!-- ✅ แท็ก + ปุ่ม อยู่ใต้รูป -->
    <div class="lb-foot">
      <div class="tag-box">
        <div class="lb-tags" id="lbTags"></div>
      </div>

      <a class="lb-link" href="#" id="lbLink" target="_blank" rel="noopener">
        🔗 ช่องทางเจ้าของผลงาน
      </a>
      <div class="lb-note" id="lbNote"></div>
    </div>
  </div>
</div>

<script>
/* ===============================
   Filter (OR)
================================ */
const chips = Array.from(document.querySelectorAll('.chip'));
const clearBtn = document.getElementById('clearBtn');
const items = Array.from(document.querySelectorAll('.item'));
const resultText = document.getElementById('resultText');
const resultCount = document.getElementById('resultCount');
let activeTags = new Set();

function applyFilter(){
  const tags = Array.from(activeTags);
  let shown = 0;

  items.forEach(card=>{
    const cardTags = (card.dataset.tags || '').split(',').map(x=>x.trim()).filter(Boolean);
    let ok = true;
    if(tags.length){
      ok = tags.some(t => cardTags.includes(t));
    }
    card.style.display = ok ? '' : 'none';
    if(ok) shown++;
  });

  clearBtn.disabled = (activeTags.size === 0);
  resultText.textContent = (activeTags.size === 0)
    ? 'แสดงทั้งหมด'
    : 'ผลลัพธ์จากตัวกรอง: ' + Array.from(activeTags).join(', ');
  resultCount.textContent = shown + ' รายการ';
}
chips.forEach(chip=>{
  chip.addEventListener('click', ()=>{
    const t = (chip.dataset.tag || '').trim();
    if(!t) return;
    if(activeTags.has(t)){
      activeTags.delete(t);
      chip.classList.remove('active');
    }else{
      activeTags.add(t);
      chip.classList.add('active');
    }
    applyFilter();
  });
});
clearBtn.addEventListener('click', ()=>{
  activeTags.clear();
  chips.forEach(c=>c.classList.remove('active'));
  applyFilter();
});

/* ===============================
   Background = hovered image
================================ */
let hoverTimer = null;
function setBGImage(url){
  if(!url) return;
  document.documentElement.style.setProperty('--bg-img', `url("${url}")`);
  document.documentElement.style.setProperty('--bg-op', `1`);
}
items.forEach(card=>{
  const img = card.querySelector('img');
  card.addEventListener('mouseenter', ()=>{
    if(hoverTimer) clearTimeout(hoverTimer);
    hoverTimer = setTimeout(()=>{
      const src = img?.getAttribute('src') || '';
      setBGImage(src);
    }, 70);
  });
});

/* ===============================
   Lightbox + Zoom/Pan
================================ */
const lb = document.getElementById('lightbox');
const lbBackdrop = document.getElementById('lbBackdrop');
const lbClose = document.getElementById('lbClose');
const lbPanel = document.getElementById('lbPanel');

const lbImg = document.getElementById('lbImg');
const lbBody = document.getElementById('lbBody');
const lbTitle = document.getElementById('lbTitle');
const lbOwner = document.getElementById('lbOwner');
const lbTags = document.getElementById('lbTags');

const lbLink = document.getElementById('lbLink');
const lbNote = document.getElementById('lbNote');

let scale = 1;
let tx = 0;
let ty = 0;
let dragging = false;
let startX = 0;
let startY = 0;

function clamp(v, min, max){ return Math.max(min, Math.min(max, v)); }

function applyTransform(){
  lbImg.style.transform = `translate(${tx}px, ${ty}px) scale(${scale})`;
}

function resetTransform(){
  scale = 1;
  tx = 0;
  ty = 0;
  applyTransform();
}

function openLightbox(card){
  const img = (card.dataset.img || '').trim();
  const title = (card.dataset.title || 'ผลงาน').trim();
  const owner = (card.dataset.owner || '-').trim();
  const link = (card.dataset.link || '').trim();
  const tags = (card.dataset.tags || '').split(',').map(x=>x.trim()).filter(Boolean);

  if(!img){
    alert('ไม่พบไฟล์รูปภาพ (image_path ว่าง หรือพาธผิด)');
    return;
  }

  lbImg.src = img;
  lbTitle.textContent = title || 'ผลงาน';
  lbOwner.textContent = 'โดย ' + (owner || '-');
  lbTags.textContent = tags.length ? ('แท็ก: ' + tags.join(' • ')) : 'แท็ก: -';

  // ปุ่มลิงก์ 2 แบบ
  if(link){
    lbLink.classList.remove('disabled');
    lbLink.textContent = '🔗 ช่องทางเจ้าของผลงาน';
    lbLink.href = link;
    lbLink.setAttribute('target','_blank');
    lbNote.textContent = '';
  }else{
    lbLink.classList.add('disabled');
    lbLink.textContent = '🚫 ไม่มีช่องทางเจ้าของผลงาน';
    lbLink.removeAttribute('href');
    lbLink.removeAttribute('target');
    lbNote.textContent = '';
  }

  resetTransform();
  lb.classList.add('show');
  lb.setAttribute('aria-hidden','false');

  setBGImage(img);
}

function closeLightbox(){
  lb.classList.remove('show');
  lb.setAttribute('aria-hidden','true');
  lbImg.removeAttribute('src');
  resetTransform();
}

lbBackdrop.addEventListener('click', closeLightbox);
lbClose.addEventListener('click', closeLightbox);
lbPanel.addEventListener('click', (e)=> e.stopPropagation());

document.addEventListener('keydown', (e)=>{
  if(e.key === 'Escape' && lb.classList.contains('show')) closeLightbox();
});

/* zoom wheel */
lbBody.addEventListener('wheel', (e)=>{
  if(!lb.classList.contains('show')) return;
  e.preventDefault();

  const delta = -e.deltaY;
  const step = delta > 0 ? 0.12 : -0.12;
  const next = clamp(scale + step, 1, 4);

  // ซูมแบบอยู่กลาง
  scale = next;
  applyTransform();
}, { passive:false });

/* drag pan */
lbImg.addEventListener('mousedown', (e)=>{
  if(!lb.classList.contains('show')) return;
  dragging = true;
  lbImg.classList.add('dragging');
  startX = e.clientX - tx;
  startY = e.clientY - ty;
});

window.addEventListener('mousemove', (e)=>{
  if(!dragging) return;
  tx = e.clientX - startX;
  ty = e.clientY - startY;
  applyTransform();
});

window.addEventListener('mouseup', ()=>{
  dragging = false;
  lbImg.classList.remove('dragging');
});

/* double click reset */
lbImg.addEventListener('dblclick', (e)=>{
  if(!lb.classList.contains('show')) return;
  e.preventDefault();
  resetTransform();
});

/* open */
items.forEach(card=>{
  card.addEventListener('click', ()=> openLightbox(card));
  card.addEventListener('keydown', (e)=>{
    if(e.key === 'Enter' || e.key === ' ') {
      e.preventDefault();
      openLightbox(card);
    }
  });
});

// init
applyFilter();
</script>

</body>
</html>

