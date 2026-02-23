<?php
require_once "db.php";

$q = trim($_GET["q"] ?? "");
$like = "%" . $q . "%";

if ($q !== "") {
  $stmt = mysqli_prepare($link,
    "SELECT ishchi_kodi, ism, familiya, lavozim, oylik_maosh, faol
     FROM xodimlar
     WHERE ishchi_kodi LIKE ? OR ism LIKE ? OR familiya LIKE ? OR lavozim LIKE ?
     ORDER BY faol DESC, familiya ASC, ism ASC"
  );
  mysqli_stmt_bind_param($stmt, "ssss", $like, $like, $like, $like);
  mysqli_stmt_execute($stmt);
  $res = mysqli_stmt_get_result($stmt);
} else {
  $res = mysqli_query($link,
    "SELECT ishchi_kodi, ism, familiya, lavozim, oylik_maosh, faol
     FROM xodimlar
     ORDER BY faol DESC, familiya ASC, ism ASC"
  );
}
?>

<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Ishchilar</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
  <div class="header">
    
    <div class="title">
       <div class="header">
         <a class="btn primary" href="index.php">← Dashboard</a>
  </div>
      <h1>Ishchilar ro‘yxati</h1>
      <p>Ism/familiya/lavozim bo‘yicha qidiring va xodim profiliga kiring ✅</p>
    </div>
    <a class="btn primary" href="xodim_qoshish.php">+ Yangi xodim</a>
  </div>

  <div class="card">
    <div class="toolbar">
      <form class="input" method="get" action="ishchilar.php">
        <span class="muted">🔎</span>
        <input name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Qidirish: E001, Ali, Muhandis...">
      </form>
      <a class="btn ghost" href="ishchilar.php">Tozalash</a>
    </div>

    <table class="table">
      <thead>
        <tr>
          <th>Kod</th>
          <th>Ism familiya</th>
          <th>Lavozim</th>
          <th>Oylik</th>
          <th>Holat</th>
          <th>Amal</th>
        </tr>
      </thead>
      <tbody>
        <?php while($r = mysqli_fetch_assoc($res)): ?>
          <tr class="rowlink" onclick="location.href='xodim.php?kod=<?= urlencode($r["ishchi_kodi"]) ?>'">
            <td><b><?= htmlspecialchars($r["ishchi_kodi"]) ?></b></td>
            <td><?= htmlspecialchars($r["ism"] . " " . $r["familiya"]) ?></td>
            <td><?= htmlspecialchars($r["lavozim"]) ?></td>
            <td><?= number_format((float)$r["oylik_maosh"], 2) ?></td>
            <td>
              <?php if ((int)$r["faol"] === 1): ?>
                <span class="badge ok">🟢 Faol</span>
              <?php else: ?>
                <span class="badge bad">🔴 Faol emas</span>
              <?php endif; ?>
            </td>
                <td onclick="event.stopPropagation()">
                    <a class="btn ghost" href="xodim_edit.php?kod=<?= urlencode($r["ishchi_kodi"]) ?>">✏️ Tahrirlash</a>
                    <a class="btn" style="margin-left:8px"
                      href="xodim_delete.php?kod=<?= urlencode($r["ishchi_kodi"]) ?>"
                    onclick="event.stopPropagation(); return confirm('Rostdan ham o‘chirasizmi? <?= htmlspecialchars($r['ishchi_kodi']) ?>');">
                    🗑 O‘chirish
                  </a>
                </td>
          </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>
</body>
</html>
