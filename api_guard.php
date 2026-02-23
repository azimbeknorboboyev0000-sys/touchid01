<?php
require_once "db.php";
require_once "config_auth.php";

$raw = file_get_contents("php://input");
$data = json_decode($raw, true);
if (!is_array($data)) $data = [];

$login = $data["login"] ?? ($_GET["login"] ?? "");
$parol = $data["parol"] ?? ($_GET["parol"] ?? "");

if ($login !== ADMIN_LOGIN || $parol !== ADMIN_PASS) {
  http_response_code(403);
  header("Content-Type: application/json; charset=utf-8");
  echo json_encode(["ok"=>false,"reason"=>"bad_login"]);
  exit;
}