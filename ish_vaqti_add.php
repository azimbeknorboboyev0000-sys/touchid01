<?php
require_once "db.php";
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// ====== Sozlamalar ======
$jadval_ish = "ish_vaqti";     // sizdagi jadval nomi shu bo'lsa
$jadval_xodim = "xodimlar";   // xodimlar jadvali

$xabar = "";
$xato = "";

// ====== Xodimlar ro'yxati ======
$xodimlar = [];
$res = mysqli_query($link, "SELECT id, ishchi_kodi, ism, familiya, lavozim FROM $jadval_xodim ORDER BY id DESC");
while ($r = mysqli_fetch_assoc($res)) $xodimlar[] = $r;

// ====== Saqlash (POST) ======
if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $xodim_id = intval($_POST["xodim_id"] ?? 0);
  $sana = trim($_POST["sana"] ?? date("Y-m-d"));
  $keldi_vaqt = trim($_POST["keldi_vaqt"] ?? "09:00");
  $ketdi_vaqt = trim($_POST["ketdi_vaqt"] ?? "18:00");
  $izoh = trim($_POST["izoh"] ?? "");

  if ($xodim_id <= 0) $xato = "❌ Xodim tanlanmadi!";
  if ($sana === "") $xato = "❌ Sana bo‘sh bo‘lmasin!";
  if ($keldi_vaqt === "" || $ketdi_vaqt === "") $xato = "❌ Keldi/Ketdi vaqt bo‘sh bo‘lmasin!";

  if ($xato === "") {
    // Ishlagan daqiqa hisoblash
    $start_ts = strtotime($sana . " " . $keldi_vaqt . ":00");
    $end_ts   = strtotime($sana . " " . $ketdi_vaqt . ":00");

    if ($end_ts <= $start_ts) {
      $xato = "❌ Ketdi vaqti keldi vaqtidan katta bo‘lishi kerak!";
    } else {
      $ishlagan_daqiqa = intval(($end_ts - $start_ts) / 60);

      // Insert
      $sql = "INSERT INTO $jadval_ish (xodim_id, keldi_vaqt, ketdi_vaqt, ishlagan_daqiqa, izoh, yaratildi, sana)
              VALUES (?, ?, ?, ?, ?, NOW(), ?)";

      $stmt = mysqli_prepare($link, $sql);
      mysqli_stmt_bind_param($stmt, "ississ", $xodim_id, $keldi_vaqt, $ketdi_vaqt, $ishlagan_daqiqa, $izoh, $sana);
      mysqli_stmt_execute($stmt);

      $xabar = "✅ Saqlandi! Ishlagan vaqt: " . $ishlagan_daqiqa . " daqiqa";
    }
  }
}

// ====== Ro'yxat (GET) ======
$filter_sana = $_GET["sana"] ?? date("Y-m-d");

$sqlList = "
  SELECT i.id, i.sana, i.keldi_vaqt, i.ketdi_vaqt, i.ishlagan_daqiqa, i.izoh, i.yaratildi,
         x.ishchi_kodi, x.ism, x.familiya, x.lavozim
  FROM $jadval_ish i
  LEFT JOIN $jadval_xodim x ON x.id = i.xodim_id
  WHERE i.sana = ?
  ORDER BY i.id DESC
";
$stmt2 = mysqli_prepare($link, $sqlList);
mysqli_stmt_bind_param($stmt2, "s", $filter_sana);
mysqli_stmt_execute($stmt2);
$res2 = mysqli_stmt_get_result($stmt2);

$rows = [];
while ($r = mysqli_fetch_assoc($res2)) $rows[] = $r;

?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Ish vaqti qo‘shish</title>
</head>
<body style="font-family:Arial; background:#f6f7fb; padding:20px">

