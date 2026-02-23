<?php
require_once "db.php";

$device_id = "esp32_client_01";
$msg = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  // EN bosildi
  $device_id = "esp32_client_01";
  $url = "http://127.0.0.1/api_sync_request.php?api_key=12345&device_id=" . urlencode($device_id);
  $resp = @file_get_contents($url);

  $msg = "✅ EN bosildi: ESP32 template sync qiladi (yuklanayotganda qizil yonadi).";
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Templates Refresh</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">

  <div class="header">
    <div class="title">
      <h1>🖐️ Template Refresh (EN)</h1>
      <p>Device: <b><?= htmlspecialchars($device_id) ?></b></p>
    </div>
    <a class="btn" href="index.php">← Dashboard</a>
  </div>

  <div class="card">
    <?php if($msg): ?>
      <div class="section">
        <div class="muted" style="color:green; font-weight:700;">
          <?= htmlspecialchars($msg) ?>
        </div>
        <div class="hr"></div>
      </div>
    <?php endif; ?>

    <div class="section">
      <form method="post">
        <button class="btn" type="submit">EN - Templates yuklash</button>
      </form>
      <div class="muted" style="margin-top:10px;">
        Tugmani bossangiz, ESP32 template’larni sync qiladi.
      </div>
    </div>
  </div>

</div>
</body>
</html>
