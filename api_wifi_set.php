<?php
header("Content-Type: text/html; charset=utf-8");
require_once __DIR__ . "/db.php";

$api_key = $_POST["api_key"] ?? "";
if ($api_key !== $API_KEY) {
  echo "BAD KEY";
  exit;
}

$ssid = trim($_POST["ssid"] ?? "");
$pass = trim($_POST["pass"] ?? "");
if ($ssid === "" || $pass === "") {
  echo "SSID/PASS bo'sh bo'lmasin";
  exit;
}

mysqli_query($link, "UPDATE wifi_config SET ssid='".mysqli_real_escape_string($link,$ssid)."',
  pass='".mysqli_real_escape_string($link,$pass)."',
  version = version + 1
  ORDER BY id DESC LIMIT 1");

echo "OK ✅ WiFi yangilandi. ESP32 10-20 soniyada yangisini oladi.";
