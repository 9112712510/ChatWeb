<?php

function ensure_presence_table(mysqli $conn): void
{
    $conn->query(
        "CREATE TABLE IF NOT EXISTS user_presence (
            user_id INT UNSIGNED NOT NULL PRIMARY KEY,
            last_seen TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
}

?>
