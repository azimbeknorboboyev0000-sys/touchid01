<?php
require_once "db.php";

$kod = trim($_GET["kod"] ?? "");
if ($kod === "") die("Kod berilmagan");

/* 1) Xodim ma’lumotlari (o‘sha-o‘sha qoladi) */
$stmt = mysqli_prepare($link, "SELECT * FROM xodimlar WHERE ishchi_kodi=? LIMIT 1");
mysqli_stmt_bind_param($stmt, "s", $kod);
mysqli_stmt_execute($stmt);
$r1 = mysqli_stmt_get_result($stmt);
$x = mysqli_fetch_assoc($r1);
if (!$x) die("Xodim topilmadi");

/* 2) event_type moslash (sizning DB dagi nomlarga moslab o'zgartiring) */
$IN_TURLAR  = ["IN", "KELDI", "ENTER", "CHECKIN", "CHECK_IN"];
$OUT_TURLAR = ["OUT", "KETDI", "EXIT", "CHECKOUT", "CHECK_OUT"];

/* 3) Shu oy bo‘yicha barcha eventlarni olib, IN->OUT juftlab jami daqiqani hisoblash */
$oy_boshi = date("Y-m-01 00:00:00");
$oy_oxiri = date("Y-m-t 23:59:59");

$stmt2 = mysqli_prepare(
  $link,
  "SELECT event_time, event_type
   FROM attendance_events
   WHERE ishchi_kodi=?
     AND event_time BETWEEN ? AND ?
   ORDER BY event_time ASC"
);
mysqli_stmt_bind_param($stmt2, "sss", $kod, $oy_boshi, $oy_oxiri);
mysqli_stmt_execute($stmt2);
$resOy = mysqli_stmt_get_result($stmt2);

$jami_daq = 0;
$ochiq_in = null;

while ($e = mysqli_fetch_assoc($resOy)) {
  $turi = strtoupper(trim($e["event_type"] ?? ""));
  $vaqt = $e["event_time"];

  if (in_array($turi, $IN_TURLAR, true)) {
    if ($ochiq_in === null) $ochiq_in = $vaqt;
  } elseif (in_array($turi, $OUT_TURLAR, true)) {
    if ($ochiq_in !== null) {
      $diff = (strtotime($vaqt) - strtotime($ochiq_in));
      if ($diff > 0) $jami_daq += (int) floor($diff / 60);
      $ochiq_in = null;
    }
  }
}

$jami_soat = $jami_daq / 60.0;

/* 4) Soatlik hisob (eski logika saqlanadi) */
$soatlik = (float)($x["soatlik_stavka"] ?? 0);
$taxminiy = $soatlik > 0 ? ($soatlik * $jami_soat) : 0;

/* 5) Oxirgi 31 kun: eventlarni olib, kunma-kun birinchi IN, oxirgi OUT, jami daqiqa */
$start31 = date("Y-m-d 00:00:00", strtotime("-30 days"));

$stmt3 = mysqli_prepare(
  $link,
  "SELECT event_time, event_type
   FROM attendance_events
   WHERE ishchi_kodi=?
     AND event_time >= ?
   ORDER BY event_time DESC"
);
mysqli_stmt_bind_param($stmt3, "ss", $kod, $start31);
mysqli_stmt_execute($stmt3);
$res31 = mysqli_stmt_get_result($stmt3);

/* Kunlar bo‘yicha yig‘amiz */
$kunlarMap = []; // sana => ['sana'=>..., 'birinchi_keldi'=>..., 'oxirgi_ketdi'=>..., 'jami_daqiqa'=>...]

while ($e = mysqli_fetch_assoc($res31)) {
  $t = $e["event_time"];
  $sana = date("Y-m-d", strtotime($t));
  $turi = strtoupper(trim($e["event_type"] ?? ""));

  if (!isset($kunlarMap[$sana])) {
    $kunlarMap[$sana] = [
      "sana" => $sana,
      "birinchi_keldi" => null,
      "oxirgi_ketdi" => null,
      "jami_daqiqa" => 0
    ];
  }

  /* Birinchi keldi = kun ichidagi eng erta IN */
  if (in_array($turi, $IN_TURLAR, true)) {
    if ($kunlarMap[$sana]["birinchi_keldi"] === null || strtotime($t) < strtotime($kunlarMap[$sana]["birinchi_keldi"])) {
      $kunlarMap[$sana]["birinchi_keldi"] = $t;
    }
  }

  /* Oxirgi ketdi = kun ichidagi eng kech OUT */
  if (in_array($turi, $OUT_TURLAR, true)) {
    if ($kunlarMap[$sana]["oxirgi_ketdi"] === null || strtotime($t) > strtotime($kunlarMap[$sana]["oxirgi_ketdi"])) {
      $kunlarMap[$sana]["oxirgi_ketdi"] = $t;
    }
  }
}

