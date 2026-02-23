<?php
require_once "db.php";

// DEBUG: xatolarni ko'rsatish (ish bitgach o'chirib qo'yasiz)
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$date = $_GET["date"] ?? date("Y-m-d");

// ✅ ENG MUHIM: sizdagi xodimlar jadvali ustunlari mos bo'lishi kerak:
// xodimlar(ishchi_kodi, ism, familiya, lavozim)
// attendance_events(ishchi_kodi, event_type, device_id, score, event_time)

$sql = "
  SELECT
    a.event_time,
    a.ishchi_kodi,
    a.event_type,
    a.score,
    a.device_id,
    x.ism,
    x.familiya,
    x.lavozim
  FROM attendance_events a
  LEFT JOIN xodimlar x ON x.ishchi_kodi = a.ishchi_kodi
  WHERE DATE(a.event_time) = ?
  ORDER BY a.event_time DESC
";

// prepare
$stmt = mysqli_prepare($link, $sql);
if (!$stmt) {
  die("❌ SQL prepare error: " . mysqli_error($link));
}

// bind + execute
mysqli_stmt_bind_param($stmt, "s", $date);
mysqli_stmt_execute($stmt);

// ✅ get_result bo'lmasa fallback qilib ishlatamiz
$res = mysqli_stmt_get_result($stmt);

$rows = [];
if ($res) {
  while ($r = mysqli_fetch_assoc($res)) $rows[] = $r;
} else {
  // Fallback: bind_result
  mysqli_stmt_store_result($stmt);

  mysqli_stmt_bind_result(
    $stmt,
    $event_time, $ishchi_kodi, $event_type, $score, $device_id,
    $ism, $familiya, $lavozim
  );

  while (mysqli_stmt_fetch($stmt)) {
    $rows[] = [
      "event_time" => $event_time,
      "ishchi_kodi" => $ishchi_kodi,
      "event_type" => $event_type,
      "score" => $score,
      "device_id" => $device_id,
      "ism" => $ism,
      "familiya" => $familiya,
      "lavozim" => $lavozim
    ];
  }
}

?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Keldi-Ketti</title>
</head>
<body style="font-family:Arial; padding:20px; background:#f6f7fb">

  <div style="max-width:1100px; margin:auto; background:white; padding:18px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,.08)">
    <h2 style="margin-top:0">🧾 Keldi-Ketti (<?= htmlspecialchars($date) ?>)</h2>

    <form method="get" style="margin-bottom:12px; display:flex; gap:8px; align-items:center">
      <input type="date" name="date" value="<?= htmlspecialchars($date) ?>" style="padding:8px">
      <button style="padding:9px 14px; cursor:pointer">Ko‘rish</button>
      <a href="index.php" style="margin-left:auto; text-decoration:none">⬅️ Dashboard</a>
    </form>

    <div style="overflow:auto">
      <table border="0" cellpadding="10" cellspacing="0" style="width:100%; border-collapse:collapse">
        <tr style="background:#111827; color:white">
          <th align="left">Vaqt</th>
          <th align="left">Ishchi kodi</th>
          <th align="left">Ism</th>
          <th align="left">Familiya</th>
          <th align="left">Lavozim</th>
          <th align="left">Holat</th>
          <th align="left">Score</th>
          <th align="left">Device</th>
        </tr>

        <?php if(count($rows)===0): ?>
          <tr>
            <td colspan="8" style="padding:14px; background:#fff3cd; border:1px solid #ffeeba">
              ⚠️ Bu kunda hech qanday keldi-ketti yozuvi yo‘q.
            </td>
          </tr>
        <?php endif; ?>

        <?php foreach($rows as $r): ?>
          <?php
            $isIn = ($r["event_type"] === "in");
            $holat = $isIn ? "KELDI" : "KETDI";
            $rang  = $isIn ? "#16a34a" : "#dc2626";
          ?>
          <tr style="border-bottom:1px solid #e5e7eb">
            <td><?= htmlspecialchars($r["event_time"]) ?></td>
            <td><b><?= htmlspecialchars($r["ishchi_kodi"]) ?></b></td>
            <td><?= htmlspecialchars($r["ism"] ?? "") ?></td>
            <td><?= htmlspecialchars($r["familiya"] ?? "") ?></td>
            <td><?= htmlspecialchars($r["lavozim"] ?? "") ?></td>
            <td style="font-weight:bold; color:<?= $rang ?>"><?= $holat ?></td>
            <td><?= (int)($r["score"] ?? 0) ?></td>
            <td><?= htmlspecialchars($r["device_id"] ?? "") ?></td>
          </tr>
        <?php endforeach; ?>
      </table>
    </div>
  </div>

</body>
</html>
