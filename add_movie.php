
<?php
require_once __DIR__ . '/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Login check
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Admin permission check
$stmt = $pdo->prepare(
    "SELECT Role FROM FilmUser WHERE UserID = ?"
);
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user || $user['Role'] !== 'admin') {
    http_response_code(403);
    exit('Access denied. Only administrators can add movies.');
}

// CSRF token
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

    $name = trim($_POST['MovieName'] ?? '');
    $year = filter_input(INPUT_POST, 'ReleaseYear', FILTER_VALIDATE_INT);
    $description = trim($_POST['Description'] ?? '');
    $rating = filter_input(INPUT_POST, 'Rating', FILTER_VALIDATE_FLOAT);
    $genre = filter_input(INPUT_POST, 'GenreID', FILTER_VALIDATE_INT);

    if (
        $name === '' ||
        !$year ||
        $year < 1900 ||
        $year > 2100 ||
        $description === '' ||
        $rating === false ||
        $rating === null ||
        $rating < 0 ||
        $rating > 10 ||
        !$genre
    ) {
        $message = 'Please enter valid movie details.';
    } else {

        // Check genre exists
        $checkGenre = $pdo->prepare(
            "SELECT GenreID FROM Genre WHERE GenreID = ?"
        );
        $checkGenre->execute([$genre]);

        if (!$checkGenre->fetch()) {
            $message = 'Please select a valid genre.';
        } else {

            $stmt = $pdo->prepare(
                "INSERT INTO Movie
                (MovieName, ReleaseYear, Description, Rating, GenreID)
                VALUES (?, ?, ?, ?, ?)"
            );

            $stmt->execute([
                $name,
                $year,
                $description,
                $rating,
                $genre
            ]);

            header('Location: movies.php');
            exit;
        }
    }
}

$genres = $pdo->query(
    "SELECT GenreID, GenreName
     FROM Genre
     ORDER BY GenreName"
)->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Nepali Movie</title>
</head>
<body>

<h1>Add New Movie</h1>

<p>
    <a href="index.php">Home</a> |
    <a href="movies.php">Movies</a> |
    <a href="moderation.php">Admin Moderation</a>
</p>

<p style="color:red;">
    <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
</p>

<form method="POST">

    <input type="hidden" name="csrf_token"
           value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

    <label>Movie Name</label><br>
    <input type="text" name="MovieName" required><br><br>

    <label>Release Year</label><br>
    <input type="number" name="ReleaseYear"
           min="1900" max="2100" required><br><br>

    <label>Description</label><br>
    <textarea name="Description" required></textarea><br><br>

    <label>Rating (0 to 10)</label><br>
    <input type="number" name="Rating"
           min="0" max="10" step="0.1" required><br><br>

    <label>Genre</label><br>
    <select name="GenreID" required>
        <option value="">Select Genre</option>

        <?php foreach ($genres as $genre): ?>
            <option value="<?= (int)$genre['GenreID'] ?>">
                <?= htmlspecialchars($genre['GenreName'], ENT_QUOTES, 'UTF-8') ?>
            </option>
        <?php endforeach; ?>

    </select><br><br>

    <button type="submit">Add Movie</button>

</form>

</body>
</html>
