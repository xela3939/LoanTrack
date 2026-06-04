<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
requireLogin();
$pageTitle = 'My Bookings';
$uid = (int)$_SESSION['user_id'];
$msg = $err = '';

// Handle cancel
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel') {
    $bid = (int)($_POST['booking_id'] ?? 0);
    $b = $conn->query("SELECT * FROM bookings WHERE id=$bid AND user_id=$uid AND approval_status IN ('Pending','Approved')")->fetch_assoc();
    if ($b) {
        $conn->query("UPDATE bookings SET approval_status='Cancelled', admin_notes='Cancelled by staff member.' WHERE id=$bid");
        $conn->query("UPDATE equipment SET status='Available', next_available_date=NULL WHERE id=" . $b['equipment_id']);
        $msg = 'Booking #' . $bid . ' has been cancelled. The equipment is now available again.';
    } else {
        $err = 'Cannot cancel this booking. Only Pending or Approved (not yet collected) bookings can be cancelled.';
    }
}

$filter  = $_GET['filter'] ?? 'All';
$allowed = ['All','Pending','Approved','Collected','Returned','Rejected','Cancelled'];
if (!in_array($filter, $allowed)) $filter = 'All';
$where = $filter !== 'All' ? "AND b.approval_status='$filter'" : '';

$bookings = $conn->query("
    SELECT b.*, e.equipment_name, e.category, e.asset_code, e.status AS eq_status
    FROM bookings b
    JOIN equipment e ON e.id = b.equipment_id
    WHERE b.user_id = $uid $where
    ORDER BY b.request_date DESC
");

$rejectedWithNotes = $conn->query("
    SELECT COUNT(*) c FROM bookings
    WHERE user_id=$uid AND approval_status='Rejected' AND admin_notes IS NOT NULL AND admin_notes != '' AND admin_notes != 'Cancelled by staff member.'
")->fetch_assoc()['c'];

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header page-header-row">
    <div>
        <h1 class="page-title">My Bookings</h1>
        <p class="page-subtitle">View, track, and manage your equipment booking requests.</p>
    </div>
    <a href="<?= BASE_URL ?>staff/equipment.php" class="btn btn-primary">+ New Booking</a>
</div>

<?php if ($msg): ?><div class="alert alert-success">&#10003; <?= htmlspecialchars($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-error">&#9888; <?= htmlspecialchars($err) ?></div><?php endif; ?>

<?php if ($rejectedWithNotes > 0 && $filter !== 'Rejected'): ?>
<div class="alert alert-warning">
    &#9888; You have <?= $rejectedWithNotes ?> rejected booking<?= $rejectedWithNotes > 1 ? 's' : '' ?> with a reason from admin.
    <a href="?filter=Rejected" style="color:inherit;font-weight:700;margin-left:6px">View &#8594;</a>
</div>
<?php endif; ?>

<div style="display:flex;gap:6px;margin-bottom:20px;flex-wrap:wrap;">
    <?php foreach ($allowed as $f): ?>
        <a href="?filter=<?= $f ?>" class="btn <?= $filter === $f ? 'btn-primary' : 'btn-secondary' ?> btn-sm"><?= $f ?></a>
    <?php endforeach; ?>
</div>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Equipment</th>
                <th>Dates</th>
                <th>Duration</th>
                <th>Status</th>
                <th>Reason / Admin Notes</th>
                <th>Actual Return</th>
                <th>Requested</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
        <?php if ($bookings->num_rows === 0): ?>
            <tr><td colspan="9" style="text-align:center;padding:40px;color:var(--text3)">
                No <?= strtolower($filter) ?> bookings found.
                <?php if ($filter === 'All'): ?><br><a href="<?= BASE_URL ?>staff/equipment.php" style="color:var(--accent)">Browse equipment to make your first booking.</a><?php endif; ?>
            </td></tr>
        <?php endif; ?>
        <?php while ($row = $bookings->fetch_assoc()): ?>
            <tr style="<?= $row['approval_status']==='Rejected' ? 'background:rgba(239,68,68,0.04)' : '' ?>">
                <td class="td-mono">#<?= $row['id'] ?></td>
                <td>
                    <strong><?= htmlspecialchars($row['equipment_name']) ?></strong><br>
                    <span style="font-size:12px;color:var(--text3)"><?= $row['category'] ?> &middot; <?= htmlspecialchars($row['asset_code']) ?></span>
                </td>
                <td class="td-mono"><?= $row['start_date'] ?><br>&#8594; <?= $row['end_date'] ?></td>
                <td><?= $row['duration_days'] ?> day<?= $row['duration_days'] > 1 ? 's' : '' ?></td>
                <td><?= approvalBadge($row['approval_status']) ?></td>
                <td style="max-width:220px">
                    <?php if ($row['admin_notes'] && $row['admin_notes'] !== 'Cancelled by staff member.'): ?>
                        <div style="display:flex;align-items:flex-start;gap:6px">
                            <?php if ($row['approval_status'] === 'Rejected'): ?>
                                <span style="font-size:16px;color:var(--red);line-height:1.4;flex-shrink:0">&#10005;</span>
                                <div>
                                    <span style="font-size:11px;font-weight:700;color:var(--red);text-transform:uppercase;letter-spacing:.04em;display:block;margin-bottom:2px">Rejection Reason</span>
                                    <span style="font-size:13px;color:var(--text);line-height:1.5"><?= htmlspecialchars($row['admin_notes']) ?></span>
                                </div>
                            <?php else: ?>
                                <span style="font-size:16px;color:var(--accent);line-height:1.4;flex-shrink:0">&#8505;</span>
                                <span style="font-size:13px;color:var(--text2)"><?= htmlspecialchars($row['admin_notes']) ?></span>
                            <?php endif; ?>
                        </div>
                    <?php elseif ($row['admin_notes'] === 'Cancelled by staff member.'): ?>
                        <span style="font-size:13px;color:var(--text3)">You cancelled this booking.</span>
                    <?php else: ?>
                        <span style="color:var(--text3);font-size:13px">
                            <?= $row['approval_status'] === 'Pending' ? '<span style="color:var(--yellow)">&#9203; Awaiting admin review</span>' : '&#8212;' ?>
                        </span>
                    <?php endif; ?>
                </td>
                <td class="td-mono">
                    <?php if ($row['actual_return_date']): ?>
                        <span style="color:var(--green)"><?= $row['actual_return_date'] ?></span>
                        <?php if ($row['actual_return_date'] < $row['end_date']): ?>
                            <br><span style="font-size:11px;color:var(--yellow)">&#8629; Early</span>
                        <?php endif; ?>
                    <?php else: ?>
                        <span style="color:var(--text3)">&#8212;</span>
                    <?php endif; ?>
                </td>
                <td class="td-mono"><?= date('d M Y', strtotime($row['request_date'])) ?></td>
                <td>
                    <?php if (in_array($row['approval_status'], ['Pending','Approved'])): ?>
                        <button class="btn btn-danger btn-sm" onclick="openModal('modal-cancel-<?= $row['id'] ?>')">
                            &#10005; Cancel
                        </button>
                        <!-- Cancel confirm modal -->
                        <div class="modal-overlay" id="modal-cancel-<?= $row['id'] ?>">
                            <div class="modal" style="max-width:400px">
                                <button class="modal-close" onclick="closeModal('modal-cancel-<?= $row['id'] ?>')">&#10005;</button>
                                <h3>Cancel Booking #<?= $row['id'] ?>?</h3>
                                <p style="color:var(--text2);font-size:14px;margin:12px 0 20px">
                                    Are you sure you want to cancel your request for <strong><?= htmlspecialchars($row['equipment_name']) ?></strong>?
                                    The equipment will return to Available immediately. Note: once an item has been collected it cannot be cancelled.
                                </p>
                                <form method="POST" style="display:flex;gap:8px">
                                    <input type="hidden" name="action" value="cancel">
                                    <input type="hidden" name="booking_id" value="<?= $row['id'] ?>">
                                    <button type="submit" class="btn btn-danger" style="flex:1;justify-content:center">Yes, Cancel It</button>
                                    <button type="button" class="btn btn-secondary" onclick="closeModal('modal-cancel-<?= $row['id'] ?>')" style="flex:1;justify-content:center">Keep It</button>
                                </form>
                            </div>
                        </div>
                    <?php else: ?>
                        <span style="color:var(--text3);font-size:13px">&#8212;</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
