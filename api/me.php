
<?php

require_once __DIR__ . "/config.php";

if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    respond(["error" => "Method not allowed."], 405);
}

if (!isset($_SESSION["user_id"])) {
    respond([
        "loggedIn" => false,
        "user" => null
    ]);
}

$stmt = $pdo->prepare(
    "SELECT id, username, email, avatar_url, created_at
     FROM users
     WHERE id = ?
     LIMIT 1"
);

$stmt->execute([$_SESSION["user_id"]]);

$user = $stmt->fetch();

if (!$user) {
    $_SESSION = [];
    session_destroy();

    respond([
        "loggedIn" => false,
        "user" => null
    ]);
}

respond([
    "loggedIn" => true,
    "user" => $user
]);