<?php
session_start();
require_once __DIR__ . '/includes/db.php';
requireLogin();

$uid  = (int)$_SESSION['user_id'];
$user = getCurrentUser($conn);

if (empty($user['must_change_password'])) {
    header('Location: ' . BASE_URL . ($_SESSION['role'] === 'admin' ? 'admin/dashboard.php' : 'staff/dashboard.php'));
    exit;
}

$error  = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newPass = $_POST['new_password']     ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    $errors = validatePassword($newPass);

    if (!empty($errors)) {
        $error = 'Password does not meet the requirements.';
    } elseif ($newPass !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $hash = password_hash($newPass, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password=?, must_change_password=0 WHERE id=?");
        $stmt->bind_param('si', $hash, $uid);
        $stmt->execute();
        header('Location: ' . BASE_URL . ($_SESSION['role'] === 'admin' ? 'admin/dashboard.php' : 'staff/dashboard.php'));
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Set New Password - LoanTrack</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>css/main.css">
</head>
<body>
<div class="login-page">
    <div class="login-center" style="max-width:440px">
        <div class="login-brand">
            <span class="login-icon">&#128274;</span>
            <h1 style="font-size:22px">Set New Password</h1>
            <p>Your password was reset by an administrator.<br>Choose a new secure password to continue.</p>
        </div>

        <div class="alert alert-warning">
            &#9888; You must set a new password before accessing the system.
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error">&#9888; <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <!-- Password requirements -->
        <div style="background:var(--surface2);border:1px solid var(--border);border-radius:var(--radius);padding:14px 16px;margin-bottom:18px;font-size:13px;">
            <div style="font-weight:700;color:var(--text);margin-bottom:8px">Password requirements:</div>
            <?php
            $reqs = [
                'len'   => 'At least 8 characters',
                'upper' => 'At least one uppercase letter (A-Z)',
                'lower' => 'At least one lowercase letter (a-z)',
                'num'   => 'At least one number (0-9)',
            ];
            $submitted = $_SERVER['REQUEST_METHOD'] === 'POST';
            $np = $_POST['new_password'] ?? '';
            $checks = [
                'len'   => strlen($np) >= 8,
                'upper' => (bool)preg_match('/[A-Z]/', $np),
                'lower' => (bool)preg_match('/[a-z]/', $np),
                'num'   => (bool)preg_match('/[0-9]/', $np),
            ];
            foreach ($reqs as $key => $label):
                $passed = $submitted ? $checks[$key] : null;
                $color  = $passed === null ? 'var(--text3)' : ($passed ? 'var(--green)' : 'var(--red)');
                $icon   = $passed === null ? '&#9675;' : ($passed ? '&#10003;' : '&#10007;');
            ?>
            <div style="color:<?= $color ?>;margin-bottom:4px"><?= $icon ?> <?= $label ?></div>
            <?php endforeach; ?>
        </div>

        <form method="POST">
            <div class="form-group">
                <label>New Password</label>
                <input type="password" name="new_password" id="new_password"
                       required placeholder="Enter new password"
                       value="" autofocus
                       oninput="checkStrength(this.value)">
            </div>

            <!-- Live strength bar -->
            <div style="margin:-8px 0 16px">
                <div style="height:4px;background:var(--border);border-radius:99px;overflow:hidden">
                    <div id="strength-bar" style="height:100%;width:0%;border-radius:99px;transition:all .3s"></div>
                </div>
                <div id="strength-label" style="font-size:11px;color:var(--text3);margin-top:4px;text-align:right"></div>
            </div>

            <div class="form-group">
                <label>Confirm New Password</label>
                <input type="password" name="confirm_password" required placeholder="Re-enter new password">
            </div>

            <button type="submit" class="btn btn-primary btn-lg" style="width:100%;justify-content:center">
                Save New Password
            </button>
        </form>

        <div style="margin-top:16px;text-align:center">
            <a href="<?= BASE_URL ?>logout.php" style="font-size:13px;color:var(--text3);text-decoration:none">
                Sign out instead
            </a>
        </div>
    </div>
</div>

<script>
function checkStrength(val) {
    let score = 0;
    if (val.length >= 8)             score++;
    if (/[A-Z]/.test(val))           score++;
    if (/[a-z]/.test(val))           score++;
    if (/[0-9]/.test(val))           score++;

    const bar   = document.getElementById('strength-bar');
    const label = document.getElementById('strength-label');
    const colors = ['', '#ef4444', '#f59e0b', '#f59e0b', '#22c55e'];
    const labels = ['', 'Weak', 'Fair', 'Good', 'Strong'];

    bar.style.width     = (score * 25) + '%';
    bar.style.background = colors[score] || 'transparent';
    label.textContent   = val.length ? labels[score] : '';
    label.style.color   = colors[score] || 'var(--text3)';
}
</script>
</body>
</html>
