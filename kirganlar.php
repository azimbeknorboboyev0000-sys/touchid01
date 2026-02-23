<?php
header("Content-Type: text/html; charset=utf-8");
require_once __DIR__ . "/db.php";

// Nechta log ko'rsatiladi
$limit = isset($_GET["limit"]) ? intval($_GET["limit"]) : 50;
if ($limit <= 0 || $limit > 500) $limit = 50;

// Hammasini chiqaramiz (IN + OUT)
$sql = "SELECT id, event_time, ishchi_kodi, event_type, device_id, score
        FROM attendance_events
        ORDER BY id DESC
        LIMIT $limit";

$res = mysqli_query($link, $sql);
if (!$res) {
  die("<pre>DB error: " . htmlspecialchars(mysqli_error($link)) . "</pre>");
}
?>
<!doctype html>
<html lang="uz">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Kirish-chiqish loglari</title>
  <meta http-equiv="refresh" content="5"> <!-- 5 sekundda yangilanadi -->
  <style>
    body{font-family:system-ui,Arial; background:#0b1220; color:#e8eefc; margin:0; padding:16px;}
    .box{max-width:1100px; margin:0 auto;}
    .top{display:flex; gap:12px; align-items:center; justify-content:space-between; flex-wrap:wrap;}
    .card{background:#121b2f; border:1px solid #223056; border-radius:14px; padding:14px; margin-top:12px;}
    table{width:100%; border-collapse:collapse; overflow:hidden; border-radius:12px;}
    th,td{padding:10px 10px; border-bottom:1px solid #223056; text-align:left; font-size:14px;}
    th{color:#a8b6e6; font-weight:600; background:#0f1730;}
    .tag{padding:3px 8px; border-radius:999px; font-weight:700; font-size:12px; display:inline-block;}
    .ok{background:#12351f; color:#7dff9f; border:1px solid #1f6b35;}
    .no{background:#3a1515; color:#ff8b8b; border:1px solid #7a2c2c;}
    a{color:#9db7ff; text-decoration:none}
    .muted{color:#9aa7d6}
    .btn{background:#1b2a55; border:1px solid #2b3f7a; padding:8px 10px; border-radius:10px; color:#e8eefc; display:inline-block;}
 .container { max-width: 1100px; margin: 0 auto; padding: 16px; }

.header {
  display: flex;
  align-items: center;
  justify-content: flex-start; /* chap */
}

.btn{
  display: inline-block;
  padding: 10px 14px;
  border-radius: 10px;
  text-decoration: none;
  border: 1px solid #ddd;
}
 </style>
</head>
<body>
  <div class="container">
  <div class="header">
    <a class="btn" href="index.php">← Dashboard</a>
  </div>
</div>
<div class="box">
  <div class="top">
    <h2 style="margin:0">👣 Kirish-chiqish loglari</h2>
    <div class="muted">
      ⏱️ Har 5 sekundda yangilanadi |
      <a class="btn" href="?limit=50">50 ta</a>
      <a class="btn" href="?limit=200">200 ta</a>
      <a class="btn" href="?limit=500">500 ta</a>
    </div>
  </div>

  <div class="card">
    <table>
      <thead>
        <tr>
          <th>#</th>
          <th>Vaqt</th>
          <th>Event</th>
          <th>Ishchi kodi</th>
          <th>Score</th>
          <th>Qurilma</th>
        </tr>
      </thead>
      <tbody>
      <?php while($row = mysqli_fetch_assoc($res)): 
        $turi = strtolower(trim($row["event_type"] ?? ""));
      ?>
        <tr>
          <td><?= (int)$row["id"] ?></td>
          <td><?= htmlspecialchars($row["event_time"] ?? "-") ?></td>
          <td>
            <?php if ($turi === "in"): ?>
              <span class="tag ok">✅ IN</span>
            <?php else: ?>
              <span class="tag no">⛔ <?= htmlspecialchars($row["event_type"] ?? "-") ?></span>
            <?php endif; ?>
          </td>
          <td><b><?= htmlspecialchars($row["ishchi_kodi"] ?? "-") ?></b></td>
          <td><?= htmlspecialchars($row["score"] ?? "-") ?></td>
          <td><?= htmlspecialchars($row["device_id"] ?? "-") ?></td>
        </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>

  <p class="muted" style="margin-top:12px">
    ℹ️ Bu sahifa `attendance_events` jadvalidan IN va OUT eventlarning hammasini chiqaradi.
  </p>
</div>
</body>
</html>
