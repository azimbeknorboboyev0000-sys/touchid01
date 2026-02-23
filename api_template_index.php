<?php
header("Content-Type: application/json; charset=utf-8");
require_once __DIR__ . "/db.php";

$api_key = $_GET["api_key"] ?? "";
if ($api_key !== $API_KEY) {
  echo json_encode(["ok"=>false,"reason"=>"bad_key"], JSON_UNESCAPED_UNICODE);
  exit;
}

$limit = intval($_GET["limit"] ?? "20");
if ($limit <= 0 || $limit > 200) $limit = 20;

$sql = "SELECT id, ishchi_kodi AS foydalanuvchi_id
        FROM fingerprint_template
        ORDER BY id DESC
        LIMIT $limit";


$res = mysqli_query($link, $sql);
if (!$res) {
  echo json_encode(["ok"=>false,"reason"=>"db_error","err"=>mysqli_error($link)], JSON_UNESCAPED_UNICODE);
  exit;
}

$items = [];
while ($row = mysqli_fetch_assoc($res)) $items[] = $row;

echo json_encode(["ok"=>true,"count"=>count($items),"items"=>$items], JSON_UNESCAPED_UNICODE);
