<?php
require_once "bot_config.php";

$update = json_decode(file_get_contents("php://input"), true);
if (!$update) exit;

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

if (!isset($update["message"])) exit;

$chat_id = $update["message"]["chat"]["id"];
$text = trim($update["message"]["text"] ?? "");

// /start E011
if (preg_match('/^\/start\s+([A-Za-z0-9_-]+)\s*$/', $text, $m)) {
  $kod = $m[1];

  $stmt = mysqli_prepare($link, "SELECT id FROM xodimlar WHERE ishchi_kodi=? LIMIT 1");
  mysqli_stmt_bind_param($stmt, "s", $kod);
  mysqli_stmt_execute($stmt);
  $res = mysqli_stmt_get_result($stmt);

  if ($row = mysqli_fetch_assoc($res)) {
    $stmt2 = mysqli_prepare($link,
      "UPDATE xodimlar SET telegram_chat_id=?, tg_verified=1 WHERE ishchi_kodi=?"
    );
    mysqli_stmt_bind_param($stmt2, "is", $chat_id, $kod);
    mysqli_stmt_execute($stmt2);

    tg_send($chat_id, "✅ Ulandingiz: $kod\nEndi kelganda/ketganda sizga xabar keladi.");
  } else {
    tg_send($chat_id, "❌ Ishchi topilmadi. Masalan: /start E011");
  }
} else {
  tg_send($chat_id, "ℹ️ Ulanish uchun: /start E011");
}