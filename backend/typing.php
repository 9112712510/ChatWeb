<?php
require_once "common.php";
send_cors_headers();
handle_preflight();
start_json_session();
require_once "db.php";

$userId = require_auth_user_id();

$conn->query(
    "CREATE TABLE IF NOT EXISTS typing_state (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        user_id INT UNSIGNED NOT NULL,
        receiver_id INT UNSIGNED NOT NULL,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_typing_pair (user_id, receiver_id),
        INDEX idx_receiver_updated (receiver_id, updated_at),
        CONSTRAINT fk_typing_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )"
);

$method = $_SERVER["REQUEST_METHOD"] ?? "";

if ($method === "POST") {
    require_method("POST");
    $data = read_json_input();
    $receiverId = (int)($data["receiver_id"] ?? 0);
    $isTyping = (bool)($data["is_typing"] ?? false);

    if ($receiverId <= 0 || $receiverId === $userId) {
        send_json([
            "status" => "error",
            "message" => "Valid receiver_id is required",
        ], 422);
    }

    if ($isTyping) {
        $stmt = $conn->prepare(
            "INSERT INTO typing_state (user_id, receiver_id, updated_at)
             VALUES (?, ?, NOW())
             ON DUPLICATE KEY UPDATE updated_at = NOW()"
        );
        $stmt->bind_param("ii", $userId, $receiverId);
        $stmt->execute();
        $stmt->close();
    } else {
        $stmt = $conn->prepare("DELETE FROM typing_state WHERE user_id = ? AND receiver_id = ?");
        $stmt->bind_param("ii", $userId, $receiverId);
        $stmt->execute();
        $stmt->close();
    }

    send_json([
        "status" => "success",
        "message" => "Typing state updated",
    ]);
}

if ($method === "GET") {
    require_method("GET");
    $receiverId = filter_input(INPUT_GET, "receiver_id", FILTER_VALIDATE_INT);
    if (!$receiverId || $receiverId <= 0) {
        send_json([
            "status" => "error",
            "message" => "Valid receiver_id is required",
        ], 422);
    }

    // People typing to the logged-in user in the last 3 seconds.
    $stmt = $conn->prepare(
        "SELECT u.id, u.name
         FROM typing_state t
         JOIN users u ON u.id = t.user_id
         WHERE t.receiver_id = ?
           AND t.user_id != ?
           AND t.updated_at >= (NOW() - INTERVAL 120 SECOND)
         ORDER BY t.updated_at DESC"
    );
    $stmt->bind_param("ii", $receiverId, $userId);
    $stmt->execute();
    $result = $stmt->get_result();

    $typers = [];
    while ($row = $result->fetch_assoc()) {
        $typers[] = [
            "id" => (int)$row["id"],
            "name" => (string)$row["name"],
        ];
    }
    $stmt->close();

    send_json([
        "status" => "success",
        "message" => "Typing users fetched",
        "data" => [
            "typers" => $typers,
        ],
    ]);
}

send_json([
    "status" => "error",
    "message" => "Method not allowed",
], 405);
?>
