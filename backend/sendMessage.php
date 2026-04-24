<?php
require_once "common.php";
send_cors_headers();
handle_preflight();
require_method("POST");
start_json_session();
require_once "db.php";

$senderId = require_auth_user_id();
$data = read_json_input();
$receiverId = (int)($data["receiver_id"] ?? 0);
$message = trim((string)($data["message"] ?? ""));
$messageType = strtolower(trim((string)($data["message_type"] ?? "text")));
$fileName = isset($data["file_name"]) ? trim((string)$data["file_name"]) : null;
$filePath = isset($data["file_path"]) ? trim((string)$data["file_path"]) : null;
$fileMime = isset($data["file_mime"]) ? trim((string)$data["file_mime"]) : null;
$fileSize = isset($data["file_size"]) ? (int)$data["file_size"] : null;

if ($messageType === "") {
    $messageType = "text";
}

if (!in_array($messageType, ["text", "file"], true)) {
    send_json([
        "status" => "error",
        "message" => "Invalid message_type",
    ], 422);
}

if ($receiverId <= 0) {
    send_json([
        "status" => "error",
        "message" => "Receiver is required",
    ], 422);
}

if ($messageType === "text" && $message === "") {
    send_json([
        "status" => "error",
        "message" => "Message text is required",
    ], 422);
}

if ($messageType === "file") {
    if ($fileName === null || $fileName === "" || $filePath === null || $filePath === "") {
        send_json([
            "status" => "error",
            "message" => "File metadata is required for file messages",
        ], 422);
    }

    if (strpos($filePath, "uploads/") !== 0) {
        send_json([
            "status" => "error",
            "message" => "Invalid file_path",
        ], 422);
    }

    if ($message === "") {
        $message = $fileName;
    }
}

if ($receiverId === $senderId) {
    send_json([
        "status" => "error",
        "message" => "Cannot send message to yourself",
    ], 422);
}

$stmt = $conn->prepare(
    "INSERT INTO messages (sender_id, receiver_id, message, message_type, file_name, file_path, file_mime, file_size)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
);

$fileNameParam = $messageType === "file" ? $fileName : null;
$filePathParam = $messageType === "file" ? $filePath : null;
$fileMimeParam = $messageType === "file" ? ($fileMime !== "" ? $fileMime : null) : null;
$fileSizeParam = $messageType === "file" ? ($fileSize > 0 ? $fileSize : null) : null;

$stmt->bind_param(
    "iisssssi",
    $senderId,
    $receiverId,
    $message,
    $messageType,
    $fileNameParam,
    $filePathParam,
    $fileMimeParam,
    $fileSizeParam
);
$stmt->execute();
$messageId = (int)$stmt->insert_id;
$stmt->close();

send_json([
    "status" => "success",
    "message" => "Message sent",
    "data" => [
        "message_id" => $messageId,
    ],
], 201);
?>
