<?php
require_once "db.php";

/* event_type moslash (sizning DB dagi nomlarga moslab o'zgartiring) */
$IN_TURLAR  = ["IN", "KELDI", "ENTER", "CHECKIN", "CHECK_IN"];
$OUT_TURLAR = ["OUT", "KETDI", "EXIT", "CHECKOUT", "CHECK_OUT"];

$inList  = "'" . implode("','", array_map("strtoupper", $IN_TURLAR)) . "'";
$outList = "'" . implode("','", array_map("strtoupper", $OUT_TURLAR)) . "'";

/*
  Logika:
  - last_in  = har bir ishchi_kodi bo'yicha eng oxirgi IN vaqti
  - last_out = har bir ishchi_kodi bo'yicha eng oxirgi OUT vaqti
  - ishda: last_in IS NOT NULL AND (last_out IS NULL OR last_in > last_out)
*/
$sql = "
SELECT 
  x.id,
  x.ishchi_kodi,
  x.ism,
  x.familiya,
  x.lavozim,
  s.last_in AS oxirgi_kirdi,
  ae.device_id,
  ae.score
FROM xodimlar x
JOIN (
  SELECT 
    ishchi_kodi,
    MAX(CASE WHEN UPPER(TRIM(event_type)) IN ($inList)  THEN event_time END) AS last_in,
    MAX(CASE WHEN UPPER(TRIM(event_type)) IN ($outList) THEN event_time END) AS last_out
  FROM attendance_events
  GROUP BY ishchi_kodi
  HAVING last_in IS NOT NULL AND (last_out IS NULL OR last_in > last_out)
) s ON s.ishchi_kodi = x.ishchi_kodi
LEFT JOIN attendance_events ae
  ON ae.ishchi_kodi = s.ishchi_kodi
 AND ae.event_time  = s.last_in
 AND UPPER(TRIM(ae.event_type)) IN ($inList)
ORDER BY s.last_in DESC
";

$res = mysqli_query($link, $sql);
if (!$res) die("SQL xato: " . mysqli_error($link));
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Ishda bo‘lgan xodimlar</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">

  <div class="header">
    
    <a class="btn" href="index.php">← Dashboard</a>
  </div>

  <div class="header">
    <div class="title">
      <h1>✅ Hozir ishda bo‘lgan xodimlar</h1>
      <p>Oxirgi <b>IN</b> vaqti oxirgi <b>OUT</b> dan katta bo‘lganlar</p>
    </div>
    <a class="btn" href="index.php">← Dashboard</a>
  </div>

  <div class="card">
    <div class="section">
      <h2>Ro‘yxat</h2>
      <div class="muted">Jami: <b><?= mysqli_num_rows($res) ?></b> ta</div>
      <div class="hr"></div>

      <table class="table">
        <thead>
          <tr>
            <th>Ishchi kodi</th>
            <th>Ism Familiya</th>
            <th>Lavozim</th>
            <th>Oxirgi kirgan vaqt (IN)</th>
            <th>Device</th>
            <th>Score</th>
            <th>Profil</th>
          </tr>
        </thead>
        <tbody>
          <?php while($r = mysqli_fetch_assoc($res)): ?>
            <tr>
              <td><b><?= htmlspecialchars($r["ishchi_kodi"]) ?></b></td>
              <td><?= htmlspecialchars($r["ism"]." ".$r["familiya"]) ?></td>
              <td><?= htmlspecialchars($r["lavozim"]) ?></td>
              <td><?= htmlspecialchars($r["oxirgi_kirdi"] ?? "-") ?></td>
              <td><?= htmlspecialchars($r["device_id"] ?? "-") ?></td>
              <td><?= htmlspecialchars($r["score"] ?? "-") ?></td>
              <td>
                <a class="btn" href="xodim.php?kod=<?= urlencode($r["ishchi_kodi"]) ?>">Ko‘rish</a>
              </td>
            </tr>
          <?php endwhile; ?>
        </tbody>
      </table>

    </div>
  </div>

</div>
</body>
</html>
