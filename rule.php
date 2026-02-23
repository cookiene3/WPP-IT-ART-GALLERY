<?php
include 'config.php';
if (!isset($_SESSION['user_id'])) { header("Location:index.php"); exit(); }
include 'navbar.php'; include 'footer.php';

function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<title>กฎระเบียบ | WPP IT Art Gallery</title>

<link rel="stylesheet" href="assets/css/bootstrap.min.css">
<link rel="stylesheet" href="assets/css/theme.css">

<style>
.wrap{max-width:980px;margin:26px auto;padding:0 12px;}
.card-soft{background:var(--surface);border:1px solid var(--border);border-radius:18px;box-shadow:var(--shadow);}
.smalltxt{color:var(--muted);font-weight:800;font-size:12px;line-height:1.7;}
.pill{display:inline-flex;align-items:center;gap:8px;padding:8px 12px;border-radius:999px;border:1px solid var(--border);background:var(--pill);font-weight:900;color:var(--text);}
.section-title{font-weight:1000;color:var(--text);margin:0;}
.section-sub{color:var(--muted);font-weight:800;margin-top:6px;}

.grid2{display:grid;grid-template-columns:1fr 1fr;gap:12px;}
@media (max-width:900px){.grid2{grid-template-columns:1fr;}}

.rule-list{margin:0;padding-left:18px;}
.rule-list li{margin:8px 0;color:var(--text);font-weight:800;}
.rule-list li b{font-weight:1000;}

.step{
  display:flex; gap:12px; align-items:flex-start;
  padding:12px 14px; border:1px solid var(--border);
  border-radius:16px; background:rgba(127,127,127,.06);
}
:root[data-theme="dark"] .step{background:rgba(255,255,255,.05);}
.step-num{
  width:34px;height:34px;border-radius:12px;
  display:grid;place-items:center;
  background:var(--pill); border:1px solid var(--border);
  font-weight:1000; color:var(--text);
}
.step b{font-weight:1000;}
.links-row{display:flex;flex-wrap:wrap;gap:10px;}
.link-pill{
  display:inline-flex;align-items:center;gap:8px;
  padding:8px 12px;border-radius:999px;
  border:1px solid var(--border); background:var(--pill);
  color:var(--text); text-decoration:none; font-weight:900;
}
.link-pill:hover{background:rgba(127,127,127,.16);}

.icon{width:18px;height:18px;display:inline-block;}
.icon svg{width:18px;height:18px;display:block;}
hr{border-color:var(--border);}
.badge-note{
  border:1px dashed var(--border);
  border-radius:16px;
  padding:12px 14px;
  background:rgba(127,127,127,.05);
}
:root[data-theme="dark"] .badge-note{background:rgba(255,255,255,.04);}
</style>
</head>

<body>

