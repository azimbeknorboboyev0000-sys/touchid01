<?php
header("Content-Type: application/json; charset=utf-8");
require_once __DIR__ . "/db.php";

$raw = file_get_contents("php://input");
$data = json_decode($raw, true);

$api_key   = $data["api_key"]   ?? ($_POST["api_key"]   ?? ($_GET["api_key"]   ?? ""));
$device_id = $data["device_id"] ?? ($_POST["device_id"] ?? ($_GET["device_id"] ?? "unknown"));
$status    = $data["status"]    ?? ($_POST["status"]    ?? ($_GET["status"]    ?? ""));
$info      = $data["info"]      ?? ($_POST["info"]      ?? ($_GET["info"]      ?? ""));

if ($api_key !== $API_KEY) {
  http_response_code(401);
  echo json_encode(["ok"=>false,"reason"=>"bad_key"]);
  exit;
}

if ($status === "") $status = "unknown";
if ($info === "") $info = "";

$stmt = mysqli_prepare($link, "INSERT INTO logs(device_id, status, info) VALUES(?,?,?)");
mysqli_stmt_bind_param($stmt, "sss", $device_id, $status, $info);
$ok = mysqli_stmt_execute($stmt);

if (!$ok) {
  http_response_code(500);
  echo json_encode(["ok"=>false,"reason"=>"db_insert_fail","err"=>mysqli_error($link)]);
  exit;
}

echo json_encode(["ok"=>true, "insert_id"=>mysqli_insert_id($link)]);
