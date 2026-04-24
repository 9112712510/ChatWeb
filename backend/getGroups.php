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

    $stmt = $conn->prepare(
        "SELECT g.id, g.name, g.created_by, g.created_at
         FROM chat_groups g
         INNER JOIN chat_group_members m ON m.group_id = g.id
         WHERE m.user_id = ?
         ORDER BY g.created_at DESC"
    );
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();

    $groups = [];
    while ($row = $result->fetch_assoc()) {
        $gid = (int)$row["id"];
        $memberStmt = $conn->prepare("SELECT user_id FROM chat_group_members WHERE group_id = ? ORDER BY user_id ASC");
        $memberStmt->bind_param("i", $gid);
        $memberStmt->execute();
        $memberResult = $memberStmt->get_result();
        $memberIds = [];
        while ($memberRow = $memberResult->fetch_assoc()) {
            $memberIds[] = (int)$memberRow["user_id"];
        }
        $memberStmt->close();

        $groups[] = [
            "id" => $gid,
            "name" => (string)$row["name"],
            "created_by" => (int)$row["created_by"],
            "member_ids" => $memberIds,
            "created_at" => (string)$row["created_at"],
        ];
    }
    $stmt->close();

    send_json([
        "status" => "success",
        "message" => "Groups fetched",
        "data" => [
            "groups" => $groups,
        ],
    ]);
} catch (Throwable $e) {
    send_json([
        "status" => "error",
        "message" => "Could not load groups: " . $e->getMessage(),
    ], 500);
}
?>
