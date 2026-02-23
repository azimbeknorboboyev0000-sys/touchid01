<?php
require_once "db.php";

$kod = trim($_GET["kod"] ?? "");
if ($kod === "") die("Kod yo'q");

$stmt = mysqli_prepare($link, "SELECT * FROM xodimlar WHERE ishchi_kodi=? LIMIT 1");
mysqli_stmt_bind_param($stmt, "s", $kod);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$x = mysqli_fetch_assoc($res);
if (!$x) die("Xodim topilmadi");

$xabar = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $ism = trim($_POST["ism"] ?? "");
  $familiya = trim($_POST["familiya"] ?? "");
  $lavozim = trim($_POST["lavozim"] ?? "");
  $oylik = (float)($_POST["oylik_maosh"] ?? 0);
  $soatlik = (float)($_POST["soatlik_stavka"] ?? 0);
  $faol = isset($_POST["faol"]) ? 1 : 0;

  if ($ism==="" || $familiya==="" || $lavozim==="") {
    $xabar = "Hamma maydonlarni to‘ldiring.";
  } else {
    $stmt2 = mysqli_prepare($link,
      "UPDATE xodimlar
       SET ism=?, familiya=?, lavozim=?, oylik_maosh=?, soatlik_stavka=?, faol=?
       WHERE ishchi_kodi=? LIMIT 1"
    );
    mysqli_stmt_bind_param($stmt2, "sssddis", $ism, $familiya, $lavozim, $oylik, $soatlik, $faol, $kod);

    if (mysqli_stmt_execute($stmt2)) {
      header("Location: xodim.php?kod=" . urlencode($kod));
      exit;
    } else {
      $xabar = "Saqlanmadi: " . mysqli_stmt_error($stmt2);
    }
  }
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Xodim tahrirlash</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
  <div class="header">
    <div class="title">
      <h1>Tahrirlash: <?= htmlspecialchars($kod) ?></h1>
    </div>
    <a class="btn" href="xodim.php?kod=<?= urlencode($kod) ?>">← Orqaga</a>
  </div>

  <div class="card">
    <?php if($xabar!==""): ?>
      <div class="alert"><?= htmlspecialchars($xabar) ?></div>
    <?php endif; ?>

    <form class="form" method="post">
      <div class="field">
        <label>Ishchi kodi</label>
        <input value="<?= htmlspecialchars($kod) ?>" readonly>
      </div>

      <div class="field">
        <label>Lavozim</label>
        <input name="lavozim" value="<?= htmlspecialchars($x["lavozim"]) ?>" required>
      </div>

      <div class="field">
        <label>Ism</label>
        <input name="ism" value="<?= htmlspecialchars($x["ism"]) ?>" required>
      </div>

      <div class="field">
        <label>Familiya</label>
        <input name="familiya" value="<?= htmlspecialchars($x["familiya"]) ?>" required>
      </div>

      <div class="field">
        <label>Oylik maosh</label>
        <input name="oylik_maosh" type="number" step="0.01" value="<?= htmlspecialchars($x["oylik_maosh"]) ?>">
      </div>

      <div class="field">
        <label>Soatlik stavka</label>
        <input name="soatlik_stavka" type="number" step="0.01" value="<?= htmlspecialchars($x["soatlik_stavka"]) ?>">
      </div>

      <div class="field" style="grid-column:1/-1">
        <label>
          <input type="checkbox" name="faol" <?= ((int)$x["faol"]===1 ? "checked" : "") ?>>
          Faol xodim
        </label>
      </div>

      <div style="grid-column:1/-1; display:flex; gap:10px; padding:0 14px 14px 14px;">
        <button class="btn primary" type="submit">Saqlash</button>
        <a class="btn ghost" href="xodim.php?kod=<?= urlencode($kod) ?>">Bekor</a>
      </div>
    </form>
  </div>
</div>
</body>
</html>