<?php
require_once "common.php";
send_cors_headers();
handle_preflight();
require_method("GET");
start_json_session();
require_once "db.php";
require_once "presence_schema.php";

$currentUserId = require_auth_user_id();
ensure_presence_table($conn);

$presenceStmt = $conn->prepare(
    "INSERT INTO user_presence (user_id, last_seen) VALUES (?, NOW())
     ON DUPLICATE KEY UPDATE last_seen = VALUES(last_seen)"
);
$presenceStmt->bind_param("i", $currentUserId);
$presenceStmt->execute();
$presenceStmt->close();

$stmt = $conn->prepare(
    "SELECT u.id, u.name, u.email, p.last_seen,
            CASE
                WHEN p.last_seen IS NULL THEN 0
                WHEN p.last_seen >= (NOW() - INTERVAL 45 SECOND) THEN 1
                ELSE 0
            END AS online
     FROM users u
     LEFT JOIN user_presence p ON p.user_id = u.id
     WHERE u.id != ?
     ORDER BY u.name ASC"
);
$stmt->bind_param("i", $currentUserId);
$stmt->execute();
$result = $stmt->get_result();

$users = [];
while ($row = $result->fetch_assoc()) {
    $users[] = [
        "id" => (int)$row["id"],
        "name" => (string)$row["name"],
        "email" => (string)$row["email"],
        "online" => (bool)((int)($row["online"] ?? 0)),
        "last_seen" => $row["last_seen"] ? (string)$row["last_seen"] : null,
    ];
}
$stmt->close();

send_json([
    "status" => "success",
    "message" => "Users fetched",
    "data" => [
        "users" => $users,
    ],
]);
?>