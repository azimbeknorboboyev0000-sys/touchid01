<?php
// lib_ish_vaqti.php
// attendance_events + xodimlar asosida kunlik keldi/ketdi/ishlagan_daqiqani hisoblaydi

function daqiqaFormatla($daq) {
  $soat = intdiv($daq, 60);
  $min  = $daq % 60;
  return sprintf("%02d:%02d", $soat, $min);
}

// 1) Kun bo'yicha eventlarni olib, session(lar)ga ajratamiz
// Qoidalar:
// - 'in' kelsa -> sessiya boshlanadi (agar oldin ochiq bo'lmasa)
// - 'out' kelsa -> sessiya tugaydi (agar ochiq bo'lsa)
// - oxirida ochiq qolsa -> ketdi_vaqt = NULL (yoki hozirgi vaqtga yopib yuborish mumkin)
function sessiyalarniHisobla($eventlar, $autoYopishHozir=false) {
  $sessiyalar = [];
  $ochiqBoshlanish = null;

  foreach ($eventlar as $e) {
    $tur = $e["event_type"];
    $vaqt = $e["event_time"];

    if ($tur === "in") {
      if ($ochiqBoshlanish === null) {
        $ochiqBoshlanish = $vaqt;
      }
    } else if ($tur === "out") {
      if ($ochiqBoshlanish !== null) {
        $sessiyalar[] = ["keldi_vaqt"=>$ochiqBoshlanish, "ketdi_vaqt"=>$vaqt];
        $ochiqBoshlanish = null;
      }
    }
  }

  // Agar oxirida 'in' ochiq qolsa
  if ($ochiqBoshlanish !== null) {
    $sessiyalar[] = [
      "keldi_vaqt" => $ochiqBoshlanish,
      "ketdi_vaqt" => $autoYopishHozir ? date("Y-m-d H:i:s") : null
    ];
  }

  return $sessiyalar;
}

function ishlaganDaqiqaniHisobla($sessiyalar) {
  $jami = 0;
  foreach ($sessiyalar as $s) {
    if ($s["ketdi_vaqt"] === null) continue;
    $a = strtotime($s["keldi_vaqt"]);
    $b = strtotime($s["ketdi_vaqt"]);
    if ($b > $a) $jami += intdiv(($b - $a), 60);
  }
  return $jami;
}

// 2) Bitta xodim + bitta sana bo'yicha “kunlik natija” qaytaradi
function xodimKunlikNatija($link, $ishchi_kodi, $sana, $autoYopishHozir=false) {
  $sql = "
    SELECT event_type, event_time, score, device_id
    FROM attendance_events
    WHERE ishchi_kodi = ?
      AND DATE(event_time) = ?
    ORDER BY event_time ASC
  ";
  $stmt = mysqli_prepare($link, $sql);
  mysqli_stmt_bind_param($stmt, "ss", $ishchi_kodi, $sana);
  mysqli_stmt_execute($stmt);
  $res = mysqli_stmt_get_result($stmt);

  $eventlar = [];
  while ($r = mysqli_fetch_assoc($res)) $eventlar[] = $r;

  $sessiyalar = sessiyalarniHisobla($eventlar, $autoYopishHozir);
  $jami_daqiqa = ishlaganDaqiqaniHisobla($sessiyalar);

  $birinchi_keldi = null;
  $oxirgi_ketdi = null;

  foreach ($sessiyalar as $s) {
    if ($birinchi_keldi === null) $birinchi_keldi = $s["keldi_vaqt"];
    if ($s["ketdi_vaqt"] !== null) $oxirgi_ketdi = $s["ketdi_vaqt"];
  }

  return [
    "sana" => $sana,
    "keldi_vaqt" => $birinchi_keldi,
    "ketdi_vaqt" => $oxirgi_ketdi,
    "ishlagan_daqiqa" => $jami_daqiqa,
    "izoh" => "attendance_events asosida auto",
    "yaratildi" => date("Y-m-d H:i:s"), // display uchun
    "sessiyalar" => $sessiyalar,
    "event_soni" => count($eventlar),
  ];
}

// 3) Kunlik umumiy ro'yxat: barcha xodimlar bo'yicha
function kunlikHisobot($link, $sana, $autoYopishHozir=false) {
  $xodimlar = [];
  $res = mysqli_query($link, "SELECT id, ishchi_kodi, ism, familiya, lavozim FROM xodimlar WHERE faol=1 ORDER BY id ASC");
  while ($r = mysqli_fetch_assoc($res)) $xodimlar[] = $r;

  $natijalar = [];
  foreach ($xodimlar as $x) {
    $kod = $x["ishchi_kodi"];
    $n = xodimKunlikNatija($link, $kod, $sana, $autoYopishHozir);
    $natijalar[] = array_merge($x, $n);
  }
  return $natijalar;
}
