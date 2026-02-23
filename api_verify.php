<?php
header("Content-Type: application/json; charset=utf-8");
require_once "config.php";

$input = json_decode(file_get_contents("php://input"), true);

if (!$input) {
    http_response_code(400);
    echo json_encode(["allow" => false, "reason" => "no_json"]);
    exit;
}

if (($input["api_key"] ?? "") !== $API_KEY) {
    http_response_code(401);
    echo json_encode(["allow" => false, "reason" => "bad_key"]);
    exit;
}

$device_id = mysqli_real_escape_string($link, $input["device_id"] ?? "");
$finger_id = intval($input["finger_id"] ?? -1);

if ($device_id === "" || $finger_id < 0) {
    http_response_code(400);
    echo json_encode(["allow" => false, "reason" => "bad_params"]);
    exit;
}

$sql = "SELECT allow FROM ruxsatlar WHERE device_id='$device_id' AND finger_id=$finger_id LIMIT 1";
$res = mysqli_query($link, $sql);

if ($res && mysqli_num_rows($res) > 0) {
    $row = mysqli_fetch_assoc($res);
    $allow = intval($row["allow"]) === 1;
    echo json_encode(["allow" => $allow, "reason" => "db"]);
} else {
    echo json_encode(["allow" => false, "reason" => "not_found"]);
}
?>