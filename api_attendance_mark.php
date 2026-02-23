<?php
header("Content-Type: application/json; charset=utf-8");
require_once "db.php";

$raw = file_get_contents("php://input");
$data = json_decode($raw, true);

$api_key   = $data["api_key"] ?? "";
$device_id = $data["device_id"] ?? "unknown";
$ishchi_kodi = trim($data["ishchi_kodi"] ?? "");
$score = intval($data["score"] ?? 0);

if ($api_key !== $API_KEY) { http_response_code(403); echo json_encode(["ok"=>false,"reason"=>"bad_key"]); exit; }
if ($ishchi_kodi==="") { http_response_code(400); echo json_encode(["ok"=>false,"reason"=>"missing_ishchi_kodi"]); exit; }

$now = date("Y-m-d H:i:s");
$today = date("Y-m-d");

$stmt = mysqli_prepare($link,
  "SELECT event_type FROM attendance_events
   WHERE ishchi_kodi=? AND DATE(event_time)=?
   ORDER BY id DESC LIMIT 1"
);
mysqli_stmt_bind_param($stmt, "ss", $ishchi_kodi, $today);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($res);

$next = "in";
if ($row && $row["event_type"] === "in") $next = "out";

$stmt2 = mysqli_prepare($link,
  "INSERT INTO attendance_events (ishchi_kodi, event_type, device_id, score, event_time)
   VALUES (?,?,?,?,?)"
);
mysqli_stmt_bind_param($stmt2, "sssds", $ishchi_kodi, $next, $device_id, $score, $now);
$ok = mysqli_stmt_execute($stmt2);

echo json_encode(["ok"=>$ok, "ishchi_kodi"=>$ishchi_kodi, "event"=>$next, "time"=>$now], JSON_UNESCAPED_UNICODE);
