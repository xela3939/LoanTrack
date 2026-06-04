<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
requireLogin();
$pageTitle = 'My Profile';
$uid  = (int)$_SESSION['user_id'];
$user = getCurrentUser($conn);
$msg  = '';
$err  = '';
$pwErrors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current = $_POST['current_password'] ?? '';
    $newPass = $_POST['new_password']     ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    // Verify current password
    $validCurrent = false;
    if (str_starts_with($user['password'], 'plain:')) {
        $validCurrent = ($current === substr($user['password'], 6));
    } else {
        $validCurrent = password_verify($current, $user['password']);
    }

    if (!$validCurrent) {
        $err = 'Current password is incorrect.';
    } else {
        $pwErrors = validatePassword($newPass);
        if (!empty($pwErrors)) {
            $err = 'Password does not meet the requirements.';
        } elseif ($newPass !== $confirm) {
            $err = 'New passwords do not match.';
        } else {
            $hash = password_hash($newPass, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET password=?, must_change_password=0 WHERE id=?");
            $stmt->bind_param('si', $hash, $uid);
            $stmt->execute();
            $msg  = 'Password changed successfully.';
            $user = getCurrentUser($conn);
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <h1 class="page-title">My Profile</h1>
    <p class="page-subtitle">View your account details and change your password.</p>
</div>

<div class="two-col" style="align-items:start;max-width:860px">

    <!-- Account info -->
    <div class="card">
        <div class="card-title">&#128100; Account Details</div>
        <div class="detail-grid">
            <div class="detail-item">
                <label>Full Name</label>
                <span><?= htmlspecialchars($user['full_name']) ?></span>
            </div>
            <div class="detail-item">
                <label>Email</label>
                <span><?= htmlspecialchars($user['email']) ?></span>
            </div>
            <div class="detail-item">
                <label>Role</label>
                <span><span class="badge badge-available"><?= ucfirst($user['role']) ?></span></span>
            </div>
            <div class="detail-item">
                <label>Member Since</label>
                <span><?= date('d M Y', strtotime($user['created_at'])) ?></span>
            </div>
        </div>
    </div>

    <!-- Change password -->
    <div class="card">
        <div class="card-title">&#128274; Change Password</div>

        <?php if ($msg): ?>
            <div class="alert alert-success">&#10003; <?= htmlspecialchars($msg) ?></div>
        <?php endif; ?>
        <?php if ($err): ?>
            <div class="alert alert-error">&#9888; <?= htmlspecialchars($err) ?></div>
        <?php endif; ?>

        <!-- Requirements checklist -->
        <?php
        $submitted = $_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['new_password']);
        $np = $_POST['new_password'] ?? '';
        $reqs = [
            'At least 8 characters'            => strlen($np) >= 8,
            'At least one uppercase (A-Z)'     => (bool)preg_match('/[A-Z]/', $np),
            'At least one lowercase (a-z)'     => (bool)preg_match('/[a-z]/', $np),
            'At least one number (0-9)'        => (bool)preg_match('/[0-9]/', $np),
        ];
        ?>
        <div style="background:var(--surface2);border:1px solid var(--border);border-radius:var(--radius);padding:12px 14px;margin-bottom:16px;font-size:13px;">
            <div style="font-weight:700;color:var(--text);margin-bottom:6px">Password must contain:</div>
            <?php foreach ($reqs as $label => $passed):
                $color = !$submitted ? 'var(--text3)' : ($passed ? 'var(--green)' : 'var(--red)');
                $icon  = !$submitted ? '&#9675;' : ($passed ? '&#10003;' : '&#10007;');
            ?>
                <div style="color:<?= $color ?>;margin-bottom:3px"><?= $icon ?> <?= $label ?></div>
            <?php endforeach; ?>
        </div>

        <form method="POST">
            <div class="form-group">
                <label>Current Password</label>
                <input type="password" name="current_password" required placeholder="Enter your current password">
            </div>
            <div class="form-group">
                <label>New Password</label>
                <input type="password" name="new_password" id="new_password" required
                       placeholder="Enter new password" oninput="checkStrength(this.value)">
                <div style="margin-top:6px">
                    <div style="height:4px;background:var(--border);border-radius:99px;overflow:hidden">
                        <div id="strength-bar" style="height:100%;width:0%;border-radius:99px;transition:all .3s"></div>
                    </div>
                    <div id="strength-label" style="font-size:11px;color:var(--text3);margin-top:3px;text-align:right"></div>
                </div>
            </div>
            <div class="form-group">
                <label>Confirm New Password</label>
                <input type="password" name="confirm_password" required placeholder="Re-enter new password">
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center">
                Update Password
            </button>
        </form>
    </div>
</div>

<script>
function checkStrength(val) {
    let score = 0;
    if (val.length >= 8)   score++;
    if (/[A-Z]/.test(val)) score++;
    if (/[a-z]/.test(val)) score++;
    if (/[0-9]/.test(val)) score++;
    const bar    = document.getElementById('strength-bar');
    const label  = document.getElementById('strength-label');
    const colors = ['', '#ef4444', '#f59e0b', '#f59e0b', '#22c55e'];
    const labels = ['', 'Weak', 'Fair', 'Good', 'Strong'];
    bar.style.width      = (score * 25) + '%';
    bar.style.background = colors[score] || 'transparent';
    label.textContent    = val.length ? labels[score] : '';
    label.style.color    = colors[score] || 'var(--text3)';
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
