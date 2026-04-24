<?php
require_once "common.php";
send_cors_headers();
handle_preflight();
require_method("GET");
start_json_session();
require_once "db.php";
require_once "group_schema.php";

$userId = require_auth_user_id();

try {
    ensure_group_chat_schema($conn);
} catch (Throwable $e) {
    send_json([
        "status" => "error",
        "message" => "Group tables could not be created: " . $e->getMessage(),
    ], 500);
}

$groupId = filter_input(INPUT_GET, "group_id", FILTER_VALIDATE_INT);
if (!$groupId || $groupId <= 0) {
    send_json([
        "status" => "error",
        "message" => "Valid group_id is required",
    ], 422);
}

$access = $conn->prepare(
    "SELECT 1 FROM chat_group_members WHERE group_id = ? AND user_id = ? LIMIT 1"
);
$access->bind_param("ii", $groupId, $userId);
$access->execute();
$allowed = (bool)$access->get_result()->fetch_assoc();
$access->close();

if (!$allowed) {
    send_json([
        "status" => "error",
        "message" => "Group not found or access denied",
    ], 403);
}

$stmt = $conn->prepare(
    "SELECT gm.id, gm.group_id, gm.sender_id, gm.message, gm.created_at, gm.message_type,
            gm.file_name, gm.file_path, gm.file_mime, gm.file_size, u.name AS sender_name
     FROM group_messages gm
     INNER JOIN users u ON u.id = gm.sender_id
     WHERE gm.group_id = ?
     ORDER BY gm.created_at ASC, gm.id ASC"
);
$stmt->bind_param("i", $groupId);
$stmt->execute();
$result = $stmt->get_result();

$messages = [];
while ($row = $result->fetch_assoc()) {
    $messages[] = [
        "id" => (int)$row["id"],
        "group_id" => (int)$row["group_id"],
        "sender_id" => (int)$row["sender_id"],
        "sender_name" => (string)($row["sender_name"] ?? ""),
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
    "message" => "Group messages fetched",
    "data" => [
        "messages" => $messages,
    ],
]);
?>
