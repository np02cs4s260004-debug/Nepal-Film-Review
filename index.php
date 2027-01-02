
<?php
require_once __DIR__ . '/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$loggedIn = isset($_SESSION['user_id']);
$userName = $_SESSION['name'] ?? '';
$isAdmin = false;

// Check admin role
if ($loggedIn) {
    $roleStmt = $pdo->prepare(
        "SELECT Role FROM FilmUser WHERE UserID = ?"
    );
    $roleStmt->execute([$_SESSION['user_id']]);
    $userRole = $roleStmt->fetch(PDO::FETCH_ASSOC);

    $isAdmin = $userRole && $userRole['Role'] === 'admin';
}

// Movie poster images
$posterImages = [
    'Mahajatra' => 'https://www.shatkonarts.com/_next/image?q=75&url=%2Fimages%2Ffilms%2Fmahajatraposter.jpeg&w=3840',
    'Jaari' => 'https://m.media-amazon.com/images/M/MV5BMzI2NjZiNGMtNmY5MC00Y2JlLWFmY2QtNDU2NmM4OGNlYmFhXkEyXkFqcGc%40._V1_FMjpg_UX1000_.jpg',
    'Kabaddi 4' => 'https://www.thefilmnepal.com/uploads/medias/Kabaddi-4-The-Final-Match-nepali-movie.jpg',
    'Pashupati Prasad' => 'https://www.thefilmnepal.com/uploads/medias/pashupatiprasad.webp'
];

// Get latest movies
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

    <link rel="stylesheet" href="style.css">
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

        <span class="welcome-user">
            Welcome,
            <?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?>
        </span>

        <a href="logout.php">Logout</a>

    <?php else: ?>

        <a href="login.php">Login</a>
        <a href="register.php">Register</a>

    <?php endif; ?>
</nav>

<main>

    <section class="intro">
        <h2>Welcome to Nepal Film Review</h2>

        <p>
            Explore Nepali films, read reviews and share your opinions.
        </p>
    </section>

    <section>

        <h2>Popular Nepali Movies</h2>

        <div class="movies">

            <?php if (count($movies) > 0): ?>

                <?php foreach ($movies as $movie): ?>

                    <div class="movie">

                        <?php
                        $poster = $posterImages[$movie['MovieName']] ?? '';
                        ?>

                        <?php if ($poster !== ''): ?>

                            <img
                                src="<?= htmlspecialchars($poster, ENT_QUOTES, 'UTF-8') ?>"
                                alt="<?= htmlspecialchars($movie['MovieName'], ENT_QUOTES, 'UTF-8') ?> poster"
                                class="movie-poster"
                                loading="lazy"
                            >

                        <?php else: ?>

                            <div class="poster-placeholder">
                                <span>🎬</span>
                                <p>Movie Poster</p>
                            </div>

                        <?php endif; ?>

                        <h3>
                            <?= htmlspecialchars(
                                $movie['MovieName'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </h3>

                        <p>
                            <strong>Year:</strong>
                            <?= htmlspecialchars(
                                (string)$movie['ReleaseYear']
                            ) ?>
                        </p>

                        <p>
                            <strong>Genre:</strong>
                            <?= htmlspecialchars(
                                $movie['GenreName'] ?? 'Unknown',
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </p>

                        <p>
                            <strong>Rating:</strong>
                            ⭐ <?= htmlspecialchars(
                                (string)$movie['Rating']
                            ) ?>/10
                        </p>

                        <p>
                            <?= htmlspecialchars(
                                $movie['Description'] ?? '',
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </p>

                        <a
                            href="movie.php?id=<?= (int)$movie['MovieID'] ?>"
                            class="btn"
                        >
                            View Details
                        </a>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <p>No movies available.</p>

            <?php endif; ?>

        </div>

    </section>

    <div class="view-all">
        <a href="movies.php" class="btn">
            View All Movies
        </a>
    </div>

</main>

<footer>
    <p>&copy; 2027 Nepal Film Review. All Rights Reserved.</p>
</footer>

</body>
</html>
