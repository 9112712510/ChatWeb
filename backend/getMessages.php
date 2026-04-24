<?php
require_once "common.php";
send_cors_headers();
handle_preflight();
require_method("GET");
start_json_session();
require_once "db.php";

$currentUserId = require_auth_user_id();
$receiverId = filter_input(INPUT_GET, "receiver_id", FILTER_VALIDATE_INT);

if (!$receiverId || $receiverId <= 0) {
    send_json([
        "status" => "error",
        "message" => "Valid receiver_id is required",
    ], 422);
}

$stmt = $conn->prepare(
    "SELECT id, sender_id, receiver_id, message, created_at, message_type, file_name, file_path, file_mime, file_size
     FROM messages
     WHERE (sender_id = ? AND receiver_id = ?)
        OR (sender_id = ? AND receiver_id = ?)
     ORDER BY created_at ASC, id ASC"
);
$stmt->bind_param("iiii", $currentUserId, $receiverId, $receiverId, $currentUserId);
$stmt->execute();
$result = $stmt->get_result();

$messages = [];
while ($row = $result->fetch_assoc()) {
    $messages[] = [
        "id" => (int)$row["id"],
        "sender_id" => (int)$row["sender_id"],
        "receiver_id" => (int)$row["receiver_id"],
        "message" => (string)$row["message"],
        "created_at" => (string)$row["created_at"],
        "message_type" => (string)($row["message_type"] ?? "text"),
        "file_name" => isset($row["file_name"]) ? (string)$row["file_name"] : null,
        "file_path" => isset($row["file_path"]) ? (string)$row["file_path"] : null,
        "file_mime" => isset($row["file_mime"]) ? (string)$row["file_mime"] : null,
        "file_size" => isset($row["file_size"]) && $row["file_size"] !== null ? (int)$row["file_size"] : null,
    ];
}
$stmt->close();

send_json([
    "status" => "success",
    "message" => "Messages fetched",
    "data" => [
        "messages" => $messages,
    ],
]);
?>
