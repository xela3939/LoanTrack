<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
requireAdmin();
$pageTitle = 'Booking Approvals';
$msg = $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $bid    = (int)($_POST['booking_id'] ?? 0);
    $notes  = trim($_POST['admin_notes'] ?? '');

    if ($action === 'approve' && $bid) {
        $b = $conn->query("SELECT * FROM bookings WHERE id=$bid AND approval_status='Pending'")->fetch_assoc();
        if ($b) {
            $conn->query("UPDATE bookings SET approval_status='Approved', admin_notes='" . $conn->real_escape_string($notes) . "' WHERE id=$bid");
            $conn->query("UPDATE equipment SET status='Booked', next_available_date='" . $b['end_date'] . "' WHERE id=" . $b['equipment_id']);
            $msg = 'Booking #' . $bid . ' approved. Ready for collection.';
        }

    } elseif ($action === 'reject' && $bid) {
        $b = $conn->query("SELECT * FROM bookings WHERE id=$bid AND approval_status='Pending'")->fetch_assoc();
        if ($b) {
            $conn->query("UPDATE bookings SET approval_status='Rejected', admin_notes='" . $conn->real_escape_string($notes) . "' WHERE id=$bid");
            $conn->query("UPDATE equipment SET status='Available', next_available_date=NULL WHERE id=" . $b['equipment_id']);
            $msg = 'Booking #' . $bid . ' rejected. Equipment is now Available.';
        }

    } elseif ($action === 'cancel_approved' && $bid) {
        // Admin cancels an approved-but-not-yet-collected booking
        $b = $conn->query("SELECT * FROM bookings WHERE id=$bid AND approval_status='Approved'")->fetch_assoc();
        if ($b) {
            $conn->query("UPDATE bookings SET approval_status='Cancelled', admin_notes='Cancelled by admin before collection.' WHERE id=$bid");
            $conn->query("UPDATE equipment SET status='Available', next_available_date=NULL WHERE id=" . $b['equipment_id']);
            $msg = 'Booking #' . $bid . ' cancelled. Equipment is now Available.';
        }

    } elseif ($action === 'collect' && $bid) {
        $enteredBarcode = trim($_POST['barcode'] ?? '');
        $b = $conn->query("
            SELECT b.*, e.barcode, e.equipment_name
            FROM bookings b
            JOIN equipment e ON e.id = b.equipment_id
            WHERE b.id = $bid AND b.approval_status = 'Approved'
        ")->fetch_assoc();

        if (!$b) {
            $err = 'Booking not found or not in Approved status.';
        } elseif ($enteredBarcode !== $b['barcode']) {
            $err = 'Wrong barcode for "' . htmlspecialchars($b['equipment_name']) . '". Check you have the correct item and try again.';
        } else {
            $conn->query("UPDATE bookings SET approval_status='Collected', collected_at=NOW() WHERE id=$bid");
            $msg = '"' . htmlspecialchars($b['equipment_name']) . '" collected successfully. Booking #' . $bid . ' is now active.';
        }
    }
}

$filter  = $_GET['filter'] ?? 'Pending';
$search  = trim($_GET['search'] ?? '');
$allowed = ['Pending','Approved','Collected','Returned','Rejected','Cancelled','All'];
if (!in_array($filter, $allowed)) $filter = 'Pending';

$conditions = [];
if ($filter !== 'All') $conditions[] = "b.approval_status='" . $conn->real_escape_string($filter) . "'";
if ($search) {
    $s = $conn->real_escape_string($search);
    $conditions[] = "(u.full_name LIKE '%$s%' OR u.email LIKE '%$s%' OR e.equipment_name LIKE '%$s%' OR e.asset_code LIKE '%$s%')";
}
$where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

