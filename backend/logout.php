<?php
require_once "common.php";
send_cors_headers();
handle_preflight();
require_method("POST");
start_json_session();

$_SESSION = [];

if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        "",
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

session_destroy();

send_json([
    "status" => "success",
    "message" => "Logged out",
]);
?>
