<?php
session_start();
require_once __DIR__ . '/includes/db.php';

if (isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . ($_SESSION['role'] === 'admin' ? 'admin/dashboard.php' : 'staff/dashboard.php'));
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$email || !$password) {
        $error = 'Please enter both email and password.';
    } else {
        $stmt = $conn->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $authenticated = false;

        if ($user) {
            $stored = $user['password'];
            if (str_starts_with($stored, 'plain:')) {
                $plain = substr($stored, 6);
                if ($password === $plain) {
                    $authenticated = true;
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $upd  = $conn->prepare("UPDATE users SET password=? WHERE id=?");
                    $upd->bind_param('si', $hash, $user['id']);
                    $upd->execute();
                }
            } elseif (password_verify($password, $stored)) {
                $authenticated = true;
            }
        }

        if ($authenticated) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role']    = $user['role'];
            $_SESSION['name']    = $user['full_name'];
            // Force password change if admin reset their password
            if (!empty($user['must_change_password'])) {
                header('Location: ' . BASE_URL . 'change_password.php');
            } else {
                header('Location: ' . BASE_URL . ($user['role'] === 'admin' ? 'admin/dashboard.php' : 'staff/dashboard.php'));
            }
            exit;
        } else {
            $error = 'Invalid email or password. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - LoanTrack</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>css/main.css">
</head>
<body>
<div class="login-page">
    <div class="login-center">
        <div class="login-brand">
            <span class="login-icon">&#128230;</span>
            <h1>LoanTrack</h1>
            <p>NCG Digital Technologies</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error">&#9888; <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email"
                       placeholder="you@ncg.ac.uk"
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                       required autofocus>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password"
                       placeholder="Enter your password" required>
            </div>
            <button type="submit" class="btn btn-primary btn-lg"
                    style="width:100%;justify-content:center;margin-top:8px">
                Sign In
            </button>
        </form>
    </div>
</div>
<script src="<?= BASE_URL ?>js/main.js"></script>
</body>
</html>
