<?php
require_once "config.php";
$res = mysqli_query($link, "SELECT * FROM kirish_loglari ORDER BY vaqt DESC LIMIT 200");
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Kirish Loglari</title>
  <style>
    body{font-family:Arial;margin:20px;}
    table{border-collapse:collapse;width:100%;}
    th,td{border:1px solid #ddd;padding:8px;}
    th{background:#f3f3f3;}
    .ok{color:green;font-weight:bold;}
    .no{color:red;font-weight:bold;}
  </style>
</head>
<body>
  <h2>📋 Kirish Loglari</h2>

  <table>
    <tr>
      <th>ID</th>
      <th>Qurilma</th>
      <th>Finger ID</th>
      <th>Status</th>
      <th>Vaqt</th>
    </tr>
<?php while($row = mysqli_fetch_assoc($res)): ?>
      <tr>
        <td><?= $row["id"] ?></td>
        <td><?= htmlspecialchars($row["device_id"]) ?></td>
        <td><?= $row["finger_id"] ?></td>
        <td class="<?= $row["status"] === "granted" ? "ok" : "no" ?>">
          <?= htmlspecialchars($row["status"]) ?>
        </td>
        <td><?= $row["vaqt"] ?></td>
      </tr>
    <?php endwhile; ?>
  </table>

</body>
</html>
