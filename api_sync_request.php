<?php
header("Content-Type: application/json; charset=utf-8");
require_once "db.php";

function javob($arr, $code=200){
  http_response_code($code);
  echo json_encode($arr, JSON_UNESCAPED_UNICODE);
  exit;
}

$api_key  = $_GET["api_key"] ?? "";
$device_id= trim($_GET["device_id"] ?? "");

if ($api_key !== $API_KEY) javob(["ok"=>false,"reason"=>"bad_key"], 403);
if ($device_id==="") javob(["ok"=>false,"reason"=>"missing_device_id"], 400);

// device_commands jadvalida flag qo'yamiz: sync_templates=1
$sql = "INSERT INTO device_commands (device_id, sync_templates, sync_version, updated_at)
        VALUES (?, 1, 1, NOW())
        ON DUPLICATE KEY UPDATE
          sync_templates=1,
          sync_version=sync_version+1,
          updated_at=NOW()";

$stmt = mysqli_prepare($link, $sql);
mysqli_stmt_bind_param($stmt, "s", $device_id);
mysqli_stmt_execute($stmt);

javob(["ok"=>true,"device_id"=>$device_id,"msg"=>"sync_requested"]);
