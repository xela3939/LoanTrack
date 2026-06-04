<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
requireAdmin();
$pageTitle = 'User Management';
$msg = $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'reset_password') {
        $uid  = (int)$_POST['user_id'];
        $pass = $_POST['new_password'] ?? '';
        $conf = $_POST['confirm_password'] ?? '';
        $pwErrors = validatePassword($pass);
        if (!empty($pwErrors)) {
            $err = 'Temporary password does not meet requirements: ' . implode(', ', $pwErrors) . '.';
        } elseif ($pass !== $conf) {
            $err = 'Passwords do not match.';
        } else {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET password=?, must_change_password=1 WHERE id=?");
            $stmt->bind_param('si', $hash, $uid);
            $stmt->execute();
            $msg = 'Password reset successfully. The user will be asked to set a new password on their next login.';
        }
    }

    if ($action === 'add_user') {
        $name  = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $role  = $_POST['role'] ?? 'staff';
        $pass  = $_POST['new_password'] ?? '';
        if (!$name || !$email || !$pass) {
            $err = 'Name, email and password are required.';
        } elseif (strlen($pass) < 6) {
            $err = 'Password must be at least 6 characters.';
        } else {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (full_name,email,password,role) VALUES (?,?,?,?)");
            $stmt->bind_param('ssss', $name, $email, $hash, $role);
            $stmt->execute() ? $msg = "User '$name' added." : $err = 'Email already exists.';
        }
    }

    if ($action === 'delete_user') {
        $uid = (int)$_POST['user_id'];
        if ($uid === (int)$_SESSION['user_id']) {
            $err = 'You cannot delete your own account.';
        } else {
            $conn->query("DELETE FROM users WHERE id=$uid");
            $msg = 'User deleted.';
        }
    }
}

$users = $conn->query("SELECT * FROM users ORDER BY role DESC, full_name ASC");

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header page-header-row">
    <div>
        <h1 class="page-title">User Management</h1>
        <p class="page-subtitle">Manage staff accounts and reset passwords.</p>
    </div>
    <button class="btn btn-primary" onclick="openModal('modal-adduser')">+ Add User</button>
</div>

<?php if ($msg): ?><div class="alert alert-success">✓ <?= htmlspecialchars($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-error">⚠ <?= htmlspecialchars($err) ?></div><?php endif; ?>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Role</th>
                <th>Created</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php while ($u = $users->fetch_assoc()): ?>
            <tr>
                <td class="td-mono"><?= $u['id'] ?></td>
                <td>
                    <div style="display:flex;align-items:center;gap:8px">
                        <div class="user-avatar" style="width:28px;height:28px;font-size:12px"><?= strtoupper(substr($u['full_name'],0,1)) ?></div>
                        <?= htmlspecialchars($u['full_name']) ?>
                    </div>
                </td>
                <td><?= htmlspecialchars($u['email']) ?></td>
                <td><span class="badge <?= $u['role']==='admin' ? 'badge-booked' : 'badge-available' ?>"><?= ucfirst($u['role']) ?></span></td>
                <td class="td-mono"><?= date('d M Y', strtotime($u['created_at'])) ?></td>
                <td>
                    <a href="<?= BASE_URL ?>admin/user_history.php?id=<?= $u['id'] ?>" class="btn btn-purple btn-sm">📋 History</a>
                    <button class="btn btn-secondary btn-sm" onclick="openResetModal(<?= $u['id'] ?>, <?= htmlspecialchars(json_encode($u['full_name'])) ?>)">
                        🔑 Reset Password
                    </button>
                    <?php if ($u['id'] != $_SESSION['user_id']): ?>
                    <form method="POST" style="display:inline" onsubmit="return confirmAction('Delete user ' + <?= json_encode($u['full_name']) ?> + '?')">
                        <input type="hidden" name="action" value="delete_user">
                        <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm">🗑</button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
</div>

<!-- Reset Password Modal -->
<div class="modal-overlay" id="modal-reset">
    <div class="modal">
        <button class="modal-close" onclick="closeModal('modal-reset')">✕</button>
        <h3>🔑 Reset Password</h3>
        <p style="color:var(--text2);font-size:14px;margin-bottom:20px">Resetting password for: <strong id="reset_username"></strong></p>
        <form method="POST">
            <input type="hidden" name="action" value="reset_password">
            <input type="hidden" name="user_id" id="reset_uid">
            <div style="background:var(--surface2);border:1px solid var(--border);border-radius:var(--radius);padding:10px 14px;margin-bottom:14px;font-size:12px;color:var(--text2);">
                <strong>Temporary password must contain:</strong> at least 8 characters, one uppercase (A-Z), one lowercase (a-z), one number (0-9).
                The user will be prompted to set their own password on next login.
            </div>
            <div class="form-group">
                <label>Temporary Password</label>
                <input type="password" name="new_password" required minlength="8" placeholder="Min. 8 chars, upper, lower, number">
            </div>
            <div class="form-group">
                <label>Confirm Temporary Password</label>
                <input type="password" name="confirm_password" required minlength="8" placeholder="Re-enter password">
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center">Reset Password</button>
        </form>
    </div>
</div>

<!-- Add User Modal -->
<div class="modal-overlay" id="modal-adduser">
    <div class="modal">
        <button class="modal-close" onclick="closeModal('modal-adduser')">✕</button>
        <h3>➕ Add New User</h3>
        <form method="POST">
            <input type="hidden" name="action" value="add_user">
            <div class="form-group">
                <label>Full Name *</label>
                <input type="text" name="full_name" required placeholder="e.g. Jane Smith">
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Email *</label>
                    <input type="email" name="email" required placeholder="jane@ncg.ac.uk">
                </div>
                <div class="form-group">
                    <label>Role</label>
                    <select name="role">
                        <option value="staff">Staff</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label>Password *</label>
                <input type="password" name="new_password" required minlength="6" placeholder="Min. 6 characters">
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center">Create User</button>
        </form>
    </div>
</div>

<script>
function openResetModal(uid, name) {
    document.getElementById('reset_uid').value = uid;
    document.getElementById('reset_username').textContent = name;
    openModal('modal-reset');
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
