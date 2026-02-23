<?php
// ✅ DB ulanish (OpenServer)
$host   = "localhost";
$db_user= "mysql";
$db_pass= "mysql";
$db_name= "sensor";  // ✅ sizda shu ishlayapti

// ✅ Ulanish
$link = mysqli_connect($host, $db_user, $db_pass, $db_name);

if (!$link) {
  http_response_code(500);
  die("DB xatolik: " . mysqli_connect_error());
}
date_default_timezone_set('Asia/Tashkent');
mysqli_set_charset($link, "utf8mb4");


// ✅ API key (ESP32 bilan aynan bir xil bo'lsin)
$API_KEY = "12345";
?>
