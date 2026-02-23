<?php
require_once "db.php";
date_default_timezone_set("Asia/Tashkent");

function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, "UTF-8"); }

$msg = "";
$err = "";

// Hozirgi sozlamani o'qish
$cur = ["ssid"=>"", "pass"=>"", "version"=>0, "updated_at"=>""];
$r = @mysqli_query($link, "SELECT ssid, pass, version, updated_at FROM wifi_settings WHERE id=1 LIMIT 1");
if ($r) {
  $row = mysqli_fetch_assoc($r);
  if ($row) $cur = $row;
}

// POST bo'lsa saqlash
if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $ssid = trim($_POST["ssid"] ?? "");
  $pass = trim($_POST["pass"] ?? "");

  if ($ssid === "" || $pass === "") {
    $err = "SSID va Password bo‘sh bo‘lmasin.";
  } elseif (strlen($ssid) > 64 || strlen($pass) > 64) {
    $err = "SSID/Password juda uzun (max 64).";
  } else {
    // version++ qilish
    $now = date("Y-m-d H:i:s");

    // Agar id=1 yo'q bo'lsa insert, bo'lsa update
    $exists = @mysqli_query($link, "SELECT id FROM wifi_settings WHERE id=1");
    $has = ($exists && mysqli_fetch_assoc($exists));

    if ($has) {
      $stmt = mysqli_prepare($link, "UPDATE wifi_settings SET ssid=?, pass=?, version=version+1, updated_at=? WHERE id=1");
      mysqli_stmt_bind_param($stmt, "sss", $ssid, $pass, $now);
      $ok = mysqli_stmt_execute($stmt);
      $e  = mysqli_stmt_error($stmt);
      mysqli_stmt_close($stmt);
    } else {
      $ver = 1;
      $stmt = mysqli_prepare($link, "INSERT INTO wifi_settings (id, ssid, pass, version, updated_at) VALUES (1,?,?,?,?)");
      mysqli_stmt_bind_param($stmt, "ssis", $ssid, $pass, $ver, $now);
      $ok = mysqli_stmt_execute($stmt);
      $e  = mysqli_stmt_error($stmt);
      mysqli_stmt_close($stmt);
    }

    if (!$ok) {
      $err = "Saqlashda xatolik: " . $e;
    } else {
      $msg = "✅ WiFi yangilandi! ESP32 30 sekund ichida yangisini oladi.";
      // qayta o'qish
      $r2 = @mysqli_query($link, "SELECT ssid, pass, version, updated_at FROM wifi_settings WHERE id=1 LIMIT 1");
      if ($r2) {
        $row2 = mysqli_fetch_assoc($r2);
        if ($row2) $cur = $row2;
      }
    }
  }
}

$host = $_SERVER["HTTP_HOST"] ?? "localhost";
$api_test = "http://".$host."/api_wifi_get.php?api_key=".$API_KEY."&device_id=test";
?>
<!DOCTYPE html>
<html lang="uz">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>WiFi Admin</title>
  <style>
    :root{
      --bg:#0b1220; --card:#111b2e; --muted:#98a2b3; --text:#e6e8ee;
      --pri:#4f8cff; --ok:#22c55e; --bad:#ef4444; --warn:#f59e0b; --border:rgba(255,255,255,.08);
    }
    *{box-sizing:border-box}
    body{
      margin:0; font-family:system-ui, -apple-system, Segoe UI, Roboto, Arial;
      background: radial-gradient(1100px 600px at 20% 0%, rgba(79,140,255,.18), transparent 60%),
                  radial-gradient(900px 500px at 90% 10%, rgba(34,197,94,.12), transparent 55%),
                  var(--bg);
      color:var(--text);
    }
    .wrap{max-width:980px; margin:0 auto; padding:20px}
    a{color:inherit; text-decoration:none}
    .topbar{
      display:flex; align-items:center; justify-content:space-between; gap:12px;
      padding:14px 16px; border:1px solid var(--border); background:rgba(17,27,46,.75);
      border-radius:16px; backdrop-filter: blur(8px);
    }
    .brand{display:flex; gap:10px; align-items:center; font-weight:800}
    .pill{font-size:12px; color:var(--muted); border:1px solid var(--border); padding:6px 10px; border-radius:999px}
    .grid{margin-top:16px; display:grid; grid-template-columns:repeat(12,1fr); gap:14px}
    .card{
      border:1px solid var(--border); background:rgba(17,27,46,.72);
      border-radius:16px; padding:14px; backdrop-filter: blur(8px);
      box-shadow: 0 10px 30px rgba(0,0,0,.25);
    }
    .span-6{grid-column:span 6}
    .span-12{grid-column:span 12}
    @media(max-width:860px){ .span-6{grid-column:span 12} }

    .ok{color:var(--ok)} .bad{color:var(--bad)} .warn{color:var(--warn)}
    label{display:block; margin:10px 0 6px; color:var(--muted); font-weight:700}
    input{
      width:100%; padding:12px 12px; border-radius:12px;
      border:1px solid var(--border); background:rgba(0,0,0,.18); color:var(--text);
      outline:none;
    }
    input:focus{border-color: rgba(79,140,255,.45)}
    .btn{
      display:inline-block; margin-top:12px;
      padding:12px 14px; border-radius:12px; border:1px solid var(--border);
      background: linear-gradient(180deg, rgba(79,140,255,.22), rgba(17,27,46,.6));
      font-weight:800; cursor:pointer;
    }
    .btn2{
      display:inline-block; margin-top:12px; margin-left:8px;
      padding:12px 14px; border-radius:12px; border:1px solid var(--border);
      background: rgba(0,0,0,.18);
      font-weight:700;
    }
    .note{color:var(--muted); font-size:13px; margin-top:8px; line-height:1.4}
    code{
      background:rgba(0,0,0,.25); padding:3px 6px; border-radius:8px; border:1px solid var(--border)
    }
    table{width:100%; border-collapse:collapse; margin-top:8px}
    th,td{padding:10px; border-bottom:1px solid var(--border); font-size:13px; text-align:left}
    th{color:var(--muted); font-weight:800}
    .alert{
      padding:12px; border-radius:14px; border:1px solid var(--border);
      background: rgba(0,0,0,.18);
      margin-top:12px;
    }
  </style>
