<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
requireAdmin();

$uid = (int)($_GET['id'] ?? 0);
if (!$uid) { header('Location: ' . BASE_URL . 'admin/reset_password.php'); exit; }

$viewedUser = $conn->query("SELECT * FROM users WHERE id=$uid")->fetch_assoc();
if (!$viewedUser) { header('Location: ' . BASE_URL . 'admin/reset_password.php'); exit; }

$pageTitle = 'History: ' . $viewedUser['full_name'];

// Handle approve/reject actions submitted from this page
$msg = $err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $bid    = (int)($_POST['booking_id'] ?? 0);
    $notes  = trim($_POST['admin_notes'] ?? '');

    if ($action === 'approve' && $bid) {
        $b = $conn->query("SELECT * FROM bookings WHERE id=$bid AND user_id=$uid")->fetch_assoc();
        if ($b) {
            $conn->query("UPDATE bookings SET approval_status='Approved', admin_notes='" . $conn->real_escape_string($notes) . "' WHERE id=$bid");
            $conn->query("UPDATE equipment SET status='Booked', next_available_date='" . $b['end_date'] . "' WHERE id=" . $b['equipment_id']);
            $msg = 'Booking #' . $bid . ' approved.';
        }
    } elseif ($action === 'reject' && $bid) {
        $b = $conn->query("SELECT * FROM bookings WHERE id=$bid AND user_id=$uid")->fetch_assoc();
        if ($b) {
            $conn->query("UPDATE bookings SET approval_status='Rejected', admin_notes='" . $conn->real_escape_string($notes) . "' WHERE id=$bid");
            $conn->query("UPDATE equipment SET status='Available', next_available_date=NULL WHERE id=" . $b['equipment_id']);
            $msg = 'Booking #' . $bid . ' rejected. Equipment is now Available.';
        }
    }
}

// Stats for the VIEWED user
$total    = $conn->query("SELECT COUNT(*) c FROM bookings WHERE user_id=$uid")->fetch_assoc()['c'];
$approved = $conn->query("SELECT COUNT(*) c FROM bookings WHERE user_id=$uid AND approval_status='Approved'")->fetch_assoc()['c'];
$rejected = $conn->query("SELECT COUNT(*) c FROM bookings WHERE user_id=$uid AND approval_status='Rejected'")->fetch_assoc()['c'];
$pending  = $conn->query("SELECT COUNT(*) c FROM bookings WHERE user_id=$uid AND approval_status='Pending'")->fetch_assoc()['c'];
$returned   = $conn->query("SELECT COUNT(*) c FROM bookings WHERE user_id=$uid AND approval_status='Returned'")->fetch_assoc()['c'];
$collected  = $conn->query("SELECT COUNT(*) c FROM bookings WHERE user_id=$uid AND approval_status='Collected'")->fetch_assoc()['c'];
$cancelled  = $conn->query("SELECT COUNT(*) c FROM bookings WHERE user_id=$uid AND approval_status='Cancelled'")->fetch_assoc()['c'];

// Bookings with filter
$filter  = $_GET['filter'] ?? 'All';
$allowed = ['All','Pending','Approved','Collected','Returned','Rejected','Cancelled'];
if (!in_array($filter, $allowed)) $filter = 'All';
$where = $filter !== 'All' ? "AND b.approval_status='$filter'" : '';

