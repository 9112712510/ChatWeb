<?php

/**
 * Detect tables without "SHOW TABLES LIKE ?" (some MySQL builds reject placeholders there).
 */
function group_schema_table_exists(mysqli $conn, string $table): bool
{
    $stmt = $conn->prepare(
        "SELECT COUNT(*) AS c FROM information_schema.tables
         WHERE table_schema = DATABASE() AND table_name = ?"
    );
    $stmt->bind_param("s", $table);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return isset($row["c"]) && (int)$row["c"] > 0;
}

/**
 * Creates group tables without FOREIGN KEYs so it works even when users.id type
 * does not match (errno 150). PHP still checks membership on every request.
 */
function ensure_group_chat_schema(mysqli $conn): void
{
    if (!group_schema_table_exists($conn, "chat_groups")) {
        $conn->query(
            "CREATE TABLE chat_groups (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(120) NOT NULL,
                created_by INT UNSIGNED NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );
    }

    if (!group_schema_table_exists($conn, "chat_group_members")) {
        $conn->query(
            "CREATE TABLE chat_group_members (
                group_id INT UNSIGNED NOT NULL,
                user_id INT UNSIGNED NOT NULL,
                joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (group_id, user_id),
                INDEX idx_cgm_user (user_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );
    }

    if (!group_schema_table_exists($conn, "group_messages")) {
        $conn->query(
            "CREATE TABLE group_messages (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                group_id INT UNSIGNED NOT NULL,
                sender_id INT UNSIGNED NOT NULL,
                message TEXT NOT NULL,
                message_type VARCHAR(20) NOT NULL DEFAULT 'text',
                file_name VARCHAR(255) NULL,
                file_path VARCHAR(500) NULL,
                file_mime VARCHAR(190) NULL,
                file_size INT UNSIGNED NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_gm_lookup (group_id, created_at, id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );
    }
}

?>
