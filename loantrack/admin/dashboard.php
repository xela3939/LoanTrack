<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
requireAdmin();
$pageTitle = 'Admin Dashboard';

$pending   = $conn->query("SELECT COUNT(*) c FROM bookings WHERE approval_status='Pending'")->fetch_assoc()['c'];
$approved  = $conn->query("SELECT COUNT(*) c FROM bookings WHERE approval_status='Approved'")->fetch_assoc()['c'];
$rejected  = $conn->query("SELECT COUNT(*) c FROM bookings WHERE approval_status='Rejected'")->fetch_assoc()['c'];
$total_eq  = $conn->query("SELECT COUNT(*) c FROM equipment")->fetch_assoc()['c'];
$available = $conn->query("SELECT COUNT(*) c FROM equipment WHERE status='Available'")->fetch_assoc()['c'];
$disinfect = $conn->query("SELECT COUNT(*) c FROM equipment WHERE status='In Disinfection'")->fetch_assoc()['c'];

// Overdue: approved bookings whose end_date has passed but not yet returned
$overdueRes = $conn->query("
    SELECT b.*, u.full_name, e.equipment_name, e.category
    FROM bookings b
    JOIN users u ON u.id = b.user_id
    JOIN equipment e ON e.id = b.equipment_id
    WHERE b.approval_status = 'Approved'
      AND b.end_date < CURDATE()
      AND b.actual_return_date IS NULL
    ORDER BY b.end_date ASC
");
$overdueCount = $overdueRes->num_rows;

$recent = $conn->query("
    SELECT b.*, u.full_name, e.equipment_name, e.category
    FROM bookings b
    JOIN users u ON u.id = b.user_id
    JOIN equipment e ON e.id = b.equipment_id
    ORDER BY b.request_date DESC LIMIT 8
");

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header page-header-row">
    <div>
        <h1 class="page-title">Admin Dashboard</h1>
        <p class="page-subtitle">Welcome back, <?= htmlspecialchars($_SESSION['name']) ?>. Here's your system overview.</p>
    </div>
</div>

<?php if ($overdueCount > 0): ?>
<div class="alert alert-error" style="margin-bottom:20px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;">
    <span>&#9888; <strong><?= $overdueCount ?> overdue item<?= $overdueCount > 1 ? 's' : '' ?></strong> &mdash; equipment not returned past its due date.</span>
    <a href="<?= BASE_URL ?>admin/returns.php" class="btn btn-danger btn-sm">View Overdue &#8594;</a>
</div>
<?php endif; ?>

<div class="stats-grid">
    <div class="stat-card yellow">
        <div class="stat-value"><?= $pending ?></div>
        <div class="stat-label">&#9203; Pending Approvals</div>
    </div>
    <div class="stat-card green">
        <div class="stat-value"><?= $approved ?></div>
        <div class="stat-label">&#10003; Approved Bookings</div>
    </div>
    <div class="stat-card red">
        <div class="stat-value"><?= $rejected ?></div>
        <div class="stat-label">&#10007; Rejected Requests</div>
    </div>
    <div class="stat-card blue">
        <div class="stat-value"><?= $total_eq ?></div>
        <div class="stat-label">&#128230; Total Equipment</div>
    </div>
    <div class="stat-card green">
        <div class="stat-value"><?= $available ?></div>
        <div class="stat-label">&#10003; Available Items</div>
    </div>
    <div class="stat-card purple">
        <div class="stat-value"><?= $disinfect ?></div>
        <div class="stat-label">&#129516; In Disinfection</div>
    </div>
</div>

<?php if ($overdueCount > 0): ?>
<div class="card" style="margin-bottom:24px;border-left:4px solid var(--red);">
    <div class="card-title" style="justify-content:space-between;">
        <span style="color:var(--red);">&#128680; Overdue Items &mdash; <?= $overdueCount ?> item<?= $overdueCount > 1 ? 's' : '' ?></span>
        <a href="<?= BASE_URL ?>admin/returns.php" class="btn btn-danger btn-sm">&#128229; Go to Returns</a>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Staff Member</th>
                    <th>Equipment</th>
                    <th>Was Due Back</th>
                    <th>Days Overdue</th>
                </tr>
            </thead>
            <tbody>
            <?php
            $overdueRes2 = $conn->query("
                SELECT b.end_date, e.equipment_name, e.category, u.full_name
                FROM bookings b
                JOIN users u ON u.id = b.user_id
                JOIN equipment e ON e.id = b.equipment_id
                WHERE b.approval_status = 'Collected'
                  AND b.end_date < CURDATE()
                  AND b.actual_return_date IS NULL
                ORDER BY b.end_date ASC
            ");
            while ($ov = $overdueRes2->fetch_assoc()):
                $daysOver = (int)((time() - strtotime($ov['end_date'])) / 86400);
            ?>
                <tr style="background:var(--red-bg)">
                    <td><strong><?= htmlspecialchars($ov['full_name']) ?></strong></td>
                    <td><?= htmlspecialchars($ov['equipment_name']) ?><br>
                        <span style="font-size:12px;color:var(--text3)"><?= $ov['category'] ?></span></td>
                    <td class="td-mono" style="color:var(--red)"><?= date('d M Y', strtotime($ov['end_date'])) ?></td>
                    <td><span style="color:var(--red);font-weight:800"><?= $daysOver ?> day<?= $daysOver>1?'s':'' ?> overdue</span></td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <p style="font-size:12px;color:var(--text3);margin-top:10px;padding:0 4px">
        &#8505; Staff members are automatically notified about overdue items each time they log in.
    </p>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-title" style="justify-content:space-between;">
        &#128203; Recent Booking Requests
        <a href="<?= BASE_URL ?>admin/approvals.php" class="btn btn-secondary btn-sm">View All</a>
    </div>
    <?php if ($recent->num_rows > 0): ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>#</th><th>Staff Member</th><th>Equipment</th><th>Dates</th><th>Duration</th><th>Status</th><th>Requested</th>
                </tr>
            </thead>
            <tbody>
            <?php while ($row = $recent->fetch_assoc()): ?>
                <tr>
                    <td class="td-mono">#<?= $row['id'] ?></td>
                    <td><a href="<?= BASE_URL ?>admin/user_history.php?id=<?= $row['user_id'] ?>" style="color:var(--accent);text-decoration:none"><?= htmlspecialchars($row['full_name']) ?></a></td>
                    <td><strong><?= htmlspecialchars($row['equipment_name']) ?></strong><br><span style="font-size:12px;color:var(--text3)"><?= $row['category'] ?></span></td>
                    <td class="td-mono"><?= $row['start_date'] ?> &#8594; <?= $row['end_date'] ?></td>
                    <td><?= $row['duration_days'] ?>d</td>
                    <td><?= approvalBadge($row['approval_status']) ?></td>
                    <td class="td-mono"><?= date('d M Y', strtotime($row['request_date'])) ?></td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
        <div class="empty-state"><span class="empty-state-icon">&#128237;</span><p>No booking requests yet.</p></div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
