<?php
#require_once "api_guard.php";
header("Content-Type: application/json; charset=utf-8");
require_once "db.php";

$raw = file_get_contents("php://input");
$data = json_decode($raw, true);

$api_key   = $data["api_key"] ?? "";
$device_id = $data["device_id"] ?? "";
$version   = intval($data["version"] ?? 0);

if ($api_key !== $API_KEY) { http_response_code(403); echo json_encode(["ok"=>false,"reason"=>"bad_key"]); exit; }
if ($device_id==="") { http_response_code(400); echo json_encode(["ok"=>false,"reason"=>"missing_device"]); exit; }

$now = date("Y-m-d H:i:s");
$stmt = mysqli_prepare($link, "UPDATE device_commands SET sync_templates=0, updated_at=? WHERE device_id=?");
mysqli_stmt_bind_param($stmt, "ss", $now, $device_id);
$ok = mysqli_stmt_execute($stmt);

echo json_encode(["ok"=>$ok, "device_id"=>$device_id, "version"=>$version], JSON_UNESCAPED_UNICODE);
