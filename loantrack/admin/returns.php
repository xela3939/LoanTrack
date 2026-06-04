<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
requireAdmin();
$pageTitle = 'Returns & Disinfection';
$msg = $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $bid    = (int)($_POST['booking_id'] ?? 0);

    if ($action === 'mark_returned' && $bid) {
        $returnDate = $_POST['actual_return_date'] ?: date('Y-m-d');
        // Only allow returning Collected bookings
        $b = $conn->query("SELECT * FROM bookings WHERE id=$bid AND approval_status='Collected'")->fetch_assoc();
        if ($b) {
            $conn->query("UPDATE bookings SET approval_status='Returned', actual_return_date='$returnDate' WHERE id=$bid");
            $nextAvail = date('Y-m-d', strtotime($returnDate . ' +1 day'));
            $conn->query("UPDATE equipment SET status='In Disinfection', next_available_date='$nextAvail' WHERE id=" . $b['equipment_id']);
            $msg = "Item marked as returned and moved to In Disinfection. Next available: " . date('d M Y', strtotime($nextAvail)) . ".";
        } else {
            $err = 'This booking cannot be returned — it must be in Collected status first.';
        }
    }

    if ($action === 'mark_clean' && $bid) {
        $b = $conn->query("SELECT * FROM bookings WHERE id=$bid AND approval_status IN ('Returned','Collected')")->fetch_assoc();
        if ($b) {
            $conn->query("UPDATE equipment SET status='Available', next_available_date=NULL WHERE id=" . $b['equipment_id']);
            // If still Collected (equipment was in disinfection from a previous booking), mark as Returned too
            if ($b['approval_status'] === 'Collected') {
                $conn->query("UPDATE bookings SET approval_status='Returned', actual_return_date=CURDATE() WHERE id=$bid");
            }
            $msg = 'Equipment marked as cleaned and is now Available.';
        }
    }
}

