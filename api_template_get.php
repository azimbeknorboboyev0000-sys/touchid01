<?php
header("Content-Type: application/json; charset=utf-8");
require_once __DIR__ . "/db.php";

$api_key = $_GET["api_key"] ?? "";
if ($api_key !== $API_KEY) {
  echo json_encode(["ok"=>false,"reason"=>"bad_key"], JSON_UNESCAPED_UNICODE);
  exit;
}

$id = intval($_GET["id"] ?? "0");
if ($id <= 0) {
  echo json_encode(["ok"=>false,"reason"=>"bad_id"], JSON_UNESCAPED_UNICODE);
  exit;
}

$stmt = mysqli_prepare($link,
  "SELECT id, ishchi_kodi AS foydalanuvchi_id, template_hex
   FROM fingerprint_template
   WHERE id=? LIMIT 1"
);
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);

$row = mysqli_fetch_assoc($res);
if (!$row) {
  echo json_encode(["ok"=>false,"reason"=>"not_found"], JSON_UNESCAPED_UNICODE);
  exit;
}

echo json_encode(["ok"=>true,"item"=>$row], JSON_UNESCAPED_UNICODE);