<div style="max-width:1100px; margin:auto; background:white; padding:18px; border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,.08)">

  <div style="display:flex; align-items:center; gap:10px">
    <h2 style="margin:0">🕒 Ish vaqti qo‘shish</h2>
    <a href="index.php" style="margin-left:auto; text-decoration:none">⬅️ Dashboard</a>
  </div>

  <?php if ($xato !== ""): ?>
    <div style="margin:12px 0; padding:12px; background:#fee2e2; border:1px solid #fecaca; border-radius:10px">
      <?= htmlspecialchars($xato) ?>
    </div>
  <?php endif; ?>

  <?php if ($xabar !== ""): ?>
    <div style="margin:12px 0; padding:12px; background:#dcfce7; border:1px solid #bbf7d0; border-radius:10px">
      <?= htmlspecialchars($xabar) ?>
    </div>
  <?php endif; ?>

  <form method="post" style="margin-top:14px; display:grid; grid-template-columns: 1fr 1fr; gap:12px">

    <div style="grid-column:1/3">
      <label><b>Xodim</b></label><br>
      <select name="xodim_id" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:10px" required>
        <option value="">— Tanlang —</option>
        <?php foreach($xodimlar as $x): ?>
          <option value="<?= (int)$x["id"] ?>">
            <?= htmlspecialchars($x["ishchi_kodi"] . " | " . $x["ism"] . " " . $x["familiya"] . " (" . $x["lavozim"] . ")") ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div>
      <label><b>Sana</b></label><br>
      <input type="date" name="sana" value="<?= htmlspecialchars(date("Y-m-d")) ?>"
             style="width:100%; padding:10px; border:1px solid #ddd; border-radius:10px" required>
    </div>

    <div>
      <label><b>Izoh</b></label><br>
      <input name="izoh" placeholder="masalan: kechikdi / erta ketdi..."
             style="width:100%; padding:10px; border:1px solid #ddd; border-radius:10px">
    </div>

    <div>
      <label><b>Keldi vaqt</b></label><br>
      <input type="time" name="keldi_vaqt" value="09:00"
             style="width:100%; padding:10px; border:1px solid #ddd; border-radius:10px" required>
    </div>

    <div>
      <label><b>Ketdi vaqt</b></label><br>
      <input type="time" name="ketdi_vaqt" value="18:00"
             style="width:100%; padding:10px; border:1px solid #ddd; border-radius:10px" required>
    </div>

    <div style="grid-column:1/3">
      <button style="padding:12px 18px; background:#111827; color:white; border:none; border-radius:12px; cursor:pointer">
        ✅ Saqlash
      </button>
    </div>

  </form>

  <hr style="margin:18px 0; border:none; border-top:1px solid #e5e7eb">

  <h3 style="margin:0 0 10px 0">📅 <?= htmlspecialchars($filter_sana) ?> dagi yozuvlar</h3>

  <form method="get" style="display:flex; gap:10px; margin-bottom:12px">
    <input type="date" name="sana" value="<?= htmlspecialchars($filter_sana) ?>" style="padding:8px">
    <button style="padding:9px 14px; cursor:pointer">Ko‘rish</button>
  </form>

  <div style="overflow:auto">
    <table cellpadding="10" cellspacing="0" style="width:100%; border-collapse:collapse">
      <tr style="background:#111827; color:white">
        <th align="left">Xodim</th>
        <th align="left">Sana</th>
        <th align="left">Keldi</th>
        <th align="left">Ketdi</th>
        <th align="left">Ishlagan (daq)</th>
        <th align="left">Izoh</th>
        <th align="left">Yaratildi</th>
      </tr>

      <?php if(count($rows)===0): ?>
        <tr>
          <td colspan="7" style="padding:14px; background:#fff3cd; border:1px solid #ffeeba">
            ⚠️ Bu kunda yozuv yo‘q.
          </td>
        </tr>
      <?php endif; ?>

      <?php foreach($rows as $r): ?>
        <tr style="border-bottom:1px solid #e5e7eb">
          <td>
            <b><?= htmlspecialchars($r["ishchi_kodi"] ?? "—") ?></b><br>
            <?= htmlspecialchars(($r["ism"] ?? "") . " " . ($r["familiya"] ?? "")) ?><br>
            <small style="color:#6b7280"><?= htmlspecialchars($r["lavozim"] ?? "") ?></small>
          </td>
          <td><?= htmlspecialchars($r["sana"]) ?></td>
          <td><?= htmlspecialchars($r["keldi_vaqt"]) ?></td>
          <td><?= htmlspecialchars($r["ketdi_vaqt"]) ?></td>
          <td><b><?= (int)$r["ishlagan_daqiqa"] ?></b></td>
          <td><?= htmlspecialchars($r["izoh"]) ?></td>
          <td><?= htmlspecialchars($r["yaratildi"]) ?></td>
        </tr>
      <?php endforeach; ?>

    </table>
  </div>

</div>

</body>
</html>
