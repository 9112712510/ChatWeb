<?php
require_once "common.php";
send_cors_headers();
handle_preflight();
require_method("POST");
start_json_session();

require_once "db.php";

$data = read_json_input();
$name = trim((string)($data["name"] ?? ""));
$email = strtolower(trim((string)($data["email"] ?? "")));
$password = (string)($data["password"] ?? "");

if ($name === "" || $email === "" || $password === "") {
    send_json([
        "status" => "error",
        "message" => "Name, email and password are required",
    ], 422);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    send_json([
        "status" => "error",
        "message" => "Invalid email format",
    ], 422);
}

if (strlen($password) < 6) {
    send_json([
        "status" => "error",
        "message" => "Password must be at least 6 characters",
    ], 422);
}

$checkStmt = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
$checkStmt->bind_param("s", $email);
$checkStmt->execute();
$exists = $checkStmt->get_result()->fetch_assoc();
$checkStmt->close();

if ($exists) {
    send_json([
        "status" => "error",
        "message" => "Email already registered",
    ], 409);
}

$passwordHash = password_hash($password, PASSWORD_DEFAULT);

$insertStmt = $conn->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
$insertStmt->bind_param("sss", $name, $email, $passwordHash);
$insertStmt->execute();
$userId = (int)$insertStmt->insert_id;
$insertStmt->close();

$_SESSION["user_id"] = (int)$userId;
$_SESSION["user_name"] = $name;

send_json([
    "status" => "success",
    "message" => "Registration successful",
    "data" => [
        "user" => [
            "id" => $userId,
            "name" => $name,
            "email" => $email,
        ],
    ],
], 201);
?>