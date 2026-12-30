
<?php
require_once __DIR__ . '/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function safe($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$loggedIn = isset($_SESSION['user_id']);
$userID = $loggedIn ? (int)$_SESSION['user_id'] : 0;
$isAdmin = false;

// Check admin permission from database
if ($loggedIn) {
    $stmt = $pdo->prepare(
        "SELECT Role FROM FilmUser WHERE UserID = ?"
    );
    $stmt->execute([$userID]);
    $currentUser = $stmt->fetch();

    $isAdmin = $currentUser && $currentUser['Role'] === 'admin';
}

// Create CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$movieID = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$movieID) {
    exit('Invalid movie ID.');
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!$loggedIn) {
        header('Location: login.php');
        exit;
    }

    // CSRF security check
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        exit('Invalid security token.');
    }

    // Add movie to watchlist
    if (isset($_POST['save_movie'])) {

        $check = $pdo->prepare(
            "SELECT WatchlistID FROM Watchlist
             WHERE UserID = ? AND MovieID = ?"
        );
        $check->execute([$userID, $movieID]);

        if (!$check->fetch()) {
            $stmt = $pdo->prepare(
                "INSERT INTO Watchlist (UserID, MovieID)
                 VALUES (?, ?)"
            );
            $stmt->execute([$userID, $movieID]);
            $message = 'Movie added to your watchlist.';
        } else {
            $message = 'This movie is already in your watchlist.';
        }
    }

    // Submit review
    if (isset($_POST['submit_review'])) {

        $rating = filter_input(
            INPUT_POST,
            'rating',
            FILTER_VALIDATE_INT
        );

        $reviewText = trim($_POST['review_text'] ?? '');

        if ($rating === false || $rating === null ||
            $rating < 1 || $rating > 5 || $reviewText === '') {

            $message = 'Please enter a valid rating and review.';

        } else {

            $stmt = $pdo->prepare(
                "INSERT INTO Review
                 (MovieID, UserID, Rating, ReviewText)
                 VALUES (?, ?, ?, ?)"
            );

            $stmt->execute([
                $movieID,
                $userID,
                $rating,
                $reviewText
            ]);

            header("Location: movie.php?id=" . $movieID);
            exit;
        }
    }

    // Submit comment
    if (isset($_POST['submit_comment'])) {

        $reviewID = filter_input(
            INPUT_POST,
            'review_id',
            FILTER_VALIDATE_INT
        );

        $commentText = trim($_POST['comment_text'] ?? '');

        if (!$reviewID || $commentText === '') {

            $message = 'Please enter a valid comment.';

        } else {

            $check = $pdo->prepare(
                "SELECT ReviewID FROM Review
                 WHERE ReviewID = ? AND MovieID = ?"
            );
            $check->execute([$reviewID, $movieID]);

            if ($check->fetch()) {

                $stmt = $pdo->prepare(
                    "INSERT INTO FilmComment
                     (ReviewID, UserID, CommentText)
                     VALUES (?, ?, ?)"
                );

                $stmt->execute([
                    $reviewID,
                    $userID,
                    $commentText
                ]);

                header("Location: movie.php?id=" . $movieID);
                exit;

            } else {
                $message = 'Review not found.';
            }
        }
    }
}

// Get movie details
$stmt = $pdo->prepare(
    "SELECT Movie.*, Genre.GenreName
     FROM Movie
     LEFT JOIN Genre ON Movie.GenreID = Genre.GenreID
     WHERE Movie.MovieID = ?"
);
$stmt->execute([$movieID]);
$movie = $stmt->fetch();

if (!$movie) {
    exit('Movie not found.');
}

// Get reviews
$stmt = $pdo->prepare(
    "SELECT Review.*, FilmUser.Name
     FROM Review
     LEFT JOIN FilmUser ON Review.UserID = FilmUser.UserID
     WHERE Review.MovieID = ?
     ORDER BY Review.CreatedAt DESC"
);
$stmt->execute([$movieID]);
$reviews = $stmt->fetchAll();

// Get comments
$stmt = $pdo->prepare(
    "SELECT FilmComment.*, FilmUser.Name
     FROM FilmComment
     LEFT JOIN FilmUser ON FilmComment.UserID = FilmUser.UserID
     INNER JOIN Review ON FilmComment.ReviewID = Review.ReviewID
     WHERE Review.MovieID = ?
     ORDER BY FilmComment.CreatedAt ASC"
);
$stmt->execute([$movieID]);
$comments = $stmt->fetchAll();

$commentsByReview = [];

foreach ($comments as $comment) {
    $commentsByReview[$comment['ReviewID']][] = $comment;
}

// Check watchlist
$inWatchlist = false;

if ($loggedIn) {
    $stmt = $pdo->prepare(
        "SELECT WatchlistID FROM Watchlist
         WHERE UserID = ? AND MovieID = ?"
    );
    $stmt->execute([$userID, $movieID]);
    $inWatchlist = (bool)$stmt->fetch();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title><?= safe($movie['MovieName']) ?> - Nepal Film Review</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #111522;
    color: white;
}

