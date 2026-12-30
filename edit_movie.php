
<?php
require_once __DIR__ . '/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}


$stmt = $pdo->prepare(
    "SELECT Role FROM FilmUser WHERE UserID = ?"
);
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

if (!$user || $user['Role'] !== 'admin') {
    exit('Access denied. Admin only.');
}

// Validate movie ID
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    exit('Invalid movie ID.');
}


$stmt = $pdo->prepare("SELECT * FROM Movie WHERE MovieID = ?");
$stmt->execute([$id]);
$movie = $stmt->fetch();

if (!$movie) {
    exit('Movie not found.');
}

// Create CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // CSRF check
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
        $year < 1888 ||
        $year > ((int)date('Y') + 2) ||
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

            // Update movie securely
            $update = $pdo->prepare(
                "UPDATE Movie
                 SET MovieName = ?,
                     ReleaseYear = ?,
                     Description = ?,
                     Rating = ?,
                     GenreID = ?
                 WHERE MovieID = ?"
            );

            $update->execute([
                $name,
                $year,
                $description,
                $rating,
                $genre,
                $id
            ]);

            header('Location: movie.php?id=' . $id);
            exit;
        }
    }
}


$genres = $pdo->query(
    "SELECT GenreID, GenreName
     FROM Genre
     ORDER BY GenreName"
)->fetchAll();

function escape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Edit Movie</title>
</head>
<body>

<h1>Edit Movie</h1>

<?php if ($message !== ''): ?>
    <p><?= escape($message) ?></p>
<?php endif; ?>

<form method="POST">

    <input type="hidden" name="csrf_token"
        value="<?= escape($_SESSION['csrf_token']) ?>">

    <label>Movie Name</label><br>
    <input type="text" name="MovieName"
        value="<?= escape($movie['MovieName']) ?>" required>
    <br><br>

    <label>Release Year</label><br>
    <input type="number" name="ReleaseYear"
        min="1888" max="<?= (int)date('Y') + 2 ?>"
        value="<?= (int)$movie['ReleaseYear'] ?>" required>
    <br><br>

    <label>Description</label><br>
    <textarea name="Description" required><?= escape($movie['Description']) ?></textarea>
    <br><br>

    <label>Rating</label><br>
    <input type="number" name="Rating"
        min="0" max="10" step="0.1"
        value="<?= escape($movie['Rating']) ?>" required>
    <br><br>

    <label>Genre</label><br>
    <select name="GenreID" required>
        <?php foreach ($genres as $g): ?>
            <option value="<?= (int)$g['GenreID'] ?>"
                <?= (int)$g['GenreID'] === (int)$movie['GenreID'] ? 'selected' : '' ?>>
                <?= escape($g['GenreName']) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <br><br>

    <button type="submit">Update Movie</button>

</form>

<p><a href="movies.php">Back to Movies</a></p>

</body>
</html>
