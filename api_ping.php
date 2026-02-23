<?php
header("Content-Type: application/json; charset=utf-8");
require_once __DIR__ . "/db.php";

$raw = file_get_contents("php://input");
$data = json_decode($raw, true);

$api_key  = $data["api_key"]  ?? ($_POST["api_key"]  ?? ($_GET["api_key"]  ?? ""));
$device_id= $data["device_id"]?? ($_POST["device_id"]?? ($_GET["device_id"]?? "unknown"));

if ($api_key !== $API_KEY) {
  http_response_code(401);
  echo json_encode(["ok"=>false,"reason"=>"bad_key"]);
  exit;
}

echo json_encode(["ok"=>true,"msg"=>"pong","device_id"=>$device_id,"time"=>date("Y-m-d H:i:s")]);