// Only show Collected bookings (physically with the staff member)
$collected = $conn->query("
    SELECT b.*, u.full_name, e.equipment_name, e.category, e.asset_code, e.status AS eq_status
    FROM bookings b
    JOIN users u ON u.id = b.user_id
    JOIN equipment e ON e.id = b.equipment_id
    WHERE b.approval_status IN ('Collected', 'Returned')
      AND e.status IN ('Booked', 'In Disinfection')
    ORDER BY b.end_date ASC
");

// Count overdue (collected but past end date, not yet returned)
$overdueCount = $conn->query("
    SELECT COUNT(*) c FROM bookings b
    WHERE b.approval_status = 'Collected'
      AND b.end_date < CURDATE()
      AND b.actual_return_date IS NULL
")->fetch_assoc()['c'];

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <h1 class="page-title">Returns &amp; Disinfection</h1>
    <p class="page-subtitle">Manage returns for items that have been collected by staff.</p>
</div>

<?php if ($msg): ?><div class="alert alert-success">&#10003; <?= htmlspecialchars($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-error">&#9888; <?= htmlspecialchars($err) ?></div><?php endif; ?>

<?php if ($overdueCount > 0): ?>
<div class="alert alert-error" style="margin-bottom:12px">
    &#128680; <strong><?= $overdueCount ?> item<?= $overdueCount > 1 ? 's' : '' ?> overdue</strong> - collected but not returned past the due date. Highlighted below.
</div>
<?php endif; ?>

<div style="margin-bottom:20px;padding:16px 20px;background:var(--surface2);border-left:3px solid var(--accent);border-radius:0 8px 8px 0;font-size:13px;color:var(--text2);line-height:2;">
    <strong style="color:var(--text);display:block;margin-bottom:4px;">Returns workflow</strong>
    Only items with status <span class="badge badge-disinfection">Collected</span> appear here - the item must have been physically handed over before it can be returned.<br>
    1. Staff brings item back - Admin clicks <strong>Mark Returned</strong> - status moves to In Disinfection.<br>
    2. Item is cleaned - Admin clicks <strong>Mark Cleaned</strong> - status moves back to Available.<br>
    3. Early returns: enter the actual return date - next available date updates automatically.
</div>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Staff</th>
                <th>Equipment</th>
                <th>Collected</th>
                <th>Due Back</th>
                <th>Actual Return</th>
                <th>Equipment Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
        <?php if ($collected->num_rows === 0): ?>
            <tr>
                <td colspan="8" style="text-align:center;padding:40px;color:var(--text3)">
                    No collected items to return at the moment.<br>
                    <span style="font-size:12px">Items only appear here after they have been collected via the Approvals page.</span>
                </td>
            </tr>
        <?php endif; ?>
        <?php while ($row = $collected->fetch_assoc()):
            $today    = date('Y-m-d');
            $overdue  = $row['approval_status'] === 'Collected' && $row['end_date'] < $today;
        ?>
            <tr style="<?= $overdue ? 'background:rgba(239,68,68,0.05)' : '' ?>">
                <td class="td-mono">#<?= $row['id'] ?></td>
                <td><?= htmlspecialchars($row['full_name']) ?></td>
                <td>
                    <strong><?= htmlspecialchars($row['equipment_name']) ?></strong><br>
                    <span style="font-size:12px;color:var(--text3)"><?= $row['category'] ?> &middot; <?= htmlspecialchars($row['asset_code']) ?></span>
                </td>
                <td class="td-mono" style="color:var(--green)">
                    <?= $row['collected_at'] ? date('d M Y', strtotime($row['collected_at'])) : '-' ?>
                </td>
                <td class="td-mono">
                    <span style="color:<?= $overdue ? 'var(--red)' : 'inherit' ?>">
                        <?= date('d M Y', strtotime($row['end_date'])) ?>
                        <?= $overdue ? ' &#9888;' : '' ?>
                    </span>
                    <?php if ($overdue):
                        $daysOver = (int)((time() - strtotime($row['end_date'])) / 86400);
                    ?>
                        <br><span style="font-size:11px;color:var(--red);font-weight:700"><?= $daysOver ?>d overdue</span>
                    <?php endif; ?>
                </td>
                <td class="td-mono">
                    <?php if ($row['actual_return_date']): ?>
                        <span style="color:var(--green)"><?= date('d M Y', strtotime($row['actual_return_date'])) ?></span>
                        <?php if ($row['actual_return_date'] < $row['end_date']): ?>
                            <br><span style="font-size:11px;color:var(--yellow)">Early return</span>
                        <?php endif; ?>
                    <?php else: ?>
                        <span style="color:var(--text3)">-</span>
                    <?php endif; ?>
                </td>
                <td><?= statusBadge($row['eq_status']) ?></td>
                <td>
                    <?php if ($row['approval_status'] === 'Collected' && $row['eq_status'] === 'Booked'): ?>
                        <button class="btn btn-warning btn-sm"
                            onclick="openReturnModal(<?= $row['id'] ?>, '<?= $row['end_date'] ?>')">
                            &#128229; Mark Returned
                        </button>
                    <?php elseif ($row['eq_status'] === 'In Disinfection'): ?>
                        <form method="POST" style="display:inline">
                            <input type="hidden" name="action" value="mark_clean">
                            <input type="hidden" name="booking_id" value="<?= $row['id'] ?>">
                            <button type="submit" class="btn btn-purple btn-sm">&#129516; Mark Cleaned</button>
                        </form>
                    <?php else: ?>
                        <span style="color:var(--text3);font-size:13px">-</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
</div>

<!-- Return Modal -->
<div class="modal-overlay" id="modal-return">
    <div class="modal" style="max-width:420px">
        <button class="modal-close" onclick="closeModal('modal-return')">&#10005;</button>
        <h3>&#128229; Record Equipment Return</h3>
        <p style="color:var(--text2);font-size:14px;margin-bottom:20px">
            Enter the actual return date. If the item is returned early the system will update availability accordingly.
        </p>
        <form method="POST">
            <input type="hidden" name="action" value="mark_returned">
            <input type="hidden" name="booking_id" id="return_bid">
            <div class="form-group">
                <label>Actual Return Date</label>
                <input type="date" name="actual_return_date" id="return_date" required>
                <p class="form-hint">Defaults to today. Change if recording a past return date.</p>
            </div>
            <button type="submit" class="btn btn-warning" style="width:100%;justify-content:center">Confirm Return</button>
        </form>
    </div>
</div>

<script>
function openReturnModal(bid, endDate) {
    document.getElementById('return_bid').value  = bid;
    document.getElementById('return_date').value = new Date().toISOString().split('T')[0];
    document.getElementById('return_date').setAttribute('max', new Date().toISOString().split('T')[0]);
    openModal('modal-return');
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
