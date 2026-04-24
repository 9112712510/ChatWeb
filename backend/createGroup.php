<?php
require_once "common.php";
send_cors_headers();
handle_preflight();
require_method("POST");
start_json_session();
require_once "db.php";
require_once "group_schema.php";

$creatorId = require_auth_user_id();

try {
    ensure_group_chat_schema($conn);
} catch (Throwable $e) {
    send_json([
        "status" => "error",
        "message" => "Group tables could not be created: " . $e->getMessage(),
    ], 500);
}

$data = read_json_input();
$name = trim((string)($data["name"] ?? ""));
$memberIds = $data["member_ids"] ?? [];

if ($name === "") {
    send_json([
        "status" => "error",
        "message" => "Group name is required",
    ], 422);
}

if (!is_array($memberIds)) {
    send_json([
        "status" => "error",
        "message" => "member_ids must be an array",
    ], 422);
}

$memberIds = array_values(array_unique(array_map("intval", $memberIds)));
$memberIds = array_values(array_filter($memberIds, static fn ($id) => $id > 0));

if (!in_array($creatorId, $memberIds, true)) {
    $memberIds[] = $creatorId;
}

if (count($memberIds) < 2) {
    send_json([
        "status" => "error",
        "message" => "Select at least one other member",
    ], 422);
}

$placeholders = implode(",", array_fill(0, count($memberIds), "?"));
$types = str_repeat("i", count($memberIds));
$sql = "SELECT COUNT(*) AS cnt FROM users WHERE id IN ($placeholders)";
$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$memberIds);
$stmt->execute();
$countRow = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ((int)($countRow["cnt"] ?? 0) !== count($memberIds)) {
    send_json([
        "status" => "error",
        "message" => "One or more members do not exist",
    ], 422);
}

$conn->begin_transaction();
try {
    $insertGroup = $conn->prepare("INSERT INTO chat_groups (name, created_by) VALUES (?, ?)");
    $insertGroup->bind_param("si", $name, $creatorId);
    $insertGroup->execute();
    $groupId = (int)$insertGroup->insert_id;
    $insertGroup->close();

    $insertMember = $conn->prepare("INSERT INTO chat_group_members (group_id, user_id) VALUES (?, ?)");
    foreach ($memberIds as $memberId) {
        $insertMember->bind_param("ii", $groupId, $memberId);
        $insertMember->execute();
    }
    $insertMember->close();

    $conn->commit();
} catch (Throwable $e) {
    $conn->rollback();
    send_json([
        "status" => "error",
        "message" => "Failed to create group: " . $e->getMessage(),
    ], 500);
}

send_json([
    "status" => "success",
    "message" => "Group created",
    "data" => [
        "group" => [
            "id" => $groupId,
            "name" => $name,
            "member_ids" => $memberIds,
        ],
    ],
], 201);
?>