/* Endi har bir kun uchun jami daqiqa (IN->OUT juftlab) hisoblaymiz */
foreach ($kunlarMap as $sana => &$kun) {
  $kun_boshi = $sana . " 00:00:00";
  $kun_oxiri = $sana . " 23:59:59";

  $stmt4 = mysqli_prepare(
    $link,
    "SELECT event_time, event_type
     FROM attendance_events
     WHERE ishchi_kodi=?
       AND event_time BETWEEN ? AND ?
     ORDER BY event_time ASC"
  );
  mysqli_stmt_bind_param($stmt4, "sss", $kod, $kun_boshi, $kun_oxiri);
  mysqli_stmt_execute($stmt4);
  $resKun = mysqli_stmt_get_result($stmt4);

  $ochiq_in = null;
  $jami = 0;

  while ($e = mysqli_fetch_assoc($resKun)) {
    $turi = strtoupper(trim($e["event_type"] ?? ""));
    $vaqt = $e["event_time"];

    if (in_array($turi, $IN_TURLAR, true)) {
      if ($ochiq_in === null) $ochiq_in = $vaqt;
    } elseif (in_array($turi, $OUT_TURLAR, true)) {
      if ($ochiq_in !== null) {
        $diff = (strtotime($vaqt) - strtotime($ochiq_in));
        if ($diff > 0) $jami += (int) floor($diff / 60);
        $ochiq_in = null;
      }
    }
  }

  $kun["jami_daqiqa"] = $jami;
}
unset($kun);

/* Sana bo‘yicha saralab, faqat 31 tagacha olamiz */
krsort($kunlarMap);
$kunlarList = array_slice(array_values($kunlarMap), 0, 31);
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Xodim: <?= htmlspecialchars($kod) ?></title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
  <div class="header">
    <div class="title">
      <h1><?= htmlspecialchars($x["ism"]." ".$x["familiya"]) ?> — <?= htmlspecialchars($kod) ?></h1>
      <p><?= htmlspecialchars($x["lavozim"]) ?> | Oylik: <?= number_format((float)$x["oylik_maosh"],2) ?></p>
    </div>
    <a class="btn" href="ishchilar.php">← Orqaga</a>
  </div>

  <div class="card">
    <div class="grid">
      <div class="kpi">
        <div class="k">Bu oy ishlagan</div>
        <div class="v"><?= number_format($jami_soat, 2) ?> soat</div>
        <div class="muted"><?= $jami_daq ?> daqiqa</div>
      </div>
      <div class="kpi">
        <div class="k">Taxminiy hisob (soatlik)</div>
        <div class="v"><?= number_format($taxminiy, 2) ?></div>
        <div class="muted">Soatlik: <?= number_format($soatlik, 2) ?></div>
      </div>
    </div>

    <div class="section">
      <h2>Oxirgi 31 kun</h2>
      <div class="muted">Kunma-kun ishlagan vaqt va kelish/ketish</div>
      <div class="hr"></div>

      <table class="table">
        <thead>
          <tr>
            <th>Sana</th>
            <th>Birinchi keldi</th>
            <th>Oxirgi ketdi</th>
            <th>Jami</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach($kunlarList as $r): ?>
            <?php
              $daq = (int)($r["jami_daqiqa"] ?? 0);
              $soat = floor($daq/60);
              $min  = $daq%60;
            ?>
            <tr>
              <td><b><?= htmlspecialchars($r["sana"]) ?></b></td>
              <td><?= htmlspecialchars($r["birinchi_keldi"] ?? "-") ?></td>
              <td><?= htmlspecialchars($r["oxirgi_ketdi"] ?? "-") ?></td>
              <td><?= $soat ?> soat <?= $min ?> daqiqa</td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
</body>
</html>
