<?php
require_once "db.php";
header("Content-Type: application/json; charset=utf-8");

function javob($arr, $code=200){
  http_response_code($code);
  echo json_encode($arr, JSON_UNESCAPED_UNICODE);
  exit;
}

$raw = file_get_contents("php://input");
$data = json_decode($raw, true);

$api_key = $data["api_key"] ?? "";
if ($api_key !== $API_KEY) javob(["ok"=>false,"reason"=>"bad_key"], 403);

$ishchi_kodi = trim($data["ishchi_kodi"] ?? "");
if ($ishchi_kodi === "") javob(["ok"=>false,"reason"=>"missing_ishchi_kodi"], 400);

$stmt = mysqli_prepare($link,
  "INSERT INTO enroll_queue(ishchi_kodi, status, updated_at)
   VALUES(?, 'pending', NOW())"
);
mysqli_stmt_bind_param($stmt, "s", $ishchi_kodi);

if (!mysqli_stmt_execute($stmt)) {
  javob(["ok"=>false,"reason"=>"insert_fail","err"=>mysqli_stmt_error($stmt)], 500);
}

javob(["ok"=>true, "ishchi_kodi"=>$ishchi_kodi]);
