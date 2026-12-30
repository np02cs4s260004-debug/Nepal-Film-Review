
<?php
require_once __DIR__ . '/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$loggedIn = isset($_SESSION['user_id']);
$userName = $_SESSION['name'] ?? '';
$isAdmin = false;

// Check whether logged-in user is admin
if ($loggedIn) {
    $roleStmt = $pdo->prepare(
        "SELECT Role FROM FilmUser WHERE UserID = ?"
    );
    $roleStmt->execute([$_SESSION['user_id']]);
    $userRole = $roleStmt->fetch(PDO::FETCH_ASSOC);

    $isAdmin = $userRole && $userRole['Role'] === 'admin';
}

$sql = "SELECT Movie.MovieID, Movie.MovieName,
               Movie.ReleaseYear, Movie.Description,
               Movie.Rating, Genre.GenreName
        FROM Movie
        LEFT JOIN Genre ON Movie.GenreID = Genre.GenreID
        ORDER BY Movie.MovieID DESC
        LIMIT 8";

$stmt = $pdo->query($sql);
$movies = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nepal Film Review</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f4f4;
            margin: 0;
            color: #222;
        }

        header {
            background: #222;
            color: white;
            padding: 25px;
            text-align: center;
        }

        nav {
            background: #333;
            padding: 15px;
            text-align: center;
        }

        nav a {
            color: white;
            margin: 10px;
            text-decoration: none;
        }

        main {
            max-width: 1100px;
            margin: 25px auto;
            padding: 20px;
            background: white;
        }

        .movies {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
        }

        .movie {
            background: #f2f2f2;
            padding: 20px;
            border-radius: 8px;
        }

        .movie a {
            display: inline-block;
            background: #222;
            color: white;
            padding: 10px 15px;
            text-decoration: none;
            border-radius: 5px;
        }
    </style>
</head>

<body>

<header>
    <h1>Nepal Film Review</h1>
    <p>Discover and review Nepali movies</p>
</header>

<nav>
    <a href="index.php">Home</a>
    <a href="movies.php">Movies</a>
    <a href="watchlist.php">My Watchlist</a>

    <?php if ($isAdmin): ?>
        <a href="moderation.php">Admin Moderation</a>
    <?php endif; ?>

    <?php if ($loggedIn): ?>
        <span style="color:white;">
            Welcome, <?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?>
        </span>
        <a href="logout.php">Logout</a>
    <?php else: ?>
        <a href="login.php">Login</a>
        <a href="register.php">Register</a>
    <?php endif; ?>
</nav>

<main>
    <h2>Welcome to Nepal Film Review</h2>
    <p>Explore Nepali films, read reviews and share your opinions.</p>

    <h2>Popular Nepali Movies</h2>

    <div class="movies">

        <?php if (count($movies) > 0): ?>

            <?php foreach ($movies as $movie): ?>
                <div class="movie">

                    <h3>
                        <?= htmlspecialchars($movie['MovieName'], ENT_QUOTES, 'UTF-8') ?>
                    </h3>

                    <p>
                        <strong>Year:</strong>
                        <?= htmlspecialchars((string)$movie['ReleaseYear']) ?>
                    </p>

                    <p>
                        <strong>Genre:</strong>
                        <?= htmlspecialchars($movie['GenreName'] ?? 'Unknown', ENT_QUOTES, 'UTF-8') ?>
                    </p>

                    <p>
                        <strong>Rating:</strong>
                        <?= htmlspecialchars((string)$movie['Rating']) ?>
                    </p>

                    <p>
                        <?= htmlspecialchars($movie['Description'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                    </p>

                    <a href="movie.php?id=<?= (int)$movie['MovieID'] ?>">
                        View Details
                    </a>

                </div>
            <?php endforeach; ?>

        <?php else: ?>

            <p>No movies available.</p>

        <?php endif; ?>

    </div>

    <p>
        <a href="movies.php">View All Movies</a>
    </p>
</main>

</body>
</html>
