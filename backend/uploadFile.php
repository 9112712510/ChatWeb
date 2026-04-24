<?php
require_once "common.php";
send_cors_headers();
handle_preflight();
require_method("POST");
start_json_session();
require_once "db.php";

require_auth_user_id();

if (!isset($_FILES["file"]) || !is_array($_FILES["file"])) {
    send_json([
        "status" => "error",
        "message" => "file is required",
    ], 422);
}

$file = $_FILES["file"];
if (($file["error"] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    send_json([
        "status" => "error",
        "message" => "Upload failed",
    ], 400);
}

$maxBytes = 8 * 1024 * 1024;
if (($file["size"] ?? 0) <= 0 || ($file["size"] ?? 0) > $maxBytes) {
    send_json([
        "status" => "error",
        "message" => "File too large (max 8MB)",
    ], 413);
}

$originalName = (string)($file["name"] ?? "upload");
$tmpPath = (string)($file["tmp_name"] ?? "");
$mimeType = (string)($file["type"] ?? "application/octet-stream");

$ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
$allowed = [
    "jpg", "jpeg", "png", "gif", "webp",
    "pdf", "txt", "csv",
    "doc", "docx", "ppt", "pptx", "xls", "xlsx",
    "zip",
];

if ($ext === "" || !in_array($ext, $allowed, true)) {
    send_json([
        "status" => "error",
        "message" => "Unsupported file type",
    ], 415);
}

$uploadDir = __DIR__ . DIRECTORY_SEPARATOR . "uploads";
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0775, true);
}

$newName = bin2hex(random_bytes(16)) . "." . $ext;
$destPath = $uploadDir . DIRECTORY_SEPARATOR . $newName;

if (!move_uploaded_file($tmpPath, $destPath)) {
    send_json([
        "status" => "error",
        "message" => "Could not save file",
    ], 500);
}

$publicPath = "uploads/" . $newName;

send_json([
    "status" => "success",
    "message" => "File uploaded",
    "data" => [
        "file_name" => $originalName,
        "file_path" => $publicPath,
        "file_mime" => $mimeType,
        "file_size" => (int)$file["size"],
    ],
], 201);
?>
