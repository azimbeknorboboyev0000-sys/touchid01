<?php
header("Content-Type: application/json; charset=utf-8");
require_once __DIR__ . "/db.php";

function javob($arr, $code=200){
  http_response_code($code);
  echo json_encode($arr, JSON_UNESCAPED_UNICODE);
  exit;
}

$raw = file_get_contents("php://input");
if ($raw === false || strlen($raw) == 0) {
  javob(["ok"=>false, "reason"=>"empty_body"], 400);
}

$data = json_decode($raw, true);
if (!$data) {
  javob(["ok"=>false, "reason"=>"bad_json", "raw_len"=>strlen($raw)], 400);
}

if (!isset($data["api_key"]) || $data["api_key"] !== $API_KEY) {
  javob(["ok"=>false, "reason"=>"bad_key"], 403);
}

$device_id    = trim($data["device_id"] ?? "");
$ishchi_kodi  = trim($data["ishchi_kodi"] ?? "");
$template_hex = trim($data["template_hex"] ?? "");

if ($device_id==="" || $ishchi_kodi==="" || $template_hex==="") {
  javob(["ok"=>false, "reason"=>"missing_fields"], 400);
}

// Debug: kelgan uzunlik
$hex_len = strlen($template_hex);
$bin = hex2bin($template_hex);
$template_base64 = base64_encode($bin);

$foydalanuvchi_id = $ishchi_kodi;

$stmt = mysqli_prepare($link,
"INSERT INTO fingerprint_template (ishchi_kodi, foydalanuvchi_id, device_id, template_hex, template_base64)
 VALUES (?,?,?,?,?)");

mysqli_stmt_bind_param($stmt, "sssss",
  $ishchi_kodi, $foydalanuvchi_id, $device_id, $template_hex, $template_base64
);
$ok = mysqli_stmt_execute($stmt);

if (!$ok) {
  javob(["ok"=>false, "reason"=>"execute_fail", "err"=>mysqli_stmt_error($stmt)], 500);
}

# ✅ ENROLL QUEUE: done qilib qo'yamiz
$upd = mysqli_prepare($link, "UPDATE enroll_queue
  SET status='done', updated_at=NOW()
  WHERE ishchi_kodi=? AND status IN ('pending','in_progress')");
mysqli_stmt_bind_param($upd, "s", $ishchi_kodi);
mysqli_stmt_execute($upd);

$insert_id = mysqli_insert_id($link);
javob(["ok"=>true, "insert_id"=>$insert_id, "hex_len"=>$hex_len]);
