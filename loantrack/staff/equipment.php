<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
requireLogin();
$pageTitle = 'Browse Equipment';

$categories = ['PC','Laptop','Projector','Controller','Games Console','Other'];
$sort = $_GET['sort'] ?? 'name';
$allowed_sorts = ['name','status','available'];
if (!in_array($sort, $allowed_sorts)) $sort = 'name';

$order = match($sort) {
    'status'    => "FIELD(status,'Available','Pending Approval','In Disinfection','Booked','Unavailable'), equipment_name",
    'available' => "CASE WHEN next_available_date IS NULL THEN '0000-00-00' ELSE next_available_date END ASC, equipment_name",
    default     => "equipment_name ASC"
};

$equipment = $conn->query("SELECT * FROM equipment ORDER BY $order");

// Gather booked periods for calendar (next 60 days)
$calData = $conn->query("
    SELECT e.id, e.equipment_name, e.category, b.start_date, b.end_date, b.approval_status
    FROM bookings b
    JOIN equipment e ON e.id = b.equipment_id
    WHERE b.approval_status IN ('Approved','Pending')
      AND b.end_date >= CURDATE()
      AND b.start_date <= DATE_ADD(CURDATE(), INTERVAL 60 DAY)
    ORDER BY b.start_date ASC
");
$calEvents = [];
while ($row = $calData->fetch_assoc()) {
    $calEvents[] = $row;
}

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <h1 class="page-title">Browse Equipment</h1>
    <p class="page-subtitle">Search, filter, and sort available equipment. Green items can be booked immediately.</p>
</div>

<!-- Filter + Sort bar -->
<div class="filter-bar" style="margin-bottom:12px">
    <input type="text" id="search_input" placeholder="&#128269; Search by name or description...">
    <select id="cat_filter">
        <option value="">All Categories</option>
        <?php foreach ($categories as $c): ?>
            <option value="<?= $c ?>"><?= $c ?></option>
        <?php endforeach; ?>
    </select>
    <select id="sort_select" onchange="window.location='?sort='+this.value">
        <option value="name"      <?= $sort==='name'      ? 'selected' : '' ?>>Sort: A-Z</option>
        <option value="status"    <?= $sort==='status'    ? 'selected' : '' ?>>Sort: Status (Available first)</option>
        <option value="available" <?= $sort==='available' ? 'selected' : '' ?>>Sort: Next Available Date</option>
    </select>
</div>

<!-- Status legend -->
<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:20px;align-items:center;">
    <span style="font-size:13px;color:var(--text3)">Status:</span>
    <span class="badge badge-available">&#10003; Available</span>
    <span class="badge badge-pending">&#9203; Pending Approval</span>
    <span class="badge badge-booked">&#128274; Booked</span>
    <span class="badge badge-disinfection">&#129516; In Disinfection</span>
    <span class="badge badge-unavailable">&#10007; Unavailable</span>
</div>

<!-- Equipment grid -->
<div class="equipment-grid" id="equip-grid">
<?php $equipArr = []; while ($eq = $equipment->fetch_assoc()) { $equipArr[] = $eq; } ?>
<?php foreach ($equipArr as $eq): ?>
    <div class="equip-card"
         data-name="<?= htmlspecialchars($eq['equipment_name']) ?>"
         data-category="<?= $eq['category'] ?>"
         data-desc="<?= htmlspecialchars($eq['description']) ?>">
        <div class="equip-card-header">
            <div>
                <div class="equip-name"><?= htmlspecialchars($eq['equipment_name']) ?></div>
                <span class="equip-category"><?= $eq['category'] ?></span>
            </div>
        </div>
        <p class="equip-desc"><?= htmlspecialchars(substr($eq['description'] ?? '', 0, 100)) ?><?= strlen($eq['description'] ?? '') > 100 ? '&#8230;' : '' ?></p>
        <?php if ($eq['next_available_date'] && $eq['status'] !== 'Available'): ?>
            <div class="next-avail">&#128197; Next available: <?= date('d M Y', strtotime($eq['next_available_date'])) ?></div>
        <?php endif; ?>
        <div class="equip-asset">Asset: <?= htmlspecialchars($eq['asset_code'] ?: 'N/A') ?></div>
        <div class="equip-card-footer">
            <?= statusBadge($eq['status']) ?>
            <?php
            $today = date('Y-m-d');
            // Available: book now
            if ($eq['status'] === 'Available'):
            ?>
                <a href="<?= BASE_URL ?>staff/book.php?id=<?= $eq['id'] ?>" class="btn btn-primary btn-sm">Request Booking</a>
            <?php
            // Booked or In Disinfection with a future next_available_date: offer future booking
            elseif (in_array($eq['status'], ['Booked','In Disinfection']) && !empty($eq['next_available_date']) && $eq['next_available_date'] > $today):
                // next bookable = next_available_date (already includes disinfection buffer)
                $nextBookable = $eq['next_available_date'];
            ?>
                <a href="<?= BASE_URL ?>staff/book.php?id=<?= $eq['id'] ?>&from=<?= $nextBookable ?>"
                   class="btn btn-warning btn-sm"
                   title="Book from <?= date('d M Y', strtotime($nextBookable)) ?>">
                    &#128197; Book from <?= date('d M', strtotime($nextBookable)) ?>
                </a>
            <?php else: ?>
                <button class="btn btn-secondary btn-sm" disabled style="opacity:0.45;cursor:not-allowed">Not Available</button>
            <?php endif; ?>
        </div>
    </div>
<?php endforeach; ?>
</div>

<!-- Availability Calendar -->
<div class="card" style="margin-top:32px;">
    <div class="card-title" style="justify-content:space-between;">
        &#128197; Equipment Availability Calendar
        <span style="font-size:12px;color:var(--text3);font-weight:400">Next 60 days &mdash; approved &amp; pending bookings</span>
    </div>
    <?php if (empty($calEvents)): ?>
        <div class="empty-state"><span class="empty-state-icon">&#128197;</span><p>No upcoming bookings in the next 60 days.</p></div>
    <?php else: ?>
    <div style="overflow-x:auto;">
        <table style="font-size:12px;min-width:600px;">
            <thead>
                <tr>
                    <th style="width:180px;text-align:left;padding:8px 12px;">Equipment</th>
                    <th style="text-align:left;padding:8px 12px;">Booked Period</th>
                    <th style="padding:8px 12px;">Duration</th>
                    <th style="text-align:left;padding:8px 12px;">Next Bookable From</th>
                    <th style="padding:8px 12px;">Status</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($calEvents as $ev):
                $dur = (int)((strtotime($ev['end_date']) - strtotime($ev['start_date'])) / 86400) + 1;
                $nextBookable = date('d M Y', strtotime($ev['end_date'] . ' +1 day'));
            ?>
                <tr>
                    <td style="padding:8px 12px;font-weight:600;color:var(--text)"><?= htmlspecialchars($ev['equipment_name']) ?><br>
                        <span style="color:var(--text3);font-weight:400"><?= $ev['category'] ?></span>
                    </td>
                    <td style="padding:8px 12px;" class="td-mono">
                        <?= date('d M Y', strtotime($ev['start_date'])) ?>
                        &#8594; <?= date('d M Y', strtotime($ev['end_date'])) ?>
                    </td>
                    <td style="padding:8px 12px;text-align:center;"><?= $dur ?>d</td>
                    <td style="padding:8px 12px;color:var(--green);font-family:var(--mono)">
                        &#10003; <?= $nextBookable ?>
                    </td>
                    <td style="padding:8px 12px;"><?= approvalBadge($ev['approval_status']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
