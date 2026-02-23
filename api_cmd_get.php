<?php
header("Content-Type: application/json; charset=utf-8");
require_once "db.php";

$api_key  = $_GET["api_key"] ?? "";
$device_id= $_GET["device_id"] ?? "";

if ($api_key !== $API_KEY) { http_response_code(403); echo json_encode(["ok"=>false,"reason"=>"bad_key"]); exit; }
if ($device_id==="") { http_response_code(400); echo json_encode(["ok"=>false,"reason"=>"missing_device"]); exit; }

$stmt = mysqli_prepare($link, "SELECT sync_templates, sync_version, updated_at FROM device_commands WHERE device_id=? LIMIT 1");
mysqli_stmt_bind_param($stmt, "s", $device_id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($res);

if (!$row) { echo json_encode(["ok"=>false,"reason"=>"not_found"]); exit; }

echo json_encode(["ok"=>true, "device_id"=>$device_id] + $row, JSON_UNESCAPED_UNICODE);
