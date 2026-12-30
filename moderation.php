
<?php
require_once __DIR__ . '/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Check admin permission
$stmt = $pdo->prepare(
    "SELECT Role FROM FilmUser WHERE UserID = ?"
);
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

if (!$user || $user['Role'] !== 'admin') {
    http_response_code(403);
    exit("Access denied. Admins only.");
}

// CSRF protection
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';

// Delete review or comment
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        exit("Invalid security token.");
    }

    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    $type = $_POST['type'] ?? '';

    if ($id && $type === 'review') {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                "DELETE FROM FilmComment WHERE ReviewID = ?"
            );
            $stmt->execute([$id]);

            $stmt = $pdo->prepare(
                "DELETE FROM Review WHERE ReviewID = ?"
            );
            $stmt->execute([$id]);

            $pdo->commit();
            $message = "Review deleted successfully.";

        } catch (Exception $e) {
            $pdo->rollBack();
            $message = "Could not delete review.";
        }

    } elseif ($id && $type === 'comment') {

        $stmt = $pdo->prepare(
            "DELETE FROM FilmComment WHERE CommentID = ?"
        );
        $stmt->execute([$id]);

        $message = "Comment deleted successfully.";
    }
}

// Get all reviews
$reviews = $pdo->query(
    "SELECT Review.ReviewID, Review.Rating,
            Review.ReviewText, Review.CreatedAt,
            Movie.MovieName, FilmUser.Name
     FROM Review
     JOIN Movie ON Review.MovieID = Movie.MovieID
     JOIN FilmUser ON Review.UserID = FilmUser.UserID
     ORDER BY Review.CreatedAt DESC"
)->fetchAll();

// Get all comments
$comments = $pdo->query(
    "SELECT FilmComment.CommentID,
            FilmComment.CommentText,
            FilmComment.CreatedAt,
            Movie.MovieName,
            FilmUser.Name
     FROM FilmComment
     JOIN Review ON FilmComment.ReviewID = Review.ReviewID
     JOIN Movie ON Review.MovieID = Movie.MovieID
     JOIN FilmUser ON FilmComment.UserID = FilmUser.UserID
     ORDER BY FilmComment.CreatedAt DESC"
)->fetchAll();

function safe($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Moderation</title>

    <style>
        body {
            background: #101522;
            color: white;
            font-family: Arial, sans-serif;
            padding: 30px;
        }

        h1, h2 {
            color: #ffbd35;
        }

        .item {
            background: #202d43;
            padding: 20px;
            margin: 15px 0;
            border-radius: 10px;
        }

        button {
            background: #e53935;
            color: white;
            padding: 10px 16px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        a {
            color: #ffbd35;
        }

        .message {
            color: lightgreen;
        }
    </style>
</head>

<body>

<h1>Admin Moderation Panel</h1>

<p><a href="index.php">Back to Home</a></p>

<?php if ($message): ?>
    <p class="message"><?= safe($message) ?></p>
<?php endif; ?>

<h2>Manage Reviews</h2>

<?php if (!$reviews): ?>
    <p>No reviews found.</p>
<?php endif; ?>

<?php foreach ($reviews as $review): ?>
    <div class="item">

        <h3><?= safe($review['MovieName']) ?></h3>

        <p>Reviewer: <?= safe($review['Name']) ?></p>

        <p>Rating: <?= safe($review['Rating']) ?>/10</p>

        <p><?= nl2br(safe($review['ReviewText'])) ?></p>

        <p>Date: <?= safe($review['CreatedAt']) ?></p>

        <form method="POST"
              onsubmit="return confirm('Delete this review?');">

            <input type="hidden" name="csrf_token"
                   value="<?= safe($_SESSION['csrf_token']) ?>">

            <input type="hidden" name="id"
                   value="<?= (int)$review['ReviewID'] ?>">

            <input type="hidden" name="type" value="review">

            <button type="submit">Delete Review</button>
        </form>

    </div>
<?php endforeach; ?>

<h2>Manage Comments</h2>

<?php if (!$comments): ?>
    <p>No comments found.</p>
<?php endif; ?>

<?php foreach ($comments as $comment): ?>
    <div class="item">

        <h3><?= safe($comment['MovieName']) ?></h3>

        <p>Comment by: <?= safe($comment['Name']) ?></p>

        <p><?= nl2br(safe($comment['CommentText'])) ?></p>

        <p>Date: <?= safe($comment['CreatedAt']) ?></p>

        <form method="POST"
              onsubmit="return confirm('Delete this comment?');">

            <input type="hidden" name="csrf_token"
                   value="<?= safe($_SESSION['csrf_token']) ?>">

            <input type="hidden" name="id"
                   value="<?= (int)$comment['CommentID'] ?>">

            <input type="hidden" name="type" value="comment">

            <button type="submit">Delete Comment</button>
        </form>

    </div>
<?php endforeach; ?>

</body>
</html>
