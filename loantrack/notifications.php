<?php
session_start();
require_once __DIR__ . '/includes/db.php';
requireLogin();
$pageTitle = 'Notifications';
$uid     = (int)$_SESSION['user_id'];
$isAdmin = $_SESSION['role'] === 'admin';

// Mark all as read
if (isset($_GET['mark_all_read'])) {
    $conn->query("UPDATE notifications SET is_read=1 WHERE user_id=$uid");
    header('Location: notifications.php');
    exit;
}

// Mark single as read
if (isset($_GET['mark_read'])) {
    $nid = (int)$_GET['mark_read'];
    $conn->query("UPDATE notifications SET is_read=1 WHERE id=$nid AND user_id=$uid");
}

// Delete single
if (isset($_GET['delete'])) {
    $nid = (int)$_GET['delete'];
    $conn->query("DELETE FROM notifications WHERE id=$nid AND user_id=$uid");
    header('Location: notifications.php');
    exit;
}

// Delete all read
if (isset($_GET['clear_read'])) {
    $conn->query("DELETE FROM notifications WHERE user_id=$uid AND is_read=1");
    header('Location: notifications.php');
    exit;
}

// Get all notifications
$notifs = $conn->query("
    SELECT * FROM notifications
    WHERE user_id=$uid
    ORDER BY is_read ASC, created_at DESC
");
$unread = (int)$conn->query("SELECT COUNT(*) c FROM notifications WHERE user_id=$uid AND is_read=0")->fetch_assoc()['c'];

// Admin: get overdue items (for info panel — no send reminder, auto-notifications handle this)
$overdueItems = null;
if ($isAdmin) {
    $overdueItems = $conn->query("
        SELECT b.id, b.end_date, e.equipment_name, u.full_name, u.email,
               DATEDIFF(CURDATE(), b.end_date) AS days_over
        FROM bookings b
        JOIN equipment e ON e.id = b.equipment_id
        JOIN users u ON u.id = b.user_id
        WHERE b.approval_status = 'Collected'
          AND b.end_date < CURDATE()
          AND b.actual_return_date IS NULL
        ORDER BY days_over DESC
    ");
}

// Map notification to relevant page link
function getNotifLink($message, $isAdmin) {
    $msg = strtolower($message);
    if (str_contains($msg, 'overdue') || str_contains($msg, 'return it')) {
        return $isAdmin
            ? ['/loantrack/admin/returns.php',    'View Returns']
            : ['/loantrack/staff/my_bookings.php','My Bookings'];
    }
    if (str_contains($msg, 'approved') || str_contains($msg, 'collect')) {
        return $isAdmin
            ? ['/loantrack/admin/approvals.php',  'View Approvals']
            : ['/loantrack/staff/my_bookings.php','My Bookings'];
    }
    if (str_contains($msg, 'rejected') || str_contains($msg, 'due back') || str_contains($msg, 'remaining')) {
        return ['/loantrack/staff/my_bookings.php','My Bookings'];
    }
    if (str_contains($msg, 'booking request') || str_contains($msg, 'new booking')) {
        return ['/loantrack/admin/approvals.php', 'View Approvals'];
    }
    return $isAdmin
        ? ['/loantrack/admin/dashboard.php', 'Dashboard']
        : ['/loantrack/staff/dashboard.php', 'Dashboard'];
}

include __DIR__ . '/includes/header.php';
?>

<div class="page-header page-header-row">
    <div>
        <h1 class="page-title">&#128276; Notifications</h1>
        <p class="page-subtitle">
            <?php if ($unread > 0): ?>
                You have <strong style="color:var(--accent)"><?= $unread ?> unread</strong> notification<?= $unread > 1 ? 's' : '' ?>.
            <?php else: ?>
                All notifications are up to date.
            <?php endif; ?>
        </p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <?php if ($unread > 0): ?>
            <a href="?mark_all_read=1" class="btn btn-secondary btn-sm">&#10003; Mark All Read</a>
        <?php endif; ?>
        <a href="?clear_read=1" class="btn btn-secondary btn-sm"
           onclick="return confirm('Delete all read notifications?')">&#128465; Clear Read</a>
    </div>
</div>

<?php if ($isAdmin && $overdueItems && $overdueItems->num_rows > 0): ?>
<div class="card" style="margin-bottom:24px;border-left:4px solid var(--red);">
    <div class="card-title" style="color:var(--red);justify-content:space-between;">
        <span>&#128680; Currently Overdue — <?= $overdueItems->num_rows ?> item<?= $overdueItems->num_rows > 1 ? 's' : '' ?></span>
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
            <?php while ($ov = $overdueItems->fetch_assoc()): ?>
                <tr style="background:var(--red-bg)">
                    <td>
                        <strong><?= htmlspecialchars($ov['full_name']) ?></strong><br>
                        <span style="font-size:12px;color:var(--text3)"><?= htmlspecialchars($ov['email']) ?></span>
                    </td>
                    <td><strong><?= htmlspecialchars($ov['equipment_name']) ?></strong></td>
                    <td class="td-mono" style="color:var(--red)"><?= date('d M Y', strtotime($ov['end_date'])) ?></td>
                    <td><span style="color:var(--red);font-weight:800"><?= $ov['days_over'] ?> day<?= $ov['days_over'] > 1 ? 's' : '' ?></span></td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <p style="font-size:12px;color:var(--text3);margin-top:12px;padding:0 4px">
        &#8505; Staff members with overdue items are automatically notified each time they log in.
    </p>
</div>
<?php endif; ?>

<?php
$allNotifs  = [];
while ($n = $notifs->fetch_assoc()) $allNotifs[] = $n;
$unreadList = array_filter($allNotifs, fn($n) => !$n['is_read']);
$readList   = array_filter($allNotifs, fn($n) =>  $n['is_read']);

$typeColors = ['danger'=>'var(--red)','warning'=>'var(--yellow)','success'=>'var(--green)','info'=>'var(--blue)'];
?>

<?php if (empty($allNotifs)): ?>
    <div class="card">
        <div class="empty-state">
            <span class="empty-state-icon">&#128276;</span>
            <p>No notifications yet. You are all caught up!</p>
        </div>
    </div>
<?php endif; ?>

<!-- Unread -->
<?php if (!empty($unreadList)): ?>
<div style="margin-bottom:10px;font-size:12px;font-weight:700;color:var(--text2);text-transform:uppercase;letter-spacing:.06em">
    New &mdash; <?= count($unreadList) ?> unread
</div>
<?php foreach ($unreadList as $n):
    [$link, $label] = getNotifLink($n['message'], $isAdmin);
    $col = $typeColors[$n['type']] ?? 'var(--blue)';
?>
<div style="background:var(--surface);border:1px solid var(--border);border-left:4px solid <?= $col ?>;border-radius:var(--radius);padding:16px 18px;margin-bottom:10px;display:flex;align-items:center;gap:16px;box-shadow:var(--shadow);">
    <div style="width:9px;height:9px;border-radius:50%;background:<?= $col ?>;flex-shrink:0;box-shadow:0 0 6px <?= $col ?>"></div>
    <div style="flex:1">
        <div style="font-size:14px;color:var(--text);line-height:1.5;font-weight:500"><?= htmlspecialchars($n['message']) ?></div>
        <div style="font-size:12px;color:var(--text3);margin-top:3px"><?= date('d M Y H:i', strtotime($n['created_at'])) ?></div>
    </div>
    <div style="display:flex;gap:6px;flex-shrink:0">
        <a href="<?= $link ?>" class="btn btn-primary btn-sm"><?= htmlspecialchars($label) ?> &#8594;</a>
        <a href="?mark_read=<?= $n['id'] ?>" class="btn btn-secondary btn-sm" title="Mark read">&#10003;</a>
        <a href="?delete=<?= $n['id'] ?>" class="btn btn-secondary btn-sm" title="Delete"
           onclick="return confirm('Delete this notification?')">&#10005;</a>
    </div>
</div>
<?php endforeach; ?>

<?php endif; ?>

<!-- Read -->
<?php if (!empty($readList)): ?>
<div style="margin:20px 0 10px;font-size:12px;font-weight:700;color:var(--text3);text-transform:uppercase;letter-spacing:.06em">
    Earlier &mdash; <?= count($readList) ?> read
</div>
<?php foreach ($readList as $n):
    [$link, $label] = getNotifLink($n['message'], $isAdmin);
    $col = $typeColors[$n['type']] ?? 'var(--blue)';
?>
<div style="background:var(--surface2);border:1px solid var(--border);border-left:4px solid var(--border2);border-radius:var(--radius);padding:13px 18px;margin-bottom:8px;display:flex;align-items:center;gap:16px;opacity:0.75;">
    <div style="width:7px;height:7px;border-radius:50%;background:var(--border2);flex-shrink:0"></div>
    <div style="flex:1">
        <div style="font-size:13px;color:var(--text2);line-height:1.5"><?= htmlspecialchars($n['message']) ?></div>
        <div style="font-size:11px;color:var(--text3);margin-top:2px"><?= date('d M Y H:i', strtotime($n['created_at'])) ?></div>
    </div>
    <div style="display:flex;gap:6px;flex-shrink:0">
        <a href="<?= $link ?>" class="btn btn-secondary btn-sm"><?= htmlspecialchars($label) ?> &#8594;</a>
        <a href="?delete=<?= $n['id'] ?>" class="btn btn-secondary btn-sm" title="Delete"
           onclick="return confirm('Delete this notification?')">&#10005;</a>
    </div>
</div>
<?php endforeach; ?>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
