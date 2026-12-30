
<?php
session_start();
require_once __DIR__ . '/config.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
        $message = 'Enter a valid name, email and password (at least 6 characters).';
    } else {
        try {
            $check = $pdo->prepare("SELECT UserID FROM FilmUser WHERE Email = ?");
            $check->execute([$email]);

            if ($check->fetch()) {
                $message = 'Email is already registered.';
            } else {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

                $stmt = $pdo->prepare(
                    "INSERT INTO FilmUser (Name, Email, Password) VALUES (?, ?, ?)"
                );
                $stmt->execute([$name, $email, $hashedPassword]);

                $message = 'Registration successful! You can now login.';
            }
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $message = 'Registration failed. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Register - Nepal Film Review</title>
<style>
body {
    background: #101522;
    color: white;
    font-family: Arial, sans-serif;
    margin: 0;
}
.container {
    max-width: 420px;
    margin: 70px auto;
    padding: 30px;
    background: #1e293b;
    border-radius: 12px;
}
h1 { color: #ffbd3e; }
input {
    width: 100%;
    padding: 13px;
    margin: 10px 0;
    box-sizing: border-box;
    border: 0;
    border-radius: 6px;
}
button {
    background: #ffbd3e;
    padding: 13px 22px;
    border: 0;
    border-radius: 6px;
    cursor: pointer;
    font-weight: bold;
}
a { color: #ffbd3e; }
.message { margin: 15px 0; }
</style>
</head>
<body>
<div class="container">
    <h1>Create Account</h1>

    <?php if ($message !== ''): ?>
        <p class="message"><?= htmlspecialchars($message) ?></p>
    <?php endif; ?>

    <form method="POST">
        <input type="text" name="name" placeholder="Your name" required>
        <input type="email" name="email" placeholder="Email address" required>
        <input type="password" name="password" placeholder="Password (minimum 6 characters)" required minlength="6">
        <button type="submit">Register</button>
    </form>

    <p>Already have an account? <a href="login.php">Login here</a></p>
    <p><a href="index.php">Back to Home</a></p>
</div>
</body>
</html>
