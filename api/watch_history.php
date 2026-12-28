
<?php

require_once __DIR__ . "/config.php";

$userId = $_SESSION["user_id"] ?? null;

if (!$userId) {
    respond(["error" => "You must be logged in."], 401);
}

if ($_SERVER["REQUEST_METHOD"] === "GET") {

    $stmt = $pdo->prepare(
        "SELECT movie_title, created_at
         FROM watch_history
         WHERE user_id = ?
         ORDER BY created_at DESC"
    );

    $stmt->execute([$userId]);

    respond([
        "success" => true,
        "history" => $stmt->fetchAll()
    ]);
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $data = getInput();

    $movieTitle = trim($data["movie_title"] ?? "");

    if (!is_string($movieTitle) || $movieTitle === "" || strlen($movieTitle) > 255) {
        respond(["error" => "Invalid movie title."], 400);
    }

    $stmt = $pdo->prepare(
        "INSERT INTO watch_history (user_id, movie_title)
         VALUES (?, ?)"
    );

    $stmt->execute([$userId, $movieTitle]);

    respond([
        "success" => true,
        "message" => "Movie added to watch history."
    ]);
}

respond(["error" => "Method not allowed."], 405);
