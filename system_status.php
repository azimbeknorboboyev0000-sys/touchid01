<?php
require_once "db.php";
date_default_timezone_set("Asia/Tashkent");

function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, "UTF-8"); }

$now = date("Y-m-d H:i:s");
$host = $_SERVER["HTTP_HOST"] ?? "localhost";
$server_addr = $_SERVER["SERVER_ADDR"] ?? "";
$remote_addr = $_SERVER["REMOTE_ADDR"] ?? "";

// --- DB tekshiruv ---
$db_ok = true;
$db_err = "";
$res = @mysqli_query($link, "SELECT 1");
if (!$res) { $db_ok = false; $db_err = mysqli_error($link); }

// --- Countlar (jadval yo'q bo'lsa 0) ---
function countSafe($link, $sql){
  $r = @mysqli_query($link, $sql);
  if(!$r) return 0;
  $row = mysqli_fetch_row($r);
  return (int)($row[0] ?? 0);
}
$cnt_xodim = countSafe($link, "SELECT COUNT(*) FROM xodimlar");
$cnt_tpl   = countSafe($link, "SELECT COUNT(*) FROM fingerprint_template");
$cnt_log   = countSafe($link, "SELECT COUNT(*) FROM logs");

// --- Oxirgi 8 log ---
$logs = [];
$q = @mysqli_query($link, "SELECT id, device_id, status, info, created_at FROM logs ORDER BY id DESC LIMIT 8");
if($q){
  while($row = mysqli_fetch_assoc($q)) $logs[] = $row;
}

// --- API tekshiruv helper (GET) ---
function urlGetCheck($url, $timeout=3){
  $ch = curl_init($url);
  curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
  curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, $timeout);
  curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
  curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
  $body = curl_exec($ch);
  $err  = curl_error($ch);
  $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
  curl_close($ch);

  return [
    "url" => $url,
    "code" => $code,
    "ok" => ($err=="" && $code==200),
    "err" => $err,
    "body_preview" => $body ? mb_substr($body, 0, 120) : ""
  ];
}

// --- API endpointlar (siznikiga mos) ---
$API_KEY = "12345"; // agar db.php ichida boshqacha bo'lsa, shu yerga ham mos qiling
$base = "http://" . $host;

$checks = [];
// Agar curl bo'lmasa, tekshiruvlar o'chadi
$curl_ok = function_exists("curl_init");

if($curl_ok){
  $checks[] = urlGetCheck($base . "/api_ping.php?api_key=".$API_KEY."&device_id=pc");
  $checks[] = urlGetCheck($base . "/api_template_index.php?api_key=".$API_KEY."&limit=5");
  $checks[] = urlGetCheck($base . "/api_template_get.php?api_key=".$API_KEY."&id=1");
  // Agar sizda enroll navbat API bo'lsa:
  $checks[] = urlGetCheck($base . "/api_enroll_next.php?api_key=".$API_KEY."&device_id=test");
  // WiFi api bo'lsa:
  $checks[] = urlGetCheck($base . "/api_wifi_get.php?api_key=".$API_KEY."&device_id=test");
}

?>
<!DOCTYPE html>
<html lang="uz">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>System Status</title>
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
    a{color:inherit; text-decoration:none}
    .wrap{max-width:1100px; margin:0 auto; padding:20px}
    .topbar{
      display:flex; gap:12px; align-items:center; justify-content:space-between;
      padding:14px 16px; border:1px solid var(--border); background:rgba(17,27,46,.75);
      border-radius:16px; backdrop-filter: blur(8px);
    }
    .brand{display:flex; align-items:center; gap:10px; font-weight:800}
    .pill{font-size:12px; color:var(--muted); border:1px solid var(--border); padding:6px 10px; border-radius:999px}
    .grid{margin-top:16px; display:grid; grid-template-columns:repeat(12,1fr); gap:14px}
    .card{
      border:1px solid var(--border); background:rgba(17,27,46,.72);
      border-radius:16px; padding:14px; backdrop-filter: blur(8px);
      box-shadow: 0 10px 30px rgba(0,0,0,.25);
    }
    .span-4{grid-column:span 4}
    .span-6{grid-column:span 6}
    .span-8{grid-column:span 8}
    .span-12{grid-column:span 12}
    @media(max-width:860px){ .span-4,.span-6,.span-8{grid-column:span 12} }

    .ok{color:var(--ok)} .bad{color:var(--bad)} .warn{color:var(--warn)}
    table{width:100%; border-collapse:collapse; margin-top:8px}
    th,td{padding:10px; border-bottom:1px solid var(--border); font-size:13px; text-align:left; vertical-align:top}
    th{color:var(--muted); font-weight:700}
    code{background:rgba(0,0,0,.25); padding:3px 6px; border-radius:8px; border:1px solid var(--border)}
    .btn{
      display:inline-block; margin-right:8px; margin-top:10px;
      padding:10px 12px; border-radius:12px; border:1px solid var(--border);
      background: linear-gradient(180deg, rgba(79,140,255,.18), rgba(17,27,46,.6));
    }
  </style>
