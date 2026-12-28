
<?php

require_once __DIR__ . "/config.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    respond(["error" => "Method not allowed."], 405);
}

$data = getInput();

$username = trim($data["username"] ?? "");
$email = trim($data["email"] ?? "");
$password = $data["password"] ?? "";

if (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $username)) {
    respond(["error" => "Username must contain 3-30 letters, numbers or underscores."], 400);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
    respond(["error" => "Invalid email address."], 400);
}

if (!is_string($password) || strlen($password) < 8 || strlen($password) > 72) {
    respond(["error" => "Password must be between 8 and 72 bytes."], 400);
}

$passwordHash = password_hash($password, PASSWORD_DEFAULT);

try {
    $stmt = $pdo->prepare(
        "INSERT INTO users (username, email, password_hash)
         VALUES (?, ?, ?)"
    );

    $stmt->execute([$username, $email, $passwordHash]);

    $userId = (int)$pdo->lastInsertId();

    session_regenerate_id(true);
    $_SESSION["user_id"] = $userId;

    respond([
        "success" => true,
        "message" => "Account created successfully.",
        "user" => [
            "id" => $userId,
            "username" => $username,
            "email" => $email
        ]
    ], 201);

} catch (PDOException $e) {
    if ($e->getCode() === "23000") {
        respond(["error" => "Username or email is already in use."], 409);
    }

    respond(["error" => "Registration failed."], 500);
}