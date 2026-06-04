<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
requireLogin();
if ($_SESSION['role'] === 'admin') { header('Location: ' . BASE_URL . 'admin/dashboard.php'); exit; }
$pageTitle = 'Dashboard';
$uid = (int)$_SESSION['user_id'];

$my_pending  = $conn->query("SELECT COUNT(*) c FROM bookings WHERE user_id=$uid AND approval_status='Pending'")->fetch_assoc()['c'];
$my_approved = $conn->query("SELECT COUNT(*) c FROM bookings WHERE user_id=$uid AND approval_status='Approved'")->fetch_assoc()['c'];
$my_total    = $conn->query("SELECT COUNT(*) c FROM bookings WHERE user_id=$uid")->fetch_assoc()['c'];
$available   = $conn->query("SELECT COUNT(*) c FROM equipment WHERE status='Available'")->fetch_assoc()['c'];

// Recent my bookings
$bookings = $conn->query("
    SELECT b.*, e.equipment_name, e.category, e.status AS eq_status
    FROM bookings b
    JOIN equipment e ON e.id = b.equipment_id
    WHERE b.user_id = $uid
    ORDER BY b.request_date DESC LIMIT 6
");

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header page-header-row">
    <div>
        <h1 class="page-title">Welcome back, <?= htmlspecialchars(explode(' ', $_SESSION['name'])[0]) ?>!</h1>
        <p class="page-subtitle">Here's an overview of your equipment bookings.</p>
    </div>
    <a href="<?= BASE_URL ?>staff/equipment.php" class="btn btn-primary">🔍 Browse Equipment</a>
</div>

<!-- Stats -->
<div class="stats-grid">
    <div class="stat-card green">
        <div class="stat-value"><?= $available ?></div>
        <div class="stat-label">✓ Available Equipment</div>
    </div>
    <div class="stat-card yellow">
        <div class="stat-value"><?= $my_pending ?></div>
        <div class="stat-label">⏳ My Pending Requests</div>
    </div>
    <div class="stat-card blue">
        <div class="stat-value"><?= $my_approved ?></div>
        <div class="stat-label">📦 Active Bookings</div>
    </div>
    <div class="stat-card purple">
        <div class="stat-value"><?= $my_total ?></div>
        <div class="stat-label">📋 Total Requests Made</div>
    </div>
</div>

<!-- Recent bookings -->
<div class="card">
    <div class="card-title" style="justify-content:space-between;">
        📋 My Recent Bookings
        <a href="<?= BASE_URL ?>staff/my_bookings.php" class="btn btn-secondary btn-sm">View All</a>
    </div>
    <?php if ($bookings->num_rows > 0): ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Equipment</th>
                    <th>Dates</th>
                    <th>Duration</th>
                    <th>Status</th>
                    <th>Requested</th>
                </tr>
            </thead>
            <tbody>
            <?php while ($row = $bookings->fetch_assoc()): ?>
                <tr>
                    <td class="td-mono">#<?= $row['id'] ?></td>
                    <td>
                        <strong><?= htmlspecialchars($row['equipment_name']) ?></strong><br>
                        <span style="font-size:12px;color:var(--text3)"><?= $row['category'] ?></span>
                    </td>
                    <td class="td-mono"><?= $row['start_date'] ?> → <?= $row['end_date'] ?></td>
                    <td><?= $row['duration_days'] ?>d</td>
                    <td><?= approvalBadge($row['approval_status']) ?></td>
                    <td class="td-mono"><?= date('d M Y', strtotime($row['request_date'])) ?></td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
        <div class="empty-state">
            <span class="empty-state-icon">📭</span>
            <p>You haven't made any bookings yet. <a href="<?= BASE_URL ?>staff/equipment.php" style="color:var(--accent)">Browse equipment</a> to get started.</p>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
