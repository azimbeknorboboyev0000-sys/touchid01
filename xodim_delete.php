<?php
require_once "db.php";
$kod = trim($_GET["kod"] ?? "");
if ($kod === "") die("Kod yo'q");

$stmt = mysqli_prepare($link, "DELETE FROM xodimlar WHERE ishchi_kodi=? LIMIT 1");
mysqli_stmt_bind_param($stmt, "s", $kod);
mysqli_stmt_execute($stmt);

header("Location: ishchilar.php");
exit;