$bookings = $conn->query("
    SELECT b.*, e.equipment_name, e.category, e.asset_code
    FROM bookings b
    JOIN equipment e ON e.id = b.equipment_id
    WHERE b.user_id = $uid $where
    ORDER BY b.request_date DESC
");

include __DIR__ . '/../includes/header.php';
?>

<!-- Breadcrumb -->
<div style="display:flex;align-items:center;gap:8px;font-size:13px;color:var(--text3);margin-bottom:20px">
    <a href="<?= BASE_URL ?>admin/dashboard.php" style="color:var(--text3);text-decoration:none">Dashboard</a>
    <span>›</span>
    <a href="<?= BASE_URL ?>admin/reset_password.php" style="color:var(--text3);text-decoration:none">Users</a>
    <span>›</span>
    <span style="color:var(--text)">Booking History</span>
</div>

<!-- Profile header card -->
<div class="card" style="margin-bottom:24px;padding:20px 24px;">
    <div style="display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;">
        <div style="display:flex;align-items:center;gap:16px;">
            <!-- Avatar with initial of VIEWED user -->
            <div style="width:56px;height:56px;border-radius:50%;background:linear-gradient(135deg,var(--accent),var(--accent2));display:flex;align-items:center;justify-content:center;font-size:22px;font-weight:700;color:#fff;flex-shrink:0;">
                <?= strtoupper(substr($viewedUser['full_name'], 0, 1)) ?>
            </div>
            <div>
                <!-- Clearly show VIEWED user, not the logged-in admin -->
                <div style="font-size:11px;text-transform:uppercase;letter-spacing:.06em;color:var(--text3);margin-bottom:3px">Viewing history for</div>
                <h1 style="font-size:22px;font-weight:700;letter-spacing:-.3px;color:var(--text);line-height:1.2">
                    <?= htmlspecialchars($viewedUser['full_name']) ?>
                </h1>
                <div style="display:flex;align-items:center;gap:8px;margin-top:4px;">
                    <span style="font-size:13px;color:var(--text2)"><?= htmlspecialchars($viewedUser['email']) ?></span>
                    <span class="badge <?= $viewedUser['role']==='admin' ? 'badge-booked' : 'badge-available' ?>">
                        <?= ucfirst($viewedUser['role']) ?>
                    </span>
                    <span style="font-size:12px;color:var(--text3)">Member since <?= date('M Y', strtotime($viewedUser['created_at'])) ?></span>
                </div>
            </div>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a href="<?= BASE_URL ?>admin/approvals.php" class="btn btn-secondary btn-sm">← Approvals</a>
            <a href="<?= BASE_URL ?>admin/reset_password.php" class="btn btn-secondary btn-sm">👤 All Users</a>
        </div>
    </div>
</div>

<?php if ($msg): ?><div class="alert alert-success">✓ <?= htmlspecialchars($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-error">⚠ <?= htmlspecialchars($err) ?></div><?php endif; ?>

<!-- Stats for the VIEWED user -->
<div class="stats-grid" style="margin-bottom:24px;">
    <div class="stat-card purple">
        <div class="stat-value"><?= $total ?></div>
        <div class="stat-label">📋 Total Requests</div>
    </div>
    <div class="stat-card green">
        <div class="stat-value"><?= $approved ?></div>
        <div class="stat-label">✓ Approved</div>
    </div>
    <div class="stat-card red">
        <div class="stat-value"><?= $rejected ?></div>
        <div class="stat-label">✗ Rejected</div>
    </div>
    <div class="stat-card yellow">
        <div class="stat-value"><?= $pending ?></div>
        <div class="stat-label">⏳ Pending</div>
    </div>
    <div class="stat-card blue">
        <div class="stat-value"><?= $returned ?></div>
        <div class="stat-label">🔄 Returned</div>
    </div>
</div>

<!-- Filter tabs -->
<div style="display:flex;gap:6px;margin-bottom:20px;flex-wrap:wrap;align-items:center;">
    <span style="font-size:13px;color:var(--text3);margin-right:4px">Filter:</span>
    <?php foreach ($allowed as $f): ?>
        <a href="?id=<?= $uid ?>&filter=<?= $f ?>"
           class="btn <?= $filter === $f ? 'btn-primary' : 'btn-secondary' ?> btn-sm">
            <?= $f ?>
            <?php if ($f === 'Pending' && $pending > 0): ?>
                <span style="background:var(--yellow);color:#000;border-radius:99px;padding:1px 6px;font-size:11px;margin-left:2px"><?= $pending ?></span>
            <?php endif; ?>
        </a>
    <?php endforeach; ?>
</div>

<!-- Booking history table -->
<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Equipment</th>
                <th>Dates</th>
                <th>Duration</th>
                <th>Status</th>
                <th>Admin Notes / Reason</th>
                <th>Actual Return</th>
                <th>Requested On</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php if ($bookings->num_rows === 0): ?>
            <tr>
                <td colspan="9" style="text-align:center;padding:40px;color:var(--text3)">
                    No <?= strtolower($filter) !== 'all' ? strtolower($filter) . ' ' : '' ?>bookings found for <?= htmlspecialchars($viewedUser['full_name']) ?>.
                </td>
            </tr>
        <?php endif; ?>
        <?php while ($row = $bookings->fetch_assoc()): ?>
<?php
    $today = date('Y-m-d');
    $isOverdue  = $row['approval_status']==='Collected' && $row['end_date'] < $today && !$row['actual_return_date'];
    $wasLate    = $row['approval_status']==='Returned'  && $row['actual_return_date'] > $row['end_date'];
    $rowClass   = $isOverdue ? 'row-overdue' : ($wasLate ? 'row-due-soon' : '');
?>
            <tr class="<?= $rowClass ?>">
                <td class="td-mono">#<?= $row['id'] ?></td>
                <td>
                    <strong><?= htmlspecialchars($row['equipment_name']) ?></strong><br>
                    <span style="font-size:12px;color:var(--text3)"><?= $row['category'] ?> · <?= htmlspecialchars($row['asset_code']) ?></span>
                </td>
                <td class="td-mono">
                    <?= $row['start_date'] ?><br>
                    <span style="color:var(--text3)">→</span> <?= $row['end_date'] ?>
                </td>
                <td><?= $row['duration_days'] ?> day<?= $row['duration_days'] > 1 ? 's' : '' ?></td>
                <td><?= approvalBadge($row['approval_status']) ?></td>
                <td style="max-width:220px">
                    <?php if ($row['admin_notes']): ?>
                        <div style="display:flex;align-items:flex-start;gap:6px">
                            <?php if ($row['approval_status'] === 'Rejected'): ?>
                                <span style="color:var(--red);font-size:15px;line-height:1.5;flex-shrink:0">✗</span>
                                <span style="font-size:13px;color:var(--red);line-height:1.5"><?= htmlspecialchars($row['admin_notes']) ?></span>
                            <?php else: ?>
                                <span style="color:var(--accent);font-size:15px;line-height:1.5;flex-shrink:0">ℹ</span>
                                <span style="font-size:13px;color:var(--text2);line-height:1.5"><?= htmlspecialchars($row['admin_notes']) ?></span>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <span style="color:var(--text3);font-size:13px">
                            <?= $row['approval_status'] === 'Pending' ? '<span style="color:var(--yellow)">⏳ Awaiting decision</span>' : '—' ?>
                        </span>
                    <?php endif; ?>
                </td>
                <td class="td-mono">
                    <?php if ($row['actual_return_date']): ?>
                        <span style="color:var(--green)"><?= $row['actual_return_date'] ?></span>
                        <?php if ($row['actual_return_date'] < $row['end_date']): ?>
                            <br><span style="font-size:11px;color:var(--yellow)">↩ Early return</span>
                        <?php endif; ?>
                    <?php else: ?>
                        <span style="color:var(--text3)">—</span>
                    <?php endif; ?>
                </td>
                <td class="td-mono"><?= date('d M Y', strtotime($row['request_date'])) ?></td>
                <td>
                    <?php if ($row['approval_status'] === 'Pending'): ?>
                        <div style="display:flex;gap:6px;flex-wrap:wrap;">
                            <button class="btn btn-success btn-sm"
                                onclick="openActionModal(<?= $row['id'] ?>, 'approve', <?= htmlspecialchars(json_encode($row['equipment_name'])) ?>)">
                                ✓ Approve
                            </button>
                            <button class="btn btn-danger btn-sm"
                                onclick="openActionModal(<?= $row['id'] ?>, 'reject', <?= htmlspecialchars(json_encode($row['equipment_name'])) ?>)">
                                ✗ Reject
                            </button>
                        </div>
                    <?php else: ?>
                        <span style="color:var(--text3);font-size:13px">—</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
</div>

<!-- Approve / Reject Modal -->
<div class="modal-overlay" id="modal-action">
    <div class="modal">
        <button class="modal-close" onclick="closeModal('modal-action')">✕</button>
        <h3 id="modal-title">Action</h3>
        <p id="modal-desc" style="font-size:13px;color:var(--text2);margin-bottom:16px;line-height:1.5"></p>
        <form method="POST">
            <input type="hidden" name="booking_id" id="action_bid">
            <input type="hidden" name="action" id="action_type">
            <div class="form-group">
                <label id="notes-label">Notes</label>
                <textarea name="admin_notes" id="action_notes" rows="3"
                    placeholder="Add a reason or notes (visible to the staff member)..."></textarea>
                <p class="form-hint">This will be shown to <?= htmlspecialchars($viewedUser['full_name']) ?> in their bookings.</p>
            </div>
            <button type="submit" class="btn" id="action_btn" style="width:100%;justify-content:center;">Confirm</button>
        </form>
    </div>
</div>

<script>
function openActionModal(bid, type, equipName) {
    const isApprove = type === 'approve';
    document.getElementById('action_bid').value   = bid;
    document.getElementById('action_type').value  = type;
    document.getElementById('modal-title').textContent = isApprove
        ? '✓ Approve Booking #' + bid
        : '✗ Reject Booking #' + bid;
    document.getElementById('modal-desc').innerHTML = isApprove
        ? '<strong>' + equipName + '</strong> will be marked as <span style="color:var(--green)">Booked</span>.'
        : '<strong>' + equipName + '</strong> will return to <span style="color:var(--green)">Available</span>. Please give a reason so the staff member knows why their request was rejected.';
    document.getElementById('notes-label').textContent = isApprove ? 'Notes (optional)' : 'Reason for Rejection';
    document.getElementById('action_notes').placeholder = isApprove
        ? 'Any notes for this approval...'
        : 'e.g. Item is reserved for a scheduled event on those dates.';
    const btn = document.getElementById('action_btn');
    btn.textContent = isApprove ? '✓ Approve Booking' : '✗ Reject Booking';
    btn.className = 'btn ' + (isApprove ? 'btn-success' : 'btn-danger');
    btn.style.width = '100%';
    btn.style.justifyContent = 'center';
    openModal('modal-action');
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
