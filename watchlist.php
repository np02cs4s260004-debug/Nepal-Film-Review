
<?php
require_once __DIR__ . '/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$userID = $_SESSION['user_id'];

// Remove movie from watchlist
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_id'])) {

    $movieID = filter_input(INPUT_POST, 'remove_id', FILTER_VALIDATE_INT);

    if ($movieID) {
        $stmt = $pdo->prepare(
            "DELETE FROM Watchlist
             WHERE UserID = ? AND MovieID = ?"
        );

        $stmt->execute([$userID, $movieID]);
    }

    header('Location: watchlist.php');
    exit;
}

// Get user's watchlist
$stmt = $pdo->prepare(
    "SELECT Movie.MovieID,
            Movie.MovieName,
            Movie.ReleaseYear,
            Movie.Description,
            Movie.Rating,
            Genre.GenreName
     FROM Watchlist
     INNER JOIN Movie ON Watchlist.MovieID = Movie.MovieID
     LEFT JOIN Genre ON Movie.GenreID = Genre.GenreID
     WHERE Watchlist.UserID = ?
     ORDER BY Watchlist.AddedAt DESC"
);

$stmt->execute([$userID]);
$movies = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Watchlist - Nepal Film Review</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #101522;
            color: white;
            margin: 0;
            padding: 25px;
        }

        .container {
            max-width: 1000px;
            margin: auto;
        }

        h1 {
            color: #ffbd35;
        }

        .movie {
            background: #202c40;
            padding: 20px;
            margin: 15px 0;
            border-radius: 10px;
        }

        .movie h2 {
            color: #ffbd35;
        }

        a {
            color: #ffbd35;
        }

        button {
            background: #d93636;
            color: white;
            padding: 10px 15px;
            border: none;
            cursor: pointer;
        }
    </style>
</head>

<body>

<div class="container">

    <p>
        <a href="index.php">Home</a> |
        <a href="movies.php">Movies</a>
    </p>

    <h1>My Watchlist</h1>

    <?php if (count($movies) > 0): ?>

        <?php foreach ($movies as $movie): ?>

            <div class="movie">

                <h2>
                    <?= htmlspecialchars($movie['MovieName']) ?>
                </h2>

                <p>
                    Year:
                    <?= htmlspecialchars($movie['ReleaseYear']) ?>
                </p>

                <p>
                    Genre:
                    <?= htmlspecialchars($movie['GenreName'] ?? 'Not specified') ?>
                </p>

                <p>
                    Rating:
                    <?= htmlspecialchars($movie['Rating'] ?? 'Not rated') ?>/10
                </p>

                <p>
                    <?= htmlspecialchars($movie['Description'] ?? '') ?>
                </p>

                <p>
                    <a href="movie.php?id=<?= (int)$movie['MovieID'] ?>">
                        View Details
                    </a>
                </p>

                <form method="POST">
                    <input
                        type="hidden"
                        name="remove_id"
                        value="<?= (int)$movie['MovieID'] ?>"
                    >

                    <button type="submit">Remove from Watchlist</button>
                </form>

            </div>

        <?php endforeach; ?>

    <?php else: ?>

        <p>Your watchlist is empty.</p>
        <p><a href="movies.php">Explore Movies</a></p>

    <?php endif; ?>

</div>

</body>
</html>