</head>
<body>
<div class="wrap">

  <div class="topbar">
    <div class="brand">
      <span style="font-size:20px">📶</span>
      <div>
        <div>WiFi Admin Panel</div>
        <div class="pill">Host: <?= h($host) ?> · API: <code>api_wifi_get.php</code></div>
      </div>
    </div>
    <div class="pill"><a href="index.php">⬅️ Dashboard</a></div>
  </div>

  <div class="grid">

    <div class="card span-6">
      <h3 style="margin:0 0 8px 0; color:var(--muted)">⚙️ Yangi WiFi kiritish</h3>

      <?php if($msg): ?>
        <div class="alert ok"><b><?= h($msg) ?></b></div>
      <?php endif; ?>
      <?php if($err): ?>
        <div class="alert bad"><b>❌ <?= h($err) ?></b></div>
      <?php endif; ?>

      <form method="post">
        <label>WiFi SSID (nom)</label>
        <input name="ssid" value="<?= h($cur["ssid"]) ?>" placeholder="Masalan: Redmi 12" required>

        <label>WiFi Password</label>
        <input name="pass" value="<?= h($cur["pass"]) ?>" placeholder="Masalan: 00000000" required>

        <button class="btn" type="submit">✅ Saqlash</button>
        <a class="btn2" href="wifi_admin.php">🔄 Refresh</a>

        <div class="note">
          - Saqlangandan keyin <b>version</b> avtomatik +1 bo‘ladi.<br>
          - ESP32 har 30 sekundda <code>api_wifi_get.php</code> dan olib yangilaydi.
        </div>
      </form>
    </div>

    <div class="card span-6">
      <h3 style="margin:0 0 8px 0; color:var(--muted)">📌 Hozirgi sozlamalar</h3>
      <table>
        <tr><th>SSID</th><td><code><?= h($cur["ssid"]) ?></code></td></tr>
        <tr><th>Password</th><td><code><?= h($cur["pass"]) ?></code></td></tr>
        <tr><th>Version</th><td><b><?= h($cur["version"]) ?></b></td></tr>
        <tr><th>Updated</th><td><code><?= h($cur["updated_at"]) ?></code></td></tr>
      </table>

      <div class="alert">
        <div style="font-weight:800; margin-bottom:6px">🧪 API test:</div>
        <div class="note">
          Brauzerda ochib ko‘ring:<br>
          <code><?= h($api_test) ?></code>
        </div>
      </div>
    </div>

    <div class="card span-12">
      <h3 style="margin:0 0 8px 0; color:var(--muted)">✅ ESP32 tomonda qanday ishlaydi?</h3>
      <div class="note">
        ESP32 doimiy ishlaydi. Har 30 sekundda: <br>
        - <code>api_wifi_get.php?api_key=12345&device_id=esp32_main_01</code> ni chaqiradi<br>
        - agar version o‘zgargan bo‘lsa -> yangi SSID/password ni xotiraga yozadi va WiFi qayta ulanadi.<br><br>
        Siz xohlasangiz, men ESP32 uchun <b>wifiYangilashTekshir()</b> funksiyasini ham to‘liq tayyor qilib beraman.
      </div>
    </div>

  </div>

</div>
</body>
</html>
