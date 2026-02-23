<?php
// ปุ่มนิทรรศการล่างซ้าย: ใช้งานได้ทุกหน้า + ไม่พึ่งพา navbar
// คำนวณ path ของโปรเจกต์แบบอัตโนมัติ (รองรับหน้าใน /admin ด้วย)

$script = $_SERVER['SCRIPT_NAME'] ?? ''; // เช่น /PROJECT2/admin/exhibitions_manage.php

// ถ้าอยู่ใน /admin ให้ตัด /admin/ ออกเพื่อกลับ root ของโปรเจกต์
if (strpos($script, '/admin/') !== false) {
    $root = substr($script, 0, strpos($script, '/admin/'));
} else {
    // ถ้าอยู่หน้า root เช่น /PROJECT2/home.php -> root = /PROJECT2
    $root = rtrim(dirname($script), '/');
}

// กันเคสอยู่ root จริง ๆ
if ($root === '' || $root === '.') $root = '';

$exhibitionUrl = $root . '/exhibition.php';
?>

<style>
.exhibit-fab{
  position: fixed;
  left: 18px;
  bottom: 18px;
  width: 56px;
  height: 56px;
  border-radius: 50%;
  display: grid;
  place-items: center;
  text-decoration: none;
  z-index: 9999;

  /* โทนตามธีม (ถ้ามี theme.css ก็จะได้สีตาม var) */
  background: var(--surface, #ffffff);
  border: 1px solid var(--border, rgba(0,0,0,.15));
  color: var(--text, #111);
  box-shadow: 0 10px 22px rgba(0,0,0,.20);

  transition: transform .18s ease, box-shadow .18s ease;
}
.exhibit-fab:hover{
  transform: translateY(-2px) scale(1.02);
  box-shadow: 0 14px 28px rgba(0,0,0,.26);
}
.exhibit-fab:active{
  transform: translateY(0) scale(.98);
}
.exhibit-fab span{
  font-size: 22px;
  line-height: 1;
}
</style>

<a class="exhibit-fab" href="<?php echo htmlspecialchars($exhibitionUrl); ?>" title="นิทรรศการ">
  <span>🎉</span>
</a>