<?php
include 'config.php';
if (!isset($_SESSION['user_id'])) { header("Location:index.php"); exit(); }

$user_id = (int)$_SESSION['user_id'];
$contest_id = (int)($_POST['contest_id'] ?? 0);
$caption = trim($_POST['caption'] ?? '');

if($contest_id<=0){
  echo "<script>alert('ข้อมูลไม่ถูกต้อง'); window.history.back();</script>";
  exit();
}

/* ✅ ตรวจว่ากิจกรรม ongoing จริงก่อน */
$today = date('Y-m-d');
$st = $conn->prepare("
SELECT status, start_date, end_date
FROM contests WHERE id=?
");
$st->bind_param("i",$contest_id);
$st->execute();
$contest = $st->get_result()->fetch_assoc();
$st->close();

if(!$contest){
  echo "<script>alert('ไม่พบกิจกรรม'); window.history.back();</script>";
  exit();
}

$ongoing = ($contest['status'] !== 'cancelled'
           && $contest['start_date'] <= $today
           && $contest['end_date'] >= $today);

if(!$ongoing){
  echo "<script>alert('กิจกรรมนี้ไม่อยู่ในสถานะกำลังดำเนินการ จึงไม่สามารถส่งผลงานได้'); window.location.href='contest.php?id=$contest_id';</script>";
  exit();
}

/* หา submission เดิม */
$stmt = $conn->prepare("SELECT id FROM contest_submissions WHERE contest_id=? AND user_id=?");
$stmt->bind_param("ii",$contest_id,$user_id);
$stmt->execute();
$old = $stmt->get_result()->fetch_assoc();
$stmt->close();

mysqli_begin_transaction($conn);

try {
  if($old){
    $sid = (int)$old['id'];
    $up = $conn->prepare("UPDATE contest_submissions SET caption=? WHERE id=? AND user_id=?");
    $up->bind_param("sii",$caption,$sid,$user_id);
    $up->execute();
    $up->close();
  } else {
    $ins = $conn->prepare("INSERT INTO contest_submissions (contest_id,user_id,caption) VALUES (?,?,?)");
    $ins->bind_param("iis",$contest_id,$user_id,$caption);
    $ins->execute();
    $sid = $ins->insert_id;
    $ins->close();
  }

  $hasNew = !empty($_FILES['images']['name'][0]);

  if($hasNew){
    $oldImgs = mysqli_query($conn,"SELECT image_path FROM contest_submission_images WHERE submission_id=$sid");
    while($r=mysqli_fetch_assoc($oldImgs)){
      $p = "uploads/contests/".$r['image_path'];
      if(file_exists($p)) @unlink($p);
    }
    mysqli_query($conn,"DELETE FROM contest_submission_images WHERE submission_id=$sid");

    if(!is_dir("uploads/contests")) mkdir("uploads/contests",0777,true);

    $allowed = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
    $maxEach = 5 * 4000 * 4000;
    $maxCount = 8;

    $count = count($_FILES['images']['name']);
    if($count > $maxCount) throw new Exception("อัปโหลดได้สูงสุด $maxCount รูป");

    for($i=0;$i<$count;$i++){
      if($_FILES['images']['error'][$i] !== UPLOAD_ERR_OK) continue;
      if($_FILES['images']['size'][$i] > $maxEach) throw new Exception("ไฟล์ใหญ่เกิน");

      $tmp = $_FILES['images']['tmp_name'][$i];
      $mime = mime_content_type($tmp);
      if(!isset($allowed[$mime])) throw new Exception("รองรับเฉพาะ JPG/PNG/WEBP");

      $ext = $allowed[$mime];

      if(!is_dir("uploads/contests/".$contest_id)) mkdir("uploads/contests/".$contest_id,0777,true);

      $newName = $contest_id."/".$sid."_".time()."_".bin2hex(random_bytes(4)).".".$ext;
      $target = "uploads/contests/".$newName;

      if(!move_uploaded_file($tmp,$target)) throw new Exception("อัปโหลดรูปไม่สำเร็จ");

      $pi = $conn->prepare("INSERT INTO contest_submission_images (submission_id,image_path) VALUES (?,?)");
      $pi->bind_param("is",$sid,$newName);
      $pi->execute();
      $pi->close();
    }
  }

  mysqli_commit($conn);
  header("Location: contest.php?id=".$contest_id);
  exit();

} catch(Exception $e){
  mysqli_rollback($conn);
  echo "<script>alert('".$e->getMessage()."'); window.history.back();</script>";
  exit();
}
