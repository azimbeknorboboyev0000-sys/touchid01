<?php
require_once "db.php";
header("Content-Type: application/json; charset=utf-8");

function javob($arr, $code=200){
  http_response_code($code);
  echo json_encode($arr, JSON_UNESCAPED_UNICODE);
  exit;
}

$api_key   = $_GET["api_key"] ?? "";
$device_id = trim($_GET["device_id"] ?? "esp32_enroll_01");
if ($api_key !== $API_KEY) javob(["ok"=>false,"reason"=>"bad_key"], 403);

$res = mysqli_query($link,
  "SELECT id, ishchi_kodi
   FROM enroll_queue
   WHERE status='pending'
   ORDER BY id ASC
   LIMIT 1"
);
$row = $res ? mysqli_fetch_assoc($res) : null;

if (!$row) javob(["ok"=>true, "has_job"=>false]);

$id  = (int)$row["id"];
$kod = $row["ishchi_kodi"];

$stmt = mysqli_prepare($link,
  "UPDATE enroll_queue
   SET status='in_progress', device_id=?, updated_at=NOW()
   WHERE id=?"
);
mysqli_stmt_bind_param($stmt, "si", $device_id, $id);
mysqli_stmt_execute($stmt);

javob(["ok"=>true, "has_job"=>true, "id"=>$id, "ishchi_kodi"=>$kod]);
