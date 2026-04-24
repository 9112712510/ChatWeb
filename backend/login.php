<?php
require_once "common.php";
send_cors_headers();
handle_preflight();
require_method("POST");
start_json_session();

require_once "db.php";

$data = read_json_input();
$login = strtolower(trim((string)($data["email"] ?? "")));
$password = (string)($data["password"] ?? "");

if ($login === "" || $password === "") {
    send_json([
        "status" => "error",
        "message" => "Email/username and password are required",
    ], 422);
}

$stmt = $conn->prepare(
    "SELECT id, name, email, password
     FROM users
     WHERE LOWER(email) = ? OR LOWER(name) = ?
     LIMIT 1"
);
$stmt->bind_param("ss", $login, $login);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    send_json([
        "status" => "error",
        "message" => "Invalid credentials",
    ], 401);
}

$storedPassword = (string)$user["password"];
$passwordOk = password_verify($password, $storedPassword);

// Legacy support: some seeded/manual rows may still have plain-text passwords.
if (!$passwordOk && hash_equals($storedPassword, $password)) {
    $passwordOk = true;
    $upgradeStmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ? LIMIT 1");
    $newHash = password_hash($password, PASSWORD_DEFAULT);
    $userIdForUpgrade = (int)$user["id"];
    $upgradeStmt->bind_param("si", $newHash, $userIdForUpgrade);
    $upgradeStmt->execute();
    $upgradeStmt->close();
}

if (!$passwordOk) {
    send_json([
        "status" => "error",
        "message" => "Invalid credentials",
    ], 401);
}

$_SESSION["user_id"] = (int)$user["id"];
$_SESSION["user_name"] = (string)$user["name"];

send_json([
    "status" => "success",
    "message" => "Login successful",
    "data" => [
        "user" => [
            "id" => (int)$user["id"],
            "name" => (string)$user["name"],
            "email" => (string)$user["email"],
        ],
    ],
]);
?>