
<?php

require_once __DIR__ . "/config.php";

$method = $_SERVER["REQUEST_METHOD"];

if ($method === "GET") {

    $movieTitle = trim($_GET["movie_title"] ?? "");

    if ($movieTitle === "" || strlen($movieTitle) > 255) {
        respond(["error" => "Invalid movie title."], 400);
    }

    $stmt = $pdo->prepare(
        "SELECT
            reviews.id,
            reviews.movie_title,
            reviews.rating,
            reviews.comment,
            reviews.created_at,
            reviews.updated_at,
            users.username,
            users.avatar_url
         FROM reviews
         INNER JOIN users ON users.id = reviews.user_id
         WHERE reviews.movie_title = ?
         ORDER BY reviews.created_at DESC"
    );

    $stmt->execute([$movieTitle]);

    respond([
        "success" => true,
        "reviews" => $stmt->fetchAll()
    ]);
}


if ($method === "POST") {

    $userId = $_SESSION["user_id"] ?? null;

    if (!$userId) {
        respond(["error" => "You must be logged in."], 401);
    }

    $data = getInput();

    $action = $data["action"] ?? "save";
    $movieTitle = trim($data["movie_title"] ?? "");

    if (!is_string($movieTitle) || $movieTitle === "" || strlen($movieTitle) > 255) {
        respond(["error" => "Invalid movie title."], 400);
    }

    if ($action === "delete") {

        $reviewId = filter_var(
            $data["review_id"] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$reviewId || $reviewId < 1) {
            respond(["error" => "Invalid review ID."], 400);
        }

        $stmt = $pdo->prepare(
            "DELETE FROM reviews
             WHERE id = ? AND user_id = ?"
        );

        $stmt->execute([$reviewId, $userId]);

        respond([
            "success" => true,
            "message" => "Review deleted."
        ]);
    }

    if ($action !== "save") {
        respond(["error" => "Invalid action."], 400);
    }

    $rating = filter_var(
        $data["rating"] ?? null,
        FILTER_VALIDATE_INT
    );

    $comment = trim($data["comment"] ?? "");

    if ($rating === false || $rating < 1 || $rating > 5) {
        respond(["error" => "Rating must be between 1 and 5."], 400);
    }

    if (!is_string($comment) || $comment === "" || mb_strlen($comment) > 3000) {
        respond(["error" => "Review must contain 1-3000 characters."], 400);
    }

    $stmt = $pdo->prepare(
        "INSERT INTO reviews
            (user_id, movie_title, rating, comment)
         VALUES (?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE
            rating = VALUES(rating),
            comment = VALUES(comment)"
    );

    $stmt->execute([
        $userId,
        $movieTitle,
        $rating,
        $comment
    ]);

    respond([
        "success" => true,
        "message" => "Review saved successfully."
    ]);
}

respond(["error" => "Method not allowed."], 405);