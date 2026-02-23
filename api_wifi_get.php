<?php
header("Content-Type: application/json; charset=utf-8");
require_once "db.php";

$api_key = $_GET["api_key"] ?? "";
$device_id = $_GET["device_id"] ?? "unknown";

if ($api_key !== $API_KEY) {
  http_response_code(403);
  echo json_encode(["ok"=>false,"reason"=>"bad_key"], JSON_UNESCAPED_UNICODE);
  exit;
}

$res = mysqli_query($link, "SELECT ssid, pass, version, updated_at FROM wifi_settings WHERE id=1 LIMIT 1");
if (!$res) {
  http_response_code(500);
  echo json_encode(["ok"=>false,"reason"=>"db_error","err"=>mysqli_error($link)], JSON_UNESCAPED_UNICODE);
  exit;
}

$row = mysqli_fetch_assoc($res);
if (!$row) {
  http_response_code(404);
  echo json_encode(["ok"=>false,"reason"=>"not_found"], JSON_UNESCAPED_UNICODE);
  exit;
}

echo json_encode([
  "ok"=>true,
  "device_id"=>$device_id,
  "ssid"=>$row["ssid"],
  "pass"=>$row["pass"],
  "version"=>(int)$row["version"],
  "updated_at"=>$row["updated_at"]
], JSON_UNESCAPED_UNICODE);
