<?php
header("Content-Type: application/json; charset=utf-8");
require_once __DIR__ . "/db.php";

$api_key = $_GET["api_key"] ?? "";
if ($api_key !== $API_KEY) {
  echo json_encode(["ok"=>false,"reason"=>"bad_key"], JSON_UNESCAPED_UNICODE);
  exit;
}

// nechta template qaytarsin (hozircha 50)
$limit = intval($_GET["limit"] ?? "50");
if ($limit <= 0 || $limit > 200) $limit = 50;

$sql = "SELECT id, foydalanuvchi_id, template_hex, created_at
        FROM fingerprint_template
        ORDER BY id DESC
        LIMIT $limit";

$res = mysqli_query($link, $sql);
if (!$res) {
  echo json_encode(["ok"=>false,"reason"=>"db_error","err"=>mysqli_error($link)], JSON_UNESCAPED_UNICODE);
  exit;
}

$rows = [];
while ($row = mysqli_fetch_assoc($res)) {
  $rows[] = $row;
}

echo json_encode(["ok"=>true,"count"=>count($rows),"items"=>$rows], JSON_UNESCAPED_UNICODE);