nav {
    background: #1c2638;
    padding: 20px 7%;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

nav a {
    color: white;
    text-decoration: none;
    margin-left: 18px;
}

.container {
    width: 86%;
    max-width: 1100px;
    margin: 35px auto;
}

h1, h2 {
    color: #ffbd35;
}

.section {
    background: #202c40;
    padding: 25px;
    margin-top: 22px;
    border-radius: 12px;
}

button, .btn {
    display: inline-block;
    background: #ffbd35;
    color: #111522;
    padding: 12px 18px;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    text-decoration: none;
    font-weight: bold;
}

input, select, textarea {
    width: 100%;
    padding: 12px;
    margin: 8px 0 16px;
    border-radius: 6px;
    border: 1px solid #aaa;
}

textarea {
    min-height: 100px;
}

.review, .comment {
    background: #2b3950;
    padding: 15px;
    margin: 15px 0;
    border-radius: 8px;
}

.comment {
    margin-left: 20px;
}

.message {
    background: #334b3d;
    padding: 12px;
    border-radius: 6px;
}
</style>
</head>

<body>

<nav>
    <strong>🎬 Nepal Film Review</strong>

    <div>
        <a href="index.php">Home</a>
        <a href="movies.php">Movies</a>
        <a href="watchlist.php">My Watchlist</a>

        <?php if ($loggedIn): ?>
            <a href="logout.php">Logout</a>
        <?php else: ?>
            <a href="login.php">Login</a>
        <?php endif; ?>
    </div>
</nav>

<div class="container">

    <p>
        <a href="index.php">Home</a> |
        <a href="movies.php">Movies</a>
    </p>

    <h1><?= safe($movie['MovieName']) ?></h1>

    <div class="section">

        <p>
            <strong>Release Year:</strong>
            <?= safe($movie['ReleaseYear']) ?>
        </p>

        <p>
            <strong>Genre:</strong>
            <?= safe($movie['GenreName'] ?? 'Unknown') ?>
        </p>

        <p>
            <strong>Rating:</strong>
            <?= safe($movie['Rating']) ?>
        </p>

        <h2>Description</h2>

        <p><?= safe($movie['Description']) ?></p>

        <?php if ($isAdmin): ?>
            <p>
                <a class="btn"
                   href="edit_movie.php?id=<?= (int)$movie['MovieID'] ?>">
                    Edit Movie
                </a>

                <a class="btn"
                   href="delete_movie.php?id=<?= (int)$movie['MovieID'] ?>">
                    Delete Movie
                </a>
            </p>
        <?php endif; ?>

    </div>

    <?php if ($message !== ''): ?>
        <p class="message"><?= safe($message) ?></p>
    <?php endif; ?>

    <div class="section">

        <h2>My Watchlist</h2>

        <?php if ($loggedIn): ?>

            <?php if ($inWatchlist): ?>
                <p>This movie is already in your watchlist.</p>
                <a class="btn" href="watchlist.php">View Watchlist</a>
            <?php else: ?>
                <form method="POST">
                    <input type="hidden" name="csrf_token"
                        value="<?= safe($_SESSION['csrf_token']) ?>">

                    <button type="submit" name="save_movie">
                        Add to My Watchlist
                    </button>
                </form>
            <?php endif; ?>

        <?php else: ?>
            <p><a href="login.php">Login</a> to add this movie to your watchlist.</p>
        <?php endif; ?>

    </div>

    <div class="section">

        <h2>Write a Review</h2>

        <?php if ($loggedIn): ?>

            <form method="POST">

                <input type="hidden" name="csrf_token"
                    value="<?= safe($_SESSION['csrf_token']) ?>">

                <label>Rating (1 to 5)</label>

                <select name="rating" required>
                    <option value="">Select Rating</option>
                    <option value="1">1 - Poor</option>
                    <option value="2">2 - Fair</option>
                    <option value="3">3 - Good</option>
                    <option value="4">4 - Very Good</option>
                    <option value="5">5 - Excellent</option>
                </select>

                <label>Your Review</label>

                <textarea name="review_text" required
                    placeholder="Write your review here..."></textarea>

                <button type="submit" name="submit_review">
                    Submit Review
                </button>

            </form>

        <?php else: ?>

            <p><a href="login.php">Login</a> to write a review.</p>

        <?php endif; ?>

    </div>

    <div class="section">

        <h2>Previous Reviews</h2>

        <?php if (count($reviews) > 0): ?>

            <?php foreach ($reviews as $review): ?>

                <div class="review">

                    <h3><?= safe($review['Name'] ?? 'User') ?></h3>

                    <p>
                        ⭐ Rating:
                        <?= safe($review['Rating']) ?>/5
                    </p>

                    <p><?= safe($review['ReviewText']) ?></p>

                    <h3>Comments</h3>

                    <?php
                    $reviewComments =
                        $commentsByReview[$review['ReviewID']] ?? [];
                    ?>

                    <?php foreach ($reviewComments as $comment): ?>

                        <div class="comment">
                            <strong>
                                <?= safe($comment['Name'] ?? 'User') ?>
                            </strong>

                            <p><?= safe($comment['CommentText']) ?></p>
                        </div>

                    <?php endforeach; ?>

                    <?php if ($loggedIn): ?>

                        <form method="POST">

                            <input type="hidden" name="csrf_token"
                                value="<?= safe($_SESSION['csrf_token']) ?>">

                            <input type="hidden" name="review_id"
                                value="<?= (int)$review['ReviewID'] ?>">

                            <textarea name="comment_text"
                                placeholder="Write a comment..."
                                required></textarea>

                            <button type="submit" name="submit_comment">
                                Submit Comment
                            </button>

                        </form>

                    <?php else: ?>

                        <p><a href="login.php">Login</a> to comment.</p>

                    <?php endif; ?>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <p>No reviews yet.</p>

        <?php endif; ?>

    </div>

</div>

</body>
</html>
