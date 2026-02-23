<?php
if (!isset($_SESSION['user_id'])) return;
$isAdmin = (($_SESSION['role'] ?? '') === 'admin');
?>

<link rel="stylesheet" href="assets/css/bootstrap.min.css">
<link rel="stylesheet" href="assets/css/theme.css">

<style>
.navbar-fancy{
  position: relative;        /* ✅ ไม่ sticky ตามที่คุณสั่งล่าสุด */
  z-index: 6000;
  margin: 12px;
  border-radius: 18px;
  background: var(--surface) !important;
  border: 1px solid var(--border);
  box-shadow: var(--shadow);
}

.navbar-fancy :is(.navbar-brand, .nav-link, .dropdown-toggle){
  color: var(--text) !important;
  font-weight: 900;
}

.brand-icon{
  width: 38px; height: 38px;
  border-radius: 14px;
  display: grid; place-items: center;
  background: var(--pill);
  font-weight: 900;
}

/* toggler */
.navbar-toggler{
  border: 1px solid var(--border);
  border-radius: 14px;
  padding: 8px 10px;
}
.navbar-toggler-icon{
  filter: var(--toggler-filter, none);
}

/* Center Search */
.nav-search{
  max-width: 520px;
  width: 100%;
}
.nav-search .form-control{
  border-radius: 999px;
  background: var(--pill);
  border: 1px solid var(--border);
  color: var(--text);
  font-weight: 900;
}
.nav-search .form-control::placeholder{
  color: var(--muted);
  font-weight: 800;
}
.nav-search .btn{
  border-radius: 999px;
  font-weight: 900;
  border: 1px solid var(--border);
}

/* dropdown theme */
.dropdown-menu{
  border-radius: 16px;
  border: 1px solid var(--border);
  background: var(--surface);
  box-shadow: var(--shadow);
}
.dropdown-item{
  color: var(--text);
  font-weight: 800;
}
.dropdown-item:hover{ background: var(--pill); }
.dropdown-divider{ border-color: var(--border); }

/* theme switch */
.theme-switch{
  display:flex; align-items:center; gap:10px;
  padding: 6px 10px;
  border-radius: 999px;
  background: var(--pill);
  border: 1px solid var(--border);
  cursor: pointer;
}
.theme-label{ font-size: 12px; font-weight: 900; color: var(--text) !important; }
.switch{
  width: 46px; height: 24px;
  border-radius: 999px;
  background: rgba(127,127,127,.25);
  position: relative;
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
</style>

<script>
/* ตั้งธีมตั้งแต่เริ่ม (เหมือนทุกหน้า) */
(function(){
  const saved = localStorage.getItem('wpp_theme') || 'light';
  document.documentElement.dataset.theme = saved;
})();
</script>

<nav class="navbar navbar-expand-lg navbar-fancy">
  <div class="container-fluid">

    <a class="navbar-brand d-flex align-items-center gap-2" href="home.php">
      <span class="brand-icon">🎨</span>
      <span class="d-none d-sm-inline">WPP IT Art Gallery</span>
    </a>

    <button class="navbar-toggler" type="button"
            data-bs-toggle="collapse" data-bs-target="#mainNavbar"
            aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse align-items-center" id="mainNavbar">

      <!-- Left menu -->
      <ul class="navbar-nav me-lg-3 mt-3 mt-lg-0">
        <li class="nav-item"><a class="nav-link" href="home.php">หน้าแรก</a></li>
        <li class="nav-item"><a class="nav-link" href="contests.php">กิจกรรม</a></li>
        <li class="nav-item"><a class="nav-link" href="leaderboard.php">จัดอันดับ</a></li>
        <li class="nav-item"><a class="nav-link" href="reward.php">ของรางวัล</a></li>
        <li class="nav-item"><a class="nav-link" href="rule.php">กฎระเบียบ</a></li>
        <!-- ❌ ไม่มีนิทรรศการข้างๆกฏระเบียบแล้ว (ตามที่ขอ) -->
      </ul>

      <!-- Center search -->
      <form class="mx-lg-auto my-3 my-lg-0 nav-search" action="search.php" method="get">
        <div class="input-group">
          <input type="text" name="q" class="form-control"
                 placeholder="ค้นหาโพสต์ / ผู้ใช้งาน / #hashtag..."
                 autocomplete="off">
          <input type="hidden" name="type" value="posts">
          <input type="hidden" name="sort" value="new">
          <button class="btn btn-outline-primary" type="submit">ค้นหา</button>
        </div>
      </form>

      <!-- Right -->
      <ul class="navbar-nav ms-lg-auto align-items-lg-center gap-lg-2">

        <!-- ✅ Admin dropdown โชว์ทุกหน้า ถ้า role=admin -->
        <?php if($isAdmin): ?>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="#"
             role="button" data-bs-toggle="dropdown" aria-expanded="false">
            👑 Admin
          </a>
          <ul class="dropdown-menu dropdown-menu-end">
            <li><a class="dropdown-item" href="admin/contests_manage.php">🛠️ จัดการกิจกรรม</a></li>
            <li><a class="dropdown-item" href="admin/contests_score_list.php">🧮 ให้คะแนนกิจกรรม</a></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="admin/users_manage.php">👥 จัดการผู้ใช้งาน</a></li>
            <li><a class="dropdown-item" href="admin/posts_manage.php">🖼️ จัดการโพสต์</a></li>
            <li><a class="dropdown-item" href="admin/exhibitions_manage.php">🎉 จัดการนิทรรศการ</a></li>
            <li><a class="dropdown-item" href="admin/rewards_manage.php">🎁 จัดการของรางวัล</a></li>
          </ul>
        </li>
        <?php endif; ?>

        <!-- Theme toggle -->
        <li class="nav-item">
          <div class="theme-switch" id="themeToggle" role="button" aria-label="toggle theme">
            <span class="theme-label">ธีม</span>
            <div class="switch"><div class="knob"></div></div>
          </div>
        </li>

        <!-- User dropdown -->
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="#"
             role="button" data-bs-toggle="dropdown" aria-expanded="false">
            <?php echo htmlspecialchars($_SESSION['name']); ?>
          </a>
          <ul class="dropdown-menu dropdown-menu-end">
            <li><a class="dropdown-item" href="profile.php">👤 โปรไฟล์</a></li>
            <li><a class="dropdown-item" href="change_password.php">🔐 เปลี่ยนรหัสผ่าน</a></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item text-danger fw-bold" href="logout.php">🚪 ออกจากระบบ</a></li>
          </ul>
        </li>

      </ul>
    </div>
  </div>
</nav>

<script src="assets/js/bootstrap.bundle.min.js"></script>
<script>
/* theme toggle */
document.getElementById('themeToggle')?.addEventListener('click', () => {
  const cur  = document.documentElement.dataset.theme || 'light';
  const next = (cur === 'dark') ? 'light' : 'dark';
  document.documentElement.dataset.theme = next;
  localStorage.setItem('wpp_theme', next);
});
</script>
