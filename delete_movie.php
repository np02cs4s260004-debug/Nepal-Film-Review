<?php
require_once __DIR__ . '/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Check admin permission from database
$stmt = $pdo->prepare(
    "SELECT Role FROM FilmUser WHERE UserID = ?"
);
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

if (!$user || $user['Role'] !== 'admin') {
    http_response_code(403);
    exit('Access denied. Admin only.');
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    exit('Invalid movie ID.');
}

$stmt = $pdo->prepare(
    "SELECT MovieID, MovieName FROM Movie WHERE MovieID = ?"
);
$stmt->execute([$id]);
$movie = $stmt->fetch();

if (!$movie) {
    exit('Movie not found.');
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        exit('Invalid security token.');
    }

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare(
            "DELETE FilmComment
             FROM FilmComment
             INNER JOIN Review
             ON FilmComment.ReviewID = Review.ReviewID
             WHERE Review.MovieID = ?"
        );
        $stmt->execute([$id]);

        $stmt = $pdo->prepare(
            "DELETE FROM Review WHERE MovieID = ?"
        );
        $stmt->execute([$id]);

        $stmt = $pdo->prepare(
            "DELETE FROM Watchlist WHERE MovieID = ?"
        );
        $stmt->execute([$id]);

        $stmt = $pdo->prepare(
            "DELETE FROM Movie WHERE MovieID = ?"
        );
        $stmt->execute([$id]);

        $pdo->commit();

        header('Location: movies.php');
        exit;

    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        $message = 'Unable to delete movie.';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Delete Movie</title>
</head>
<body>

<h1>Delete Movie</h1>

<p>
    Are you sure you want to delete:
    <strong><?= htmlspecialchars($movie['MovieName']) ?></strong>?
</p>

<p><?= htmlspecialchars($message) ?></p>

<form method="POST">
    <input type="hidden" name="csrf_token"
           value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

    <button type="submit">Yes, Delete Movie</button>
    <a href="movies.php">Cancel</a>
</form>

</body>
</html>