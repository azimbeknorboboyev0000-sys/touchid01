<?php
header("Content-Type: application/json; charset=utf-8");

function javob($arr, $code=200){
  http_response_code($code);
  echo json_encode($arr, JSON_UNESCAPED_UNICODE);
  exit;
}

$api_key = $_GET["api_key"] ?? "";
if ($api_key !== $API_KEY) javob(["ok"=>false,"reason"=>"bad_key"], 403);

/*
  Keyingi kodni topish:
  - xodimlar.ishchi_kodi
  - fingerprint_template.ishchi_kodi
  - enroll_queue.ishchi_kodi
  ichidan eng kattasini olib +1 qilamiz.
*/

$max1 = 0; $max2 = 0; $max3 = 0;

$q1 = mysqli_query($link, "SELECT MAX(CAST(SUBSTRING(ishchi_kodi,2) AS UNSIGNED)) AS m
                           FROM xodimlar WHERE ishchi_kodi LIKE 'E%'");
if ($q1) { $r=mysqli_fetch_assoc($q1); $max1 = (int)($r["m"] ?? 0); }

$q2 = mysqli_query($link, "SELECT MAX(CAST(SUBSTRING(ishchi_kodi,2) AS UNSIGNED)) AS m
                           FROM fingerprint_template WHERE ishchi_kodi LIKE 'E%'");
if ($q2) { $r=mysqli_fetch_assoc($q2); $max2 = (int)($r["m"] ?? 0); }

$q3 = mysqli_query($link, "SELECT MAX(CAST(SUBSTRING(ishchi_kodi,2) AS UNSIGNED)) AS m
                           FROM enroll_queue WHERE ishchi_kodi LIKE 'E%'");
if ($q3) { $r=mysqli_fetch_assoc($q3); $max3 = (int)($r["m"] ?? 0); }

$max = max($max1, $max2, $max3);
$next = $max + 1;

$kod = "E" . str_pad((string)$next, 3, "0", STR_PAD_LEFT);
javob(["ok"=>true, "ishchi_kodi"=>$kod]);
