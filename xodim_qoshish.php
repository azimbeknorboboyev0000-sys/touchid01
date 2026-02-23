<?php
require_once "db.php";
$ishchi_kodi = $_GET["ishchi_kodi"] ?? "";
$xabar = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $ishchi_kodi = trim($_POST["ishchi_kodi"] ?? "");
  $ism = trim($_POST["ism"] ?? "");
  $familiya = trim($_POST["familiya"] ?? "");
  $lavozim = trim($_POST["lavozim"] ?? "");
  $oylik = (float)($_POST["oylik_maosh"] ?? 0);
  $soatlik = (float)($_POST["soatlik_stavka"] ?? 0);
  $faol = isset($_POST["faol"]) ? 1 : 0;

  if ($ishchi_kodi==="" || $ism==="" || $familiya==="" || $lavozim==="") {
    $xabar = "Hamma maydonlarni to‘ldiring.";
  } else {
    $stmt = mysqli_prepare($link,
      "INSERT INTO xodimlar(ishchi_kodi, ism, familiya, lavozim, oylik_maosh, soatlik_stavka, faol)
       VALUES (?,?,?,?,?,?,?)"
    );
    mysqli_stmt_bind_param($stmt, "ssssddi", $ishchi_kodi, $ism, $familiya, $lavozim, $oylik, $soatlik, $faol);

    if (mysqli_stmt_execute($stmt)) {
      header("Location: ishchilar.php");
      exit;
    } else {
      $xabar = "Saqlanmadi: " . mysqli_stmt_error($stmt);
    }
  }
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Yangi xodim</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
  <div class="header">
    <div class="title">
      <h1>Yangi xodim qo‘shish</h1>
      <p>E001 kodi bilan xodim ma’lumotlarini kiriting ✅</p>
    </div>
    
    <a class="btn primary" href="index.php">← Dashboard</a>
    <a class="btn" href="ishchilar.php">← Orqaga</a>
  </div>

  <div class="card">
    <?php if($xabar!==""): ?>
      <div class="alert"><?= htmlspecialchars($xabar) ?></div>
    <?php endif; ?>

    <form class="form" method="post">
      <div class="field">
       <label for="ishchi_kodi">Ishchi kodi</label>
<input id="ishchi_kodi" name="ishchi_kodi" type="text"
       value="<?= htmlspecialchars($ishchi_kodi) ?>"
       placeholder="E001"
       readonly
       onclick="bosilgandaEnrollgaOt()"
       style="cursor:pointer;">
<small>Katakka bosing → enroll sahifaga o‘tadi</small>

      </div>

      <div class="field">
        <label>Lavozim</label>
        <input name="lavozim" placeholder="Masalan: Muhandis" required>
      </div>

      <div class="field">
        <label>Ism</label>
        <input name="ism" placeholder="Ali" required>
      </div>

      <div class="field">
        <label>Familiya</label>
        <input name="familiya" placeholder="Valiyev" required>
      </div>

      <div class="field">
        <label>Oylik maosh (so‘m)</label>
        <input name="oylik_maosh" type="number" step="0.01" placeholder="3000000">
      </div>

      <div class="field">
        <label>Soatlik stavka (so‘m)</label>
        <input name="soatlik_stavka" type="number" step="0.01" placeholder="20000">
      </div>

      <div class="field" style="grid-column:1/-1">
        <label>
          <input type="checkbox" name="faol" checked>
          Faol xodim
        </label>
      </div>

      <div style="grid-column:1/-1; display:flex; gap:10px; padding:0 14px 14px 14px;">
        <button class="btn primary" type="submit">Saqlash</button>
        <a class="btn ghost" href="ishchilar.php">Bekor qilish</a>
      </div>
    </form>
  </div>
</div>
</body>
</html>
<script>
function bosilgandaEnrollgaOt(){
  // bu sahifaga qaytish uchun return url
  const qaytish = encodeURIComponent(window.location.pathname);
  window.location.href = "enroll_new.php?return=" + qaytish;
}
</script>
