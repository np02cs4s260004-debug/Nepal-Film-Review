
<?php
require_once __DIR__ . '/config.php';

// AJAX autocomplete request
if (isset($_GET['ajax']) && $_GET['ajax'] === '1') {
    header('Content-Type: application/json; charset=utf-8');

    $query = trim($_GET['q'] ?? '');

    if ($query === '') {
        echo json_encode([]);
        exit;
    }

    $suggestionStmt = $pdo->prepare(
        "SELECT MovieName
         FROM Movie
         WHERE MovieName LIKE ?
         ORDER BY MovieName ASC
         LIMIT 8"
    );

    $suggestionStmt->execute(['%' . $query . '%']);

    echo json_encode(
        $suggestionStmt->fetchAll(PDO::FETCH_COLUMN)
    );
    exit;
}

// Search and filter values
$search = trim($_GET['search'] ?? '');
$genre = trim($_GET['genre'] ?? '');
$year = trim($_GET['year'] ?? '');
$minRating = trim($_GET['min_rating'] ?? '');

// Main movie query
$sql = "SELECT Movie.*, Genre.GenreName
        FROM Movie
        LEFT JOIN Genre ON Movie.GenreID = Genre.GenreID
        WHERE 1=1";

$params = [];

// Movie name search
if ($search !== '') {
    $sql .= " AND Movie.MovieName LIKE ?";
    $params[] = '%' . $search . '%';
}

// Genre filter
if ($genre !== '') {
    $sql .= " AND Genre.GenreName = ?";
    $params[] = $genre;
}

// Release year filter
if ($year !== '' && ctype_digit($year)) {
    $sql .= " AND Movie.ReleaseYear = ?";
    $params[] = (int)$year;
}

// Minimum rating filter
if (
    $minRating !== '' &&
    is_numeric($minRating) &&
    $minRating >= 0 &&
    $minRating <= 10
) {
    $sql .= " AND Movie.Rating >= ?";
    $params[] = (float)$minRating;
}

$sql .= " ORDER BY Movie.ReleaseYear DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$movies = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get genres
$genres = $pdo->query(
    "SELECT GenreName FROM Genre ORDER BY GenreName"
)->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Nepali Movies</title>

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
    padding: 22px 7%;
    display: flex;
    justify-content: space-between;
}

nav a {
    color: white;
    text-decoration: none;
    margin-left: 20px;
}

h1 {
    color: #ffbd35;
    text-align: center;
    margin-top: 45px;
}

.filters {
    text-align: center;
    margin: 30px auto;
    padding: 0 15px;
}

input, select, button {
    padding: 12px;
    margin: 5px;
    border: none;
    border-radius: 6px;
}

button {
    background: #ffbd35;
    font-weight: bold;
    cursor: pointer;
}

.clear {
    color: #ffbd35;
    margin-left: 8px;
}

.search-box {
    display: inline-block;
    position: relative;
}

.search-box input {
    width: 195px;
}

.suggestions {
    position: absolute;
    top: 100%;
    left: 5px;
    width: calc(100% - 10px);
    background: white;
    color: #111;
    border-radius: 6px;
    z-index: 10;
    text-align: left;
    overflow: hidden;
}

.suggestions button {
    display: block;
    width: 100%;
    margin: 0;
    border-radius: 0;
    background: white;
    color: #111;
    text-align: left;
}

.suggestions button:hover {
    background: #eeeeee;
}

.container {
    width: 86%;
    margin: auto;
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
    gap: 22px;
}

.card {
    background: #202c40;
    padding: 25px;
    border-radius: 12px;
}

.card h2 {
    color: #ffbd35;
}

.card a {
    color: #ffbd35;
    text-decoration: none;
}

.message {
    text-align: center;
    margin: 40px;
}
</style>
</head>

<body>

<nav>
    <strong>🎬 Nepal Film Review</strong>

    <div>
        <a href="index.php">Home</a>
        <a href="movies.php">Movies</a>
        <a href="logout.php">Logout</a>
    </div>
