
<?php

require_once __DIR__ . "/config.php";

$userId = $_SESSION["user_id"] ?? null;

if (!$userId) {
    respond(["error" => "You must be logged in."], 401);
}

if ($_SERVER["REQUEST_METHOD"] === "GET") {

    $stmt = $pdo->prepare(
        "SELECT movie_title, created_at
         FROM favorites
         WHERE user_id = ?
         ORDER BY created_at DESC"
    );

    $stmt->execute([$userId]);

    respond([
        "success" => true,
        "favorites" => $stmt->fetchAll()
    ]);
}


if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $data = getInput();

    $action = $data["action"] ?? "";
    $movieTitle = trim($data["movie_title"] ?? "");

    if (!is_string($movieTitle) || $movieTitle === "" || strlen($movieTitle) > 255) {
        respond(["error" => "Invalid movie title."], 400);
    }

    if ($action === "add") {

        $stmt = $pdo->prepare(
            "INSERT INTO favorites (user_id, movie_title)
             VALUES (?, ?)
             ON DUPLICATE KEY UPDATE movie_title = VALUES(movie_title)"
        );

        $stmt->execute([$userId, $movieTitle]);

        respond([
            "success" => true,
            "message" => "Movie added to favorites."
        ]);
    }

    if ($action === "remove") {

        $stmt = $pdo->prepare(
            "DELETE FROM favorites
             WHERE user_id = ? AND movie_title = ?"
        );

        $stmt->execute([$userId, $movieTitle]);

        respond([
            "success" => true,
            "message" => "Movie removed from favorites."
        ]);
    }

    respond(["error" => "Invalid action."], 400);
}

respond(["error" => "Method not allowed."], 405);