<?php
// ปุ่มนิทรรศการลอยมุมซ้ายล่าง (ใช้ได้ทั้ง user/admin)
?>
<style>
/* Floating Exhibition Button */
.exhibit-fab{
  position: fixed;
  left: 18px;
  bottom: 18px;
  z-index: 7000; /* สูงกว่าโพสต์/การ์ดทั่วไป แต่ต่ำกว่า modal */
  width: 56px;
  height: 56px;
  border-radius: 999px;
  display: grid;
  place-items: center;
  text-decoration: none;

  background: var(--pill);
  color: var(--text);
  border: 1px solid var(--border);
  box-shadow: var(--shadow);

  transform: translateY(0);
  transition: transform .15s ease, box-shadow .15s ease, filter .15s ease;
  user-select: none;
}
.exhibit-fab:hover{
  transform: translateY(-2px);
  filter: brightness(1.02);
}
.exhibit-fab:active{
  transform: translateY(0);
}
.exhibit-fab .emoji{
  font-size: 22px;
  line-height: 1;
}
.exhibit-fab .tip{
  position: absolute;
  left: 66px;
  bottom: 50%;
  transform: translateY(50%);
  white-space: nowrap;
  padding: 8px 10px;
  border-radius: 999px;
  background: var(--surface);
  border: 1px solid var(--border);
  box-shadow: var(--shadow);
  color: var(--text);
  font-weight: 900;
  font-size: 12px;
  opacity: 0;
  pointer-events: none;
  transition: .15s ease;
}
.exhibit-fab:hover .tip{
  opacity: 1;
}
</style>

<a class="exhibit-fab" href="/PROJECT2/exhibition.php" aria-label="นิทรรศการ">
  <span class="emoji">🎉</span>
  <span class="tip">นิทรรศการ</span>
</a>