</nav>

<h1>Explore Nepali Movies</h1>

<form class="filters" method="GET">

    <div class="search-box">

        <input
            type="text"
            id="movieSearch"
            name="search"
            placeholder="Search movie..."
            value="<?= htmlspecialchars($search) ?>"
            autocomplete="off"
        >

        <div id="suggestions" class="suggestions"></div>

    </div>

    <select name="genre">
        <option value="">All Genres</option>

        <?php foreach ($genres as $item): ?>
            <option
                value="<?= htmlspecialchars($item['GenreName']) ?>"
                <?= $genre === $item['GenreName'] ? 'selected' : '' ?>
            >
                <?= htmlspecialchars($item['GenreName']) ?>
            </option>
        <?php endforeach; ?>

    </select>

    <input
        type="number"
        name="year"
        placeholder="Release year"
        min="1900"
        max="2100"
        value="<?= htmlspecialchars($year) ?>"
    >

    <select name="min_rating">

        <option value="">Any Rating</option>

        <option value="9" <?= $minRating === '9' ? 'selected' : '' ?>>
            9+ Rating
        </option>

        <option value="8" <?= $minRating === '8' ? 'selected' : '' ?>>
            8+ Rating
        </option>

        <option value="7" <?= $minRating === '7' ? 'selected' : '' ?>>
            7+ Rating
        </option>

        <option value="6" <?= $minRating === '6' ? 'selected' : '' ?>>
            6+ Rating
        </option>

        <option value="5" <?= $minRating === '5' ? 'selected' : '' ?>>
            5+ Rating
        </option>

    </select>

    <button type="submit">Search</button>

    <a class="clear" href="movies.php">Clear</a>

</form>

<div class="container">

<?php if (count($movies) > 0): ?>

    <?php foreach ($movies as $movie): ?>

        <div class="card">

            <h2>
                <?= htmlspecialchars($movie['MovieName']) ?>
            </h2>

            <p>
                Year:
                <?= htmlspecialchars((string)($movie['ReleaseYear'] ?? 'N/A')) ?>
            </p>

            <p>
                Genre:
                <?= htmlspecialchars($movie['GenreName'] ?? 'Unknown') ?>
            </p>

            <p>
                ⭐ Rating:
                <?= htmlspecialchars((string)($movie['Rating'] ?? 'N/A')) ?>/10
            </p>

            <a href="movie.php?id=<?= (int)$movie['MovieID'] ?>">
                View Details →
            </a>

        </div>

    <?php endforeach; ?>

<?php else: ?>

    <p class="message">No movies found.</p>

<?php endif; ?>

</div>

<script>
const searchInput = document.getElementById('movieSearch');
const suggestionsBox = document.getElementById('suggestions');

let searchTimer;

searchInput.addEventListener('input', function () {

    clearTimeout(searchTimer);

    const query = this.value.trim();

    suggestionsBox.replaceChildren();

    if (query.length < 1) {
        return;
    }

    searchTimer = setTimeout(async function () {

        try {

            const response = await fetch(
                'movies.php?ajax=1&q=' + encodeURIComponent(query)
            );

            if (!response.ok) {
                throw new Error('Request failed');
            }

            const movies = await response.json();

            suggestionsBox.replaceChildren();

            movies.forEach(function (movieName) {

                const button = document.createElement('button');

                button.type = 'button';
                button.textContent = movieName;

                button.addEventListener('click', function () {
                    searchInput.value = movieName;
                    suggestionsBox.replaceChildren();
                    searchInput.form.submit();
                });

                suggestionsBox.appendChild(button);

            });

        } catch (error) {
            console.error('Autocomplete error:', error);
        }

    }, 250);

});

document.addEventListener('click', function (event) {

    if (!event.target.closest('.search-box')) {
        suggestionsBox.replaceChildren();
    }

});
</script>

</body>
</html>
