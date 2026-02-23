<?php
require_once "db.php";
header("Content-Type: application/json; charset=utf-8");

function javob($arr, $code=200){
  http_response_code($code);
  echo json_encode($arr, JSON_UNESCAPED_UNICODE);
  exit;
}

$api_key = $_GET["api_key"] ?? "";
if ($api_key !== $API_KEY) javob(["ok"=>false,"reason"=>"bad_key"], 403);

$kod = trim($_GET["ishchi_kodi"] ?? "");
if ($kod==="") javob(["ok"=>false,"reason"=>"missing_kod"], 400);

$stmt = mysqli_prepare($link, "SELECT status, device_id, updated_at FROM enroll_queue WHERE ishchi_kodi=? LIMIT 1");
mysqli_stmt_bind_param($stmt, "s", $kod);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($res);

if (!$row) javob(["ok"=>true, "exists"=>false]);

javob(["ok"=>true, "exists"=>true, "status"=>$row["status"], "device_id"=>$row["device_id"], "updated_at"=>$row["updated_at"]]);
