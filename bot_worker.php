<?php
require_once "bot_config.php";

function tg_send($chat_id, $text) {
  $url = TG_API . "sendMessage";
  $post = ["chat_id"=>$chat_id, "text"=>$text];
  $ch = curl_init($url);
  curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
  curl_setopt($ch, CURLOPT_POST, true);
  curl_setopt($ch, CURLOPT_POSTFIELDS, $post);
  curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
  curl_setopt($ch, CURLOPT_TIMEOUT, 8);
  $resp = curl_exec($ch);
  curl_close($ch);
  return $resp;
}

// Yangi eventlarni olamiz (batch)
$res = mysqli_query($link,
  "SELECT id, ishchi_kodi, event_type, device_id, score, event_time
   FROM attendance_events
   WHERE tg_sent=0
   ORDER BY id ASC
   LIMIT 50"
);

while ($r = mysqli_fetch_assoc($res)) {
  $id    = (int)$r["id"];
  $kod   = $r["ishchi_kodi"];
  $type  = $r["event_type"];
  $time  = $r["event_time"];

  $u = mysqli_prepare($link,
    "SELECT telegram_chat_id, tg_verified FROM xodimlar WHERE ishchi_kodi=? LIMIT 1"
  );
  mysqli_stmt_bind_param($u, "s", $kod);
  mysqli_stmt_execute($u);
  $ures = mysqli_stmt_get_result($u);
  $user = mysqli_fetch_assoc($ures);

  if ($user && (int)$user["tg_verified"] === 1 && !empty($user["telegram_chat_id"])) {
    $chat_id = $user["telegram_chat_id"];

    $msg = ($type === "in")
      ? "✅ KELDI\n👤 $kod\n🕒 $time"
      : "🚪 KETDI\n👤 $kod\n🕒 $time";

    tg_send($chat_id, $msg);

    $upd = mysqli_prepare($link,
      "UPDATE attendance_events SET tg_sent=1, tg_sent_at=NOW() WHERE id=?"
    );
    mysqli_stmt_bind_param($upd, "i", $id);
    mysqli_stmt_execute($upd);
  }
}