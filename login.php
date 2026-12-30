
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Please enter email and password.';
    } else {
        try {
            $stmt = $pdo->prepare(
                "SELECT UserID, Name, Email, Password, Role
                 FROM FilmUser
                 WHERE Email = ?
                 LIMIT 1"
            );

            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user['Password'])) {
                session_regenerate_id(true);

                $_SESSION['user_id'] = $user['UserID'];
                $_SESSION['name'] = $user['Name'];
                $_SESSION['email'] = $user['Email'];
                $_SESSION['role'] = $user['Role'];

                header('Location: index.php');
                exit;
            } else {
                $error = 'Invalid email or password.';
            }
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $error = 'Login could not be completed.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login - Nepal Film Review</title>

<style>
body {
    background: #101522;
    color: white;
    font-family: Arial, sans-serif;
    padding: 50px;
}
.login-box {
    max-width: 480px;
    margin: 40px auto;
    padding: 40px;
    background: #1e293b;
    border-radius: 20px;
    text-align: center;
}
h1 { color: #ffbd35; }
label {
    display: block;
    text-align: left;
    margin-top: 20px;
}
input, button {
    width: 100%;
    padding: 15px;
    margin-top: 10px;
    box-sizing: border-box;
    border-radius: 10px;
}
input {
    background: #101d2d;
    color: white;
    border: 1px solid #475569;
}
button {
    background: #ffbd35;
    border: none;
    font-weight: bold;
    cursor: pointer;
    margin-top: 25px;
}
.error {
    background: #512b32;
    color: #ffaaaa;
    padding: 15px;
    border-radius: 10px;
}
a { color: #ffbd35; }
</style>
</head>

<body>
<div class="login-box">
    <h1>🎬 Welcome Back</h1>
    <p>Login to Nepal Film Review</p>

    <?php if ($error): ?>
        <p class="error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="POST">
        <label>Email Address</label>
        <input type="email" name="email" required>

        <label>Password</label>
        <input type="password" name="password" required>

        <button type="submit">Login</button>
    </form>

    <p>Don't have an account?
        <a href="register.php">Register here</a>
    </p>

    <a href="index.php">← Back to Homepage</a>
</div>
</body>
</html>
