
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
            comments.id,
            comments.movie_title,
            comments.comment,
            comments.created_at,
            users.username,
            users.avatar_url
         FROM comments
         INNER JOIN users ON users.id = comments.user_id
         WHERE comments.movie_title = ?
         ORDER BY comments.created_at DESC"
    );

    $stmt->execute([$movieTitle]);

    respond([
        "success" => true,
        "comments" => $stmt->fetchAll()
    ]);
}


if ($method === "POST") {

    $userId = $_SESSION["user_id"] ?? null;

    if (!$userId) {
        respond(["error" => "You must be logged in."], 401);
    }

    $data = getInput();

    $action = $data["action"] ?? "add";

    if ($action === "delete") {

        $commentId = filter_var(
            $data["comment_id"] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$commentId || $commentId < 1) {
            respond(["error" => "Invalid comment ID."], 400);
        }

        $stmt = $pdo->prepare(
            "DELETE FROM comments
             WHERE id = ? AND user_id = ?"
        );

        $stmt->execute([$commentId, $userId]);

        respond([
            "success" => true,
            "message" => "Comment deleted."
        ]);
    }

    if ($action !== "add") {
        respond(["error" => "Invalid action."], 400);
    }

    $movieTitle = trim($data["movie_title"] ?? "");
    $comment = trim($data["comment"] ?? "");

    if (!is_string($movieTitle) || $movieTitle === "" || strlen($movieTitle) > 255) {
        respond(["error" => "Invalid movie title."], 400);
    }

    if (!is_string($comment) || $comment === "" || mb_strlen($comment) > 2000) {
        respond(["error" => "Comment must contain 1-2000 characters."], 400);
    }

    $stmt = $pdo->prepare(
        "INSERT INTO comments (user_id, movie_title, comment)
         VALUES (?, ?, ?)"
    );

    $stmt->execute([
        $userId,
        $movieTitle,
        $comment
    ]);

    respond([
        "success" => true,
        "message" => "Comment added successfully."
    ], 201);
}

respond(["error" => "Method not allowed."], 405);