<div class="wrap">

  <!-- Hero -->
  <div class="card card-soft p-4 mb-3">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
      <div>
        <h3 class="section-title">📌 กฎระเบียบ & คู่มือการใช้งาน</h3>
        <div class="section-sub smalltxt">
          เพื่อให้ชุมชน WPP IT Art Gallery น่าอยู่ ปลอดภัย และยุติธรรมต่อทุกคน
        </div>
      </div>
      <div class="d-flex gap-2 flex-wrap">
        <a class="btn btn-outline-secondary rounded-4 fw-bold" href="reward.php">ดูของรางวัล</a>
        <a class="btn btn-primary rounded-4 fw-bold" href="contests.php">ไปหน้ากิจกรรม</a>
      </div>
    </div>

    <div class="d-flex flex-wrap gap-2 mt-3">
      <span class="pill">✅ เคารพกัน</span>
      <span class="pill">🧾 ลิขสิทธิ์สำคัญ</span>
      <span class="pill">🏆 แข่งขันยุติธรรม</span>
      <span class="pill">🔒 ความเป็นส่วนตัว</span>
    </div>
  </div>

  <!-- Quick notice -->
  <div class="badge-note mb-3">
    <div class="fw-bold">สรุปสั้น ๆ</div>
    <div class="smalltxt">
      • ห้ามละเมิดลิขสิทธิ์/คัดลอกผลงาน • ห้ามคุกคาม/ด่าทอ/เหยียดหยาม • โพสต์ต้องเหมาะสม • ผลการแข่งขันตัดสินจากคะแนนแอดมินตามเกณฑ์<br>
      หากฝ่าฝืน อาจถูกลบโพสต์/ตัดสิทธิ์/ระงับการใช้งานตามดุลยพินิจของทีมงาน
    </div>
  </div>

  <!-- How to join contest + How to receive rewards -->
  <div class="grid2 mb-3">

    <div class="card card-soft p-4">
      <h5 class="section-title mb-2">🎯 วิธีการเข้าร่วมกิจกรรม</h5>
      <div class="smalltxt mb-3">ทำตามขั้นตอนนี้เพื่อส่งผลงานเข้าร่วมกิจกรรม</div>

      <div class="d-flex flex-column gap-2">
        <div class="step">
          <div class="step-num">1</div>
          <div>
            <b>ไปที่หน้า “กิจกรรม”</b>
            <div class="smalltxt">เลือกกิจกรรมที่สถานะ “กำลังดำเนินการ” เท่านั้น</div>
          </div>
        </div>

        <div class="step">
          <div class="step-num">2</div>
          <div>
            <b>กดเข้าไปในกิจกรรม</b>
            <div class="smalltxt">ดูหัวข้อ/รายละเอียด/วันหมดเขต และจำนวนผู้ส่ง</div>
          </div>
        </div>

        <div class="step">
          <div class="step-num">3</div>
          <div>
            <b>ส่งผลงาน</b>
            <div class="smalltxt">อัปโหลดรูปได้หลายรูป + เขียนคำอธิบาย (ส่งได้ 1 ครั้งต่อกิจกรรม แต่แก้ไขได้ก่อนหมดเขตตามระบบ)</div>
          </div>
        </div>

        <div class="step">
          <div class="step-num">4</div>
          <div>
            <b>รอแอดมินให้คะแนน</b>
            <div class="smalltxt">คะแนนจะมาจากเกณฑ์ 5 หัวข้อ (หัวข้อละ 0–10 รวม 50 คะแนน)</div>
          </div>
        </div>

        <div class="step">
          <div class="step-num">5</div>
          <div>
            <b>ดูผลคะแนนและสถิติ</b>
            <div class="smalltxt">ดูได้ที่หน้าโปรไฟล์ (ค่าเฉลี่ย/กราฟใยแมงมุม) และหน้า Leaderboard</div>
          </div>
        </div>
      </div>
    </div>

    <div class="card card-soft p-4">
      <h5 class="section-title mb-2">🎁 วิธีการรับของรางวัล</h5>
      <div class="smalltxt mb-3">ระบบจะคัดอันดับตามคะแนนรวมของ “เดือนที่แล้ว” (ตามประกาศ)</div>

      <div class="d-flex flex-column gap-2">
        <div class="step">
          <div class="step-num">1</div>
          <div>
            <b>ดูอันดับที่หน้า Leaderboard</b>
            <div class="smalltxt">เลือกเดือนที่แล้ว แล้วเช็คว่าติดอันดับ 1–10 หรือไม่</div>
          </div>
        </div>

        <div class="step">
          <div class="step-num">2</div>
          <div>
            <b>ไปที่หน้า “ของรางวัล”</b>
            <div class="smalltxt">ดูรายละเอียดของรางวัล (อันดับ 1–3 รางวัลหลัก / 4–10 รางวัลชมเชย)</div>
          </div>
        </div>

        <div class="step">
          <div class="step-num">3</div>
          <div>
            <b>กดยืนยันรับรางวัล</b>
            <div class="smalltxt">กรอก “ชื่อจริง” ผ่านหน้า reward_verify.php (เฉพาะผู้ที่ติด Top10 เดือนที่แล้วเท่านั้นถึงจะเข้าได้)</div>
          </div>
        </div>

        <div class="step">
          <div class="step-num">4</div>
          <div>
            <b>ทักแอดมินเพื่อรับของรางวัล</b>
            <div class="smalltxt">แจ้งชื่อผู้ใช้ + อันดับ + ชื่อจริงที่ยืนยัน และนัดรับ/จัดส่ง</div>
          </div>
        </div>
      </div>

      <hr class="my-3">

      <div class="fw-bold mb-2">📩 ช่องทางติดต่อแอดมิน</div>
      <div class="links-row">
        <a class="link-pill" href="https://line.me" target="_blank" rel="noopener">
          <span class="icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none">
              <path d="M21 11.5c0 4.142-4.03 7.5-9 7.5-1.08 0-2.12-.16-3.08-.46L3 21l1.13-3.37C3.42 16.33 3 14.96 3 13.5 3 9.358 7.03 6 12 6s9 3.358 9 5.5Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
            </svg>
          </span>
          LINE
        </a>
        <a class="link-pill" href="https://facebook.com" target="_blank" rel="noopener">
          <span class="icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none">
              <path d="M14 8h2V5h-2c-2.21 0-4 1.79-4 4v2H8v3h2v7h3v-7h2.5L16 11h-3V9c0-.552.448-1 1-1Z" fill="currentColor"/>
            </svg>
          </span>
          Facebook
        </a>
        <a class="link-pill" href="https://instagram.com" target="_blank" rel="noopener">
          <span class="icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none">
              <path d="M7 2h10a5 5 0 0 1 5 5v10a5 5 0 0 1-5 5H7a5 5 0 0 1-5-5V7a5 5 0 0 1 5-5Z" stroke="currentColor" stroke-width="2"/>
              <path d="M12 16a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z" stroke="currentColor" stroke-width="2"/>
              <path d="M17.5 6.5h.01" stroke="currentColor" stroke-width="3" stroke-linecap="round"/>
            </svg>
          </span>
          Instagram
        </a>
        <a class="link-pill" href="tel:+66000000000">
          <span class="icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none">
              <path d="M6.5 3h3l1 5-2 1c1 3 3 5 6 6l1-2 5 1v3c0 1.1-.9 2-2 2C10.61 19 5 13.39 5 6c0-1.1.9-2 2-2Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
            </svg>
          </span>
          โทร
        </a>
      </div>

      <div class="smalltxt mt-2">
      </div>
    </div>

  </div>

  <!-- Rules content -->
  <div class="grid2 mb-3">

    <div class="card card-soft p-4">
      <h5 class="section-title mb-2">🧾 ลิขสิทธิ์และความเป็นเจ้าของผลงาน</h5>
      <ul class="rule-list mt-3">
        <li><b>ต้องเป็นเจ้าของผลงาน</b> หรือมีสิทธิ์เผยแพร่ (เช่น ได้รับอนุญาต)</li>
        <li><b>ห้ามคัดลอก/ขโมย</b> งานของผู้อื่น แล้วอ้างเป็นของตัวเอง</li>
        <li>ห้ามอัปโหลดงานที่ละเมิดลิขสิทธิ์/ลิขสิทธิ์ตัวละครโดยไม่เหมาะสม (ขึ้นกับกติกาแต่ละกิจกรรม)</li>
        <li>หากมีการร้องเรียน ทีมงานอาจขอหลักฐาน และมีสิทธิ์ลบโพสต์/ตัดสิทธิ์</li>
      </ul>
    </div>

    <div class="card card-soft p-4">
      <h5 class="section-title mb-2">💬 มารยาทในการโพสต์และคอมเมนต์</h5>
      <ul class="rule-list mt-3">
        <li>ติชมได้ แต่ควรเป็น <b>เชิงสร้างสรรค์</b> (บอกสิ่งที่ดี + สิ่งที่ปรับได้)</li>
        <li><b>ห้ามด่าทอ/คุกคาม</b> เหยียดหยาม หรือโจมตีส่วนตัว</li>
        <li>ห้ามสแปม โฆษณา หรือแชร์ลิงก์อันตราย</li>
        <li>ทีมงานอาจลบคอมเมนต์/โพสต์ที่ไม่เหมาะสมโดยไม่ต้องแจ้งล่วงหน้า</li>
      </ul>
    </div>

  </div>

  <div class="grid2 mb-3">
    <div class="card card-soft p-4">
      <h5 class="section-title mb-2">🔒 ความเป็นส่วนตัว และการมองเห็นโพสต์</h5>
      <ul class="rule-list mt-3">
        <li>โพสต์แบบ <b>สาธารณะ</b> จะถูกเห็นในหน้า Home / Preview Art</li>
        <li>โพสต์แบบ <b>ส่วนตัว</b> จะแสดงเฉพาะเจ้าของโพสต์</li>
        <li>ห้ามเปิดเผยข้อมูลส่วนตัวของผู้อื่น เช่น เบอร์โทร/ที่อยู่ โดยไม่ได้รับอนุญาต</li>
      </ul>
    </div>

    <div class="card card-soft p-4">
      <h5 class="section-title mb-2">⚖️ การตัดสิทธิ์ / การดำเนินการโดยทีมงาน</h5>
      <ul class="rule-list mt-3">
        <li>ฝ่าฝืนกฎอาจถูก <b>ลบโพสต์</b> หรือ <b>ตัดสิทธิ์การแข่งขัน</b></li>
        <li>กรณีร้ายแรงอาจถูก <b>ระงับการใช้งาน</b> ชั่วคราว/ถาวร</li>
        <li>การตัดสินของทีมงานถือเป็นที่สุด เพื่อความเป็นธรรมของระบบ</li>
      </ul>
    </div>
  </div>

  <!-- FAQ -->
  <div class="card card-soft p-4 mb-3">
    <h5 class="section-title mb-2">❓ คำถามที่พบบ่อย (FAQ)</h5>
    <div class="grid2 mt-3">
      <div class="badge-note">
        <div class="fw-bold">Q: ส่งผลงานได้กี่ครั้งต่อกิจกรรม?</div>
        <div class="smalltxt">A: ส่งได้ 1 ครั้งต่อกิจกรรม แต่สามารถแก้ไขได้ก่อนหมดเขต (ตามระบบ)</div>
      </div>
      <div class="badge-note">
        <div class="fw-bold">Q: ทำไมฉันส่งกิจกรรมไม่ได้?</div>
        <div class="smalltxt">A: ตรวจสอบว่าสถานะกิจกรรมเป็น “กำลังดำเนินการ” และยังไม่หมดเขต</div>
      </div>
      <div class="badge-note">
        <div class="fw-bold">Q: จะรู้ได้ยังไงว่าได้รางวัล?</div>
        <div class="smalltxt">A: ดูอันดับใน Leaderboard ของ “เดือนที่แล้ว” และเข้าไปยืนยันในหน้า reward_verify.php</div>
      </div>
      <div class="badge-note">
        <div class="fw-bold">Q: โพสต์เป็นส่วนตัวแล้วคนอื่นเห็นไหม?</div>
        <div class="smalltxt">A: ไม่เห็น (ยกเว้นเจ้าของโพสต์)</div>
      </div>
    </div>
  </div>

  <!-- Links -->
  <div class="card card-soft p-3">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
      <div>
        <div class="fw-bold">ไปหน้าที่เกี่ยวข้อง</div>
        <div class="smalltxt">ดูของรางวัล / จัดอันดับ / กิจกรรม</div>
      </div>
      <div class="d-flex gap-2 flex-wrap">
        <a class="btn btn-outline-secondary rounded-4 fw-bold" href="reward.php">ของรางวัล</a>
        <a class="btn btn-outline-secondary rounded-4 fw-bold" href="leaderboard.php">จัดอันดับ</a>
        <a class="btn btn-primary rounded-4 fw-bold" href="contests.php">กิจกรรม</a>
      </div>
    </div>
  </div>

</div>
<?php include 'exhibitions_button.php'; ?>
</body>
</html>
