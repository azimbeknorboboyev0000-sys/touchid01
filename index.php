<?php
require_once "db.php";
date_default_timezone_set("Asia/Tashkent");

// --- Tezkor statistikalar (jadval bo'lmasa ham sahifa ochilib ketsin) ---
function sonOlish($link, $sql) {
  $res = @mysqli_query($link, $sql);
  if (!$res) return 0;
  $row = mysqli_fetch_row($res);
  return (int)($row[0] ?? 0);
}

$son_xodim = sonOlish($link, "SELECT COUNT(*) FROM xodimlar");
$son_faol  = sonOlish($link, "SELECT COUNT(*) FROM xodimlar WHERE faol=1");
$son_tpl   = sonOlish($link, "SELECT COUNT(*) FROM fingerprint_template");

// logs jadvali bo'lsa bugungi loglar
$bugun = date("Y-m-d");
$son_bugun_log = sonOlish($link, "SELECT COUNT(*) FROM logs WHERE DATE(created_at)='$bugun'");

$host = $_SERVER["HTTP_HOST"] ?? "localhost";
$now  = date("Y-m-d H:i:s");
?>
<!DOCTYPE html>
<html lang="uz">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dashboard | Fingerprint System</title>
  <style>
    :root{
      --bg:#0b1220;
      --card:#111b2e;
      --muted:#98a2b3;
      --text:#e6e8ee;
      --pri:#4f8cff;
      --ok:#22c55e;
      --bad:#ef4444;
      --warn:#f59e0b;
      --border:rgba(255,255,255,.08);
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
    .brand{
      display:flex; align-items:center; gap:10px;
      font-weight:700; letter-spacing:.2px;
    }
    .pill{
      font-size:12px; color:var(--muted);
      border:1px solid var(--border); padding:6px 10px; border-radius:999px;
    }
    .grid{
      margin-top:16px;
      display:grid; grid-template-columns: repeat(12, 1fr); gap:14px;
    }
    .card{
      border:1px solid var(--border);
      background:rgba(17,27,46,.72);
      border-radius:16px;
      padding:14px;
      backdrop-filter: blur(8px);
      box-shadow: 0 10px 30px rgba(0,0,0,.25);
    }
    .stat{display:flex; align-items:flex-start; justify-content:space-between; gap:12px}
    .stat h3{margin:0; font-size:13px; color:var(--muted); font-weight:600}
    .stat .num{font-size:28px; margin-top:6px; font-weight:800}
    .tag{font-size:12px; padding:6px 10px; border-radius:999px; border:1px solid var(--border); color:var(--muted)}
    .ok{color:var(--ok)}
    .bad{color:var(--bad)}
    .warn{color:var(--warn)}
    .actions{
      display:grid; grid-template-columns: repeat(2, 1fr); gap:12px;
    }
    .btn{
      display:flex; gap:10px; align-items:center;
      padding:12px 12px;
      border-radius:14px;
      border:1px solid var(--border);
      background: linear-gradient(180deg, rgba(79,140,255,.18), rgba(17,27,46,.6));
      transition: transform .08s ease, border-color .2s ease;
    }
    .btn:hover{transform: translateY(-1px); border-color: rgba(79,140,255,.35)}
    .btn small{display:block; color:var(--muted); margin-top:2px; font-size:12px}
    .icon{
      width:38px; height:38px; border-radius:12px;
      display:grid; place-items:center;
      border:1px solid var(--border);
      background: rgba(0,0,0,.18);
      font-size:18px;
    }
    .span-4{grid-column: span 4}
    .span-6{grid-column: span 6}
    .span-8{grid-column: span 8}
    .span-12{grid-column: span 12}

    @media (max-width: 860px){
      .span-4,.span-6,.span-8{grid-column: span 12}
      .actions{grid-template-columns: 1fr}
    }
  </style>
</head>
<body>
  <div class="wrap">

    <div class="topbar">
      <div class="brand">
        <span style="font-size:20px">🧠</span>
        <div>
          <div>Fingerprint Dashboard</div>
          <div class="pill">Host: <?= htmlspecialchars($host) ?> - Time: <?= htmlspecialchars($now) ?></div>
        </div>
      </div>

      <div class="pill">Status: <span class="ok">ONLINE</span> ✅</div>
    </div>

    <div class="grid">
      <div class="card span-4">
        <div class="stat">
          <div>
            <h3>👥 Xodimlar (jami)</h3>
            <div class="num"><?= $son_xodim ?></div>
          </div>
          <div class="tag">DB</div>
        </div>
      </div>
      <a class="btn" href="ishdaxodimlar.php">
       <div class="card span-4">
            <div class="stat">
               <div>
             <h3>🟢 Faol xodimlar</h3>
            <div class="num"><?= $son_faol ?></div>
             </div>
             <div class="tag ok">ACTIVE</div>
            </div>
            </div>
               </a>
      <div class="card span-4">
        <div class="stat">
          <div>
            <h3>🖐️ Template (jami)</h3>
            <div class="num"><?= $son_tpl ?></div>
          </div>
          <div class="tag">R307</div>
        </div>
      </div>
<a class="btn" href="index.php">Chiqish</a>
      <div class="card span-12">
        <div class="stat" style="align-items:center">
          <div>
            <h3>🧾 Bugungi loglar (keldi-ketti / granted-denied)</h3>
            <div class="num"><?= $son_bugun_log ?></div>
          </div>
          <div class="tag">today</div>
        </div>
      </div>

      <div class="card span-8">
        <h3 style="margin:0 0 10px 0; color:var(--muted); font-weight:700">⚡ Tezkor amallar</h3>

        <div class="actions">
          <a class="btn" href="ishchilar.php">
            <div class="icon">👥</div>
            <div>
              <div style="font-weight:800">Xodimlar ro‘yxati</div>
              <small>Ko‘rish, tahrirlash, tafsilot</small>
            </div>
          </a>

          <a class="btn" href="xodim_qoshish.php">
            <div class="icon">➕</div>
            <div>
              <div style="font-weight:800">Yangi xodim qo‘shish</div>
              <small>E001 tanlash + enroll sahifaga o‘tish</small>
            </div>
          </a>

          <a class="btn" href="templates_admin.php">
            <div class="icon">🖐️</div>
            <div>
              <div style="font-weight:800">Enroll (barmoq yuborish)</div>
              <small>Server navbat -> ESP32 enroll qiladi</small>
            </div>
          </a>

          <a class="btn" href="kirganlar.php">
            <div class="icon">🧾</div>
            <div>
              <div style="font-weight:800">Loglar</div>
              <small>Kim keldi, qachon, status</small>
            </div>
          </a>

          <a class="btn" href="wifi_admin.php">
            <div class="icon">📶</div>
            <div>
              <div style="font-weight:800">WiFi sozlamalari</div>
              <small>SSID/Password yangilash</small>
            </div>
          </a>

          <a class="btn" href="system_status.php">
            <div class="icon">🛠️</div>
            <div>
              <div style="font-weight:800">Tizim holati</div>
              <small>API ping, qurilmalar, port 80</small>
            </div>
          </a>
        </div>
      </div>

      <div class="card span-4">
        <h3 style="margin:0 0 10px 0; color:var(--muted); font-weight:700">🧭 Esdan chiqmasin</h3>
        <div class="pill" style="margin-bottom:10px">- ESP32 ENROLL doim serverni so‘raydi (poll)</div>
        <div class="pill" style="margin-bottom:10px">- WiFi o‘zgarsa ESP32 30s da yangilaydi</div>
        <div class="pill">- Template saqlansa enroll_queue -> done bo‘ladi</div>
      </div>

    </div>

  </div>
</body>
</html>
