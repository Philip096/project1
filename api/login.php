
<?php

require_once __DIR__ . "/config.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    respond(["error" => "Method not allowed."], 405);
}

$data = getInput();

$identity = trim($data["identity"] ?? "");
$password = $data["password"] ?? "";

if ($identity === "" || !is_string($password) || $password === "") {
    respond(["error" => "Please enter your username/email and password."], 400);
}

if (strlen($identity) > 190 || strlen($password) > 72) {
    respond(["error" => "Invalid login details."], 400);
}

$stmt = $pdo->prepare(
    "SELECT id, username, email, password_hash
     FROM users
     WHERE username = ? OR email = ?
     LIMIT 1"
);

$stmt->execute([$identity, $identity]);

$user = $stmt->fetch();

if (!$user || !password_verify($password, $user["password_hash"])) {
    respond(["error" => "Incorrect username/email or password."], 401);
}

session_regenerate_id(true);

$_SESSION["user_id"] = (int)$user["id"];

respond([
    "success" => true,
    "message" => "Login successful.",
    "user" => [
        "id" => (int)$user["id"],
        "username" => $user["username"],
        "email" => $user["email"]
    ]
]);