<?php
function send_cors_headers(): void
{
    $origin = $_SERVER["HTTP_ORIGIN"] ?? "";
    $isLocalhostOrigin = preg_match("/^https?:\/\/(localhost|127\.0\.0\.1)(:\d+)?$/", $origin) === 1;
    // Common static hosts for the React build (add your custom domain pattern if needed).
    $isNetlify = preg_match("/^https:\/\/[a-z0-9-]+\.netlify\.app$/i", $origin) === 1;
    $isVercel = preg_match("/^https:\/\/[a-z0-9-]+\.vercel\.app$/i", $origin) === 1;
    if ($isLocalhostOrigin || $isNetlify || $isVercel) {
        header("Access-Control-Allow-Origin: " . $origin);
        header("Vary: Origin");
    }

    header("Access-Control-Allow-Credentials: true");
    header("Access-Control-Allow-Headers: Content-Type, Accept");
    header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
    header("Content-Type: application/json");
}

function handle_preflight(): void
{
    if (($_SERVER["REQUEST_METHOD"] ?? "") === "OPTIONS") {
        http_response_code(204);
        exit;
    }
}

function start_json_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

function send_json(array $payload, int $statusCode = 200): void
{
    http_response_code($statusCode);
    echo json_encode($payload);
    exit;
}

function require_method(string $expectedMethod): void
{
    $actualMethod = $_SERVER["REQUEST_METHOD"] ?? "";
    if ($actualMethod !== $expectedMethod) {
        send_json([
            "status" => "error",
            "message" => "Method not allowed",
        ], 405);
    }
}

function read_json_input(): array
{
    $raw = file_get_contents("php://input");
    if ($raw === false || $raw === "") {
        return [];
    }

    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        send_json([
            "status" => "error",
            "message" => "Invalid JSON payload",
        ], 400);
    }

    return $decoded;
}

function require_auth_user_id(): int
{
    $userId = $_SESSION["user_id"] ?? null;
    if (is_string($userId) && ctype_digit($userId)) {
        $userId = (int)$userId;
        $_SESSION["user_id"] = $userId;
    }

    if (!is_int($userId) || $userId <= 0) {
        send_json([
            "status" => "error",
            "message" => "Unauthorized",
        ], 401);
    }

    return $userId;
}
?>