</head>
<body>
<div class="wrap">

  <div class="topbar">
    <div class="brand">
      <span style="font-size:20px">🛠️</span>
      <div>
        <div>System Status</div>
        <div class="pill">Host: <?= h($host) ?> · Time: <?= h($now) ?></div>
      </div>
    </div>
    <div class="pill">
      PHP: <span class="ok"><?= h(PHP_VERSION) ?></span>
      · cURL: <?= $curl_ok ? '<span class="ok">ON</span>' : '<span class="warn">OFF</span>' ?>
    </div>
  </div>

  <div class="grid">

    <div class="card span-6">
      <h3 style="margin:0 0 6px 0; color:var(--muted)">🌐 Tarmoq</h3>
      <table>
        <tr><th>Server IP</th><td><code><?= h($server_addr) ?></code></td></tr>
        <tr><th>Client IP</th><td><code><?= h($remote_addr) ?></code></td></tr>
        <tr><th>Base URL</th><td><code><?= h($base) ?></code></td></tr>
      </table>
      <a class="btn" href="index.php">⬅️ Dashboard</a>
      <a class="btn" href="system_status.php">🔄 Refresh</a>
    </div>

    <div class="card span-6">
      <h3 style="margin:0 0 6px 0; color:var(--muted)">🗄️ Database</h3>
      <div class="<?= $db_ok ? 'ok' : 'bad' ?>" style="font-weight:800; font-size:16px; margin-top:6px">
        <?= $db_ok ? "✅ DB Ulandi" : "❌ DB Xatolik" ?>
      </div>
      <?php if(!$db_ok): ?>
        <div class="bad" style="margin-top:8px; font-size:13px">Err: <?= h($db_err) ?></div>
      <?php endif; ?>

      <table>
        <tr><th>Xodimlar</th><td><b><?= (int)$cnt_xodim ?></b></td></tr>
        <tr><th>Template</th><td><b><?= (int)$cnt_tpl ?></b></td></tr>
        <tr><th>Loglar</th><td><b><?= (int)$cnt_log ?></b></td></tr>
      </table>
    </div>

    <div class="card span-12">
      <h3 style="margin:0 0 6px 0; color:var(--muted)">🔌 API tekshiruvlar</h3>

      <?php if(!$curl_ok): ?>
        <div class="warn" style="margin-top:8px">
          ⚠️ cURL yo‘q. API tekshiruvlar ishlamaydi. PHP’da cURL extension yoqing (OpenServer/XAMPP settings).
        </div>
      <?php else: ?>
        <table>
          <tr>
            <th>Endpoint</th>
            <th>Status</th>
            <th>HTTP</th>
            <th>Preview</th>
          </tr>
          <?php foreach($checks as $c): ?>
            <tr>
              <td><code><?= h($c["url"]) ?></code></td>
              <td class="<?= $c["ok"] ? 'ok' : 'bad' ?>" style="font-weight:800">
                <?= $c["ok"] ? "OK" : "FAIL" ?>
                <?php if($c["err"]): ?><div class="warn" style="font-weight:600; font-size:12px">cURL: <?= h($c["err"]) ?></div><?php endif; ?>
              </td>
              <td><b><?= (int)$c["code"] ?></b></td>
              <td style="color:var(--muted)"><?= h($c["body_preview"]) ?></td>
            </tr>
          <?php endforeach; ?>
        </table>
      <?php endif; ?>
    </div>

    <div class="card span-12">
      <h3 style="margin:0 0 6px 0; color:var(--muted)">🧾 Oxirgi loglar</h3>
      <?php if(count($logs)==0): ?>
        <div class="pill">Loglar yo‘q yoki `logs` jadvali yo‘q.</div>
      <?php else: ?>
        <table>
          <tr>
            <th>ID</th>
            <th>Device</th>
            <th>Status</th>
            <th>Info</th>
            <th>Time</th>
          </tr>
          <?php foreach($logs as $r): ?>
            <tr>
              <td><?= (int)$r["id"] ?></td>
              <td><code><?= h($r["device_id"]) ?></code></td>
              <td class="<?= ($r["status"]=="GRANTED") ? 'ok' : (($r["status"]=="DENIED") ? 'bad' : '') ?>" style="font-weight:800">
                <?= h($r["status"]) ?>
              </td>
              <td style="color:var(--muted)"><?= h($r["info"]) ?></td>
              <td><code><?= h($r["created_at"]) ?></code></td>
            </tr>
          <?php endforeach; ?>
        </table>
      <?php endif; ?>
    </div>

    <div class="card span-12">
      <h3 style="margin:0 0 6px 0; color:var(--muted)">✅ Muammo bo‘lsa tezkor checklist</h3>
      <div class="pill" style="margin-bottom:8px">- Brauzerda <code>api_ping.php?api_key=12345&device_id=pc</code> ochilib <b>ok:true</b> chiqsin</div>
      <div class="pill" style="margin-bottom:8px">- ESP32’da server IP to‘g‘ri bo‘lsin: <code>server_ip</code></div>
      <div class="pill" style="margin-bottom:8px">- Port 80 band bo‘lmasin (Windows): <code>netstat -ano | findstr :80</code></div>
      <div class="pill">- OpenServerda Apache + MySQL RUN bo‘lsin</div>
    </div>

  </div>

</div>
</body>
</html>
