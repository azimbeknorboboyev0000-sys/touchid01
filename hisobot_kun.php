<?php
require_once "db.php";
require_once "lib_ish_vaqti.php";

$sana = $_GET["sana"] ?? date("Y-m-d");

// agar "ochiq in" qolsa, hozirgi vaqtgacha hisoblab turishni xohlasangiz true qiling
$autoYopishHozir = false;

$royxat = kunlikHisobot($link, $sana, $autoYopishHozir);
?>
<h3>📅 Kunlik ish vaqti: <?= htmlspecialchars($sana) ?></h3>

<table cellpadding="10" cellspacing="0" style="width:100%; border-collapse:collapse">
  <tr style="background:#111827; color:white">
    <th align="left">E-kod</th>
    <th align="left">Ism Familiya</th>
    <th align="left">Lavozim</th>
    <th align="left">Keldi</th>
    <th align="left">Ketdi</th>
    <th align="left">Ishlagan</th>
    <th align="left">Izoh</th>
  </tr>

  <?php foreach($royxat as $r): ?>
    <tr style="border-bottom:1px solid #e5e7eb">
      <td><b><?= htmlspecialchars($r["ishchi_kodi"]) ?></b></td>
      <td><?= htmlspecialchars($r["ism"]." ".$r["familiya"]) ?></td>
      <td><?= htmlspecialchars($r["lavozim"]) ?></td>
      <td><?= htmlspecialchars($r["keldi_vaqt"] ?? "—") ?></td>
      <td><?= htmlspecialchars($r["ketdi_vaqt"] ?? "—") ?></td>
      <td><b><?= daqiqaFormatla((int)$r["ishlagan_daqiqa"]) ?></b></td>
      <td><small><?= htmlspecialchars($r["izoh"]) ?></small></td>
    </tr>
  <?php endforeach; ?>
</table>