$bookings = $conn->query("
    SELECT b.*, u.full_name, u.email, e.equipment_name, e.category, e.asset_code, e.barcode
    FROM bookings b
    JOIN users u ON u.id = b.user_id
    JOIN equipment e ON e.id = b.equipment_id
    $where
    ORDER BY b.request_date DESC
");

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header page-header-row">
    <div>
        <h1 class="page-title">Booking Approvals</h1>
        <p class="page-subtitle">Approve requests, verify collection by barcode, and manage cancellations.</p>
    </div>
</div>

<!-- Workflow steps -->
<div style="margin-bottom:24px;padding:16px 20px;background:var(--surface2);border-left:3px solid var(--accent);border-radius:0 8px 8px 0;font-size:13px;color:var(--text2);line-height:2;">
    <strong style="color:var(--text);display:block;margin-bottom:4px;">Booking workflow</strong>
    <span class="badge badge-pending">Pending</span> &nbsp;Admin approves or rejects &nbsp;
    <span style="color:var(--text3)">&#8594;</span> &nbsp;
    <span class="badge badge-available">Approved</span> &nbsp;Admin scans barcode to hand over item &nbsp;
    <span style="color:var(--text3)">&#8594;</span> &nbsp;
    <span class="badge badge-disinfection">Collected</span> &nbsp;Staff uses equipment &nbsp;
    <span style="color:var(--text3)">&#8594;</span> &nbsp;
    <span class="badge badge-booked">Returned</span> &nbsp;via Returns page
    <br>
    <span style="color:var(--yellow)">&#9888;</span> &nbsp;Approved bookings can be cancelled (not yet collected). Once collected the item must go through the Returns process.
</div>

<?php if ($msg): ?><div class="alert alert-success">&#10003; <?= htmlspecialchars($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-error">&#9888; <?= htmlspecialchars($err) ?></div><?php endif; ?>

<!-- Search -->
<form method="GET" style="margin-bottom:16px;display:flex;gap:8px;flex-wrap:wrap;">
    <input type="hidden" name="filter" value="<?= htmlspecialchars($filter) ?>">
    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
           placeholder="Search by staff name, email or equipment..."
           style="flex:1;min-width:220px">
    <button type="submit" class="btn btn-primary btn-sm">Search</button>
    <?php if ($search): ?>
        <a href="?filter=<?= $filter ?>" class="btn btn-secondary btn-sm">&#10005; Clear</a>
    <?php endif; ?>
</form>

<!-- Filter tabs -->
<div style="display:flex;gap:6px;margin-bottom:20px;flex-wrap:wrap;">
    <?php foreach ($allowed as $f): ?>
        <a href="?filter=<?= $f ?>&search=<?= urlencode($search) ?>"
           class="btn <?= $filter === $f ? 'btn-primary' : 'btn-secondary' ?> btn-sm"><?= $f ?></a>
    <?php endforeach; ?>
</div>

<?php if ($search): ?>
<div class="alert alert-info" style="margin-bottom:12px">
    Showing results for "<strong><?= htmlspecialchars($search) ?></strong>" - <?= $bookings->num_rows ?> result<?= $bookings->num_rows !== 1 ? 's' : '' ?> found.
</div>
<?php endif; ?>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Staff Member</th>
                <th>Equipment</th>
                <th>Booking Period</th>
                <th>Duration</th>
                <th>Status</th>
                <th>Collected At</th>
                <th>Admin Notes</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php if ($bookings->num_rows === 0): ?>
            <tr><td colspan="9" style="text-align:center;color:var(--text3);padding:40px">
                No <?= strtolower($filter) ?> bookings found.
            </td></tr>
        <?php endif; ?>
        <?php while ($row = $bookings->fetch_assoc()): ?>
            <tr>
                <td class="td-mono">#<?= $row['id'] ?></td>
                <td>
                    <a href="<?= BASE_URL ?>admin/user_history.php?id=<?= $row['user_id'] ?>"
                       style="color:var(--accent);text-decoration:none;font-weight:600">
                        <?= htmlspecialchars($row['full_name']) ?>
                    </a><br>
                    <span style="font-size:12px;color:var(--text3)"><?= htmlspecialchars($row['email']) ?></span>
                </td>
                <td>
                    <strong><?= htmlspecialchars($row['equipment_name']) ?></strong><br>
                    <span style="font-size:12px;color:var(--text3)"><?= $row['category'] ?> &middot; <?= htmlspecialchars($row['asset_code']) ?></span>
                </td>
                <td class="td-mono"><?= $row['start_date'] ?><br>to <?= $row['end_date'] ?></td>
                <td><?= $row['duration_days'] ?> day<?= $row['duration_days'] > 1 ? 's' : '' ?></td>
                <td><?= approvalBadge($row['approval_status']) ?></td>
                <td>
                    <?php if ($row['collected_at']): ?>
                        <span style="color:var(--green);font-size:13px">
                            &#10003; <?= date('d M Y H:i', strtotime($row['collected_at'])) ?>
                        </span>
                    <?php elseif ($row['approval_status'] === 'Approved'): ?>
                        <span style="color:var(--yellow);font-size:13px">&#9203; Awaiting collection</span>
                    <?php else: ?>
                        <span style="color:var(--text3);font-size:13px">-</span>
                    <?php endif; ?>
                </td>
                <td style="max-width:180px">
                    <?php if ($row['admin_notes']): ?>
                        <span style="font-size:13px;color:<?= in_array($row['approval_status'],['Rejected','Cancelled']) ? 'var(--red)' : 'var(--text2)' ?>">
                            <?= htmlspecialchars($row['admin_notes']) ?>
                        </span>
                    <?php else: ?>
                        <span style="color:var(--text3);font-size:13px">-</span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ($row['approval_status'] === 'Pending'): ?>
                        <div style="display:flex;gap:4px;flex-wrap:wrap;">
                            <button class="btn btn-success btn-sm" onclick="openApprovalModal(<?= $row['id'] ?>, 'approve')">&#10003; Approve</button>
                            <button class="btn btn-danger btn-sm"  onclick="openApprovalModal(<?= $row['id'] ?>, 'reject')">&#10007; Reject</button>
                        </div>

                    <?php elseif ($row['approval_status'] === 'Approved'): ?>
                        <div style="display:flex;gap:4px;flex-wrap:wrap;">
                            <button class="btn btn-purple btn-sm"
                                onclick="openCollectModal(<?= $row['id'] ?>, <?= htmlspecialchars(json_encode($row['equipment_name'])) ?>, <?= htmlspecialchars(json_encode($row['full_name'])) ?>)">
                                &#128247; Collect
                            </button>
                            <button class="btn btn-danger btn-sm"
                                onclick="openCancelModal(<?= $row['id'] ?>, <?= htmlspecialchars(json_encode($row['equipment_name'])) ?>)">
                                &#10007; Cancel
                            </button>
                        </div>

                    <?php elseif ($row['approval_status'] === 'Collected'): ?>
                        <span style="font-size:12px;color:var(--text3)">
                            Goes to Returns page when staff brings item back.
                        </span>

                    <?php else: ?>
                        <a href="<?= BASE_URL ?>admin/user_history.php?id=<?= $row['user_id'] ?>" class="btn btn-secondary btn-sm">&#128100; History</a>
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
        <button class="modal-close" onclick="closeModal('modal-action')">&#10005;</button>
        <h3 id="modal-action-title">Action</h3>
        <p id="modal-action-desc" style="font-size:13px;color:var(--text2);margin-bottom:16px"></p>
        <form method="POST">
            <input type="hidden" name="booking_id" id="action_bid">
            <input type="hidden" name="action" id="action_type">
            <div class="form-group">
                <label id="notes-label">Notes</label>
                <textarea name="admin_notes" id="admin_notes_text" rows="3"
                    placeholder="Add a reason or notes (visible to staff)..."></textarea>
            </div>
            <button type="submit" class="btn" id="action_submit_btn" style="width:100%;justify-content:center">Confirm</button>
        </form>
    </div>
</div>

<!-- Collect / Barcode Modal -->
<div class="modal-overlay" id="modal-collect">
    <div class="modal" style="max-width:440px">
        <button class="modal-close" onclick="closeModal('modal-collect')">&#10005;</button>
        <h3>&#128247; Confirm Collection</h3>
        <div style="background:var(--surface2);border:1px solid var(--border);border-radius:8px;padding:14px;margin-bottom:20px;">
            <div style="font-size:12px;color:var(--text3);text-transform:uppercase;letter-spacing:.05em;margin-bottom:4px">Handing over to</div>
            <div id="collect-staff-name" style="font-size:15px;font-weight:700;color:var(--text)"></div>
            <div style="font-size:12px;color:var(--text3);margin-top:6px">Equipment: <span id="collect-equip-name" style="color:var(--text2)"></span></div>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="collect">
            <input type="hidden" name="booking_id" id="collect_bid">
            <div class="form-group">
                <label>Scan or Enter Barcode</label>
                <input type="text" name="barcode" id="collect_barcode"
                       placeholder="Scan barcode or type it here..."
                       autocomplete="off"
                       style="font-size:20px;letter-spacing:3px;text-align:center;font-family:var(--mono)"
                       required>
                <p class="form-hint" style="margin-top:6px">
                    Scan the barcode on the physical item to confirm it is the correct equipment before handing over.
                    Wrong barcode = cannot proceed.
                </p>
            </div>
            <button type="submit" class="btn btn-primary btn-lg" style="width:100%;justify-content:center">
                &#10003; Confirm &amp; Hand Over
            </button>
        </form>
    </div>
</div>

<!-- Cancel Approved Booking Modal -->
<div class="modal-overlay" id="modal-cancel">
    <div class="modal" style="max-width:420px">
        <button class="modal-close" onclick="closeModal('modal-cancel')">&#10005;</button>
        <h3>Cancel Approved Booking</h3>
        <p style="font-size:14px;color:var(--text2);margin:12px 0 6px">
            You are about to cancel the approved booking for:
        </p>
        <div style="background:var(--surface2);border:1px solid var(--border);border-radius:8px;padding:12px;margin-bottom:20px;">
            <strong id="cancel-equip-name" style="color:var(--text)"></strong>
            <p style="font-size:13px;color:var(--text3);margin-top:4px">
                The equipment will return to Available immediately. This can only be done before the item is collected.
            </p>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="cancel_approved">
            <input type="hidden" name="booking_id" id="cancel_bid">
            <div style="display:flex;gap:8px;">
                <button type="submit" class="btn btn-danger" style="flex:1;justify-content:center">Yes, Cancel Booking</button>
                <button type="button" class="btn btn-secondary" onclick="closeModal('modal-cancel')" style="flex:1;justify-content:center">Keep It</button>
            </div>
        </form>
    </div>
</div>

<script>
function openApprovalModal(bid, type) {
    const isApprove = type === 'approve';
    document.getElementById('action_bid').value  = bid;
    document.getElementById('action_type').value = type;
    document.getElementById('modal-action-title').textContent = isApprove ? 'Approve Booking #' + bid : 'Reject Booking #' + bid;
    document.getElementById('modal-action-desc').textContent  = isApprove
        ? 'Equipment will be marked as Booked. A Collect button will appear to verify handover by barcode.'
        : 'Equipment will return to Available. Provide a reason so the staff member understands why.';
    document.getElementById('notes-label').textContent = isApprove ? 'Notes (optional)' : 'Reason for Rejection';
    document.getElementById('admin_notes_text').placeholder = isApprove
        ? 'Optional approval notes...'
        : 'e.g. Item already reserved for a scheduled event on those dates.';
    const btn = document.getElementById('action_submit_btn');
    btn.textContent = isApprove ? 'Approve Booking' : 'Reject Booking';
    btn.className   = 'btn ' + (isApprove ? 'btn-success' : 'btn-danger');
    btn.style.width = '100%';
    btn.style.justifyContent = 'center';
    openModal('modal-action');
}

function openCollectModal(bid, equipName, staffName) {
    document.getElementById('collect_bid').value = bid;
    document.getElementById('collect-equip-name').textContent = equipName;
    document.getElementById('collect-staff-name').textContent = staffName;
    document.getElementById('collect_barcode').value = '';
    openModal('modal-collect');
    setTimeout(() => document.getElementById('collect_barcode').focus(), 150);
}

function openCancelModal(bid, equipName) {
    document.getElementById('cancel_bid').value = bid;
    document.getElementById('cancel-equip-name').textContent = equipName;
    openModal('modal-cancel');
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
