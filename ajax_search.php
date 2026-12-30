
<?php
require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');

$search = trim($_GET['q'] ?? '');

if ($search === '') {
    echo json_encode([]);
    exit;
}

$stmt = $pdo->prepare(
    "SELECT MovieID, MovieName
     FROM Movie
     WHERE MovieName LIKE ?
     ORDER BY MovieName
     LIMIT 10"
);

$stmt->execute(['%' . $search . '%']);

echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
