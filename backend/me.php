<?php
require_once "common.php";
send_cors_headers();
handle_preflight();
require_method("GET");
start_json_session();
require_once "db.php";

$userId = require_auth_user_id();

$stmt = $conn->prepare("SELECT id, name, email FROM users WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $userId);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    session_unset();
    session_destroy();
    send_json([
        "status" => "error",
        "message" => "Unauthorized",
    ], 401);
}

send_json([
    "status" => "success",
    "message" => "Authenticated user fetched",
    "data" => [
        "user" => [
            "id" => (int)$user["id"],
            "name" => (string)$user["name"],
            "email" => (string)$user["email"],
        ],
    ],
]);
?>
