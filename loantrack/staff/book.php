<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
requireLogin();

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: ' . BASE_URL . 'staff/equipment.php'); exit; }

$eq = $conn->query("SELECT * FROM equipment WHERE id=$id")->fetch_assoc();
if (!$eq) { header('Location: ' . BASE_URL . 'staff/equipment.php'); exit; }

$pageTitle = 'Book ' . $eq['equipment_name'];
$msg = $err = '';

$today = date('Y-m-d');

// Work out the earliest bookable date:
// - If Available: today
// - If Booked/In Disinfection: next_available_date + 1 day (disinfection buffer)
// - If a ?from= param was passed, respect it (but not before the computed minDate)
$computedMin = $today;
$futureBooking = false;
if (in_array($eq['status'], ['Booked', 'In Disinfection']) && !empty($eq['next_available_date'])) {
    $computedMin = $eq['next_available_date']; // next_available_date already set correctly
    $futureBooking = true;
}
$fromParam = $_GET['from'] ?? '';
if ($fromParam && $fromParam > $computedMin) $computedMin = $fromParam;
$minDate = $computedMin;

// Can this item actually be booked?
$canBook = in_array($eq['status'], ['Available', 'Booked', 'In Disinfection'])
           && ($eq['status'] === 'Available' || (!empty($eq['next_available_date']) && $eq['next_available_date'] > $today));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $start_date    = $_POST['start_date'] ?? '';
    $duration_days = (int)($_POST['duration_days'] ?? 1);
    $errors = [];

    if (!$start_date)                      $errors[] = 'Start date is required.';
    if ($start_date < $today)              $errors[] = 'Start date cannot be in the past.';
    if ($start_date < $minDate)            $errors[] = 'This item is not available until ' . date('d M Y', strtotime($minDate)) . '. The next available date already includes the disinfection day.';
    if ($duration_days < 1)               $errors[] = 'Duration must be at least 1 day.';
    if ($duration_days > 14)              $errors[] = 'Duration cannot exceed 14 days.';
    if (!$canBook)                         $errors[] = 'This equipment cannot be booked at this time.';

    if (empty($errors)) {
        $end_date = date('Y-m-d', strtotime($start_date . ' +' . ($duration_days - 1) . ' days'));
        $uid = (int)$_SESSION['user_id'];

        $stmt = $conn->prepare("INSERT INTO bookings (user_id,equipment_id,start_date,end_date,duration_days,approval_status) VALUES (?,?,?,?,?,'Pending')");
        $stmt->bind_param('iissi', $uid, $id, $start_date, $end_date, $duration_days);
        if ($stmt->execute()) {
            // Only change status if currently Available (future bookings don't change current status)
            if ($eq['status'] === 'Available') {
                $conn->query("UPDATE equipment SET status='Pending Approval' WHERE id=$id");
            }
            $msg = "Booking request submitted for <strong>" . htmlspecialchars($eq['equipment_name']) . "</strong> from <strong>$start_date</strong> to <strong>$end_date</strong> ($duration_days day" . ($duration_days > 1 ? 's' : '') . "). Pending admin approval.";
        } else {
            $err = 'Failed to submit booking. Please try again.';
        }
    } else {
        $err = implode('<br>', $errors);
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header page-header-row">
    <div>
        <h1 class="page-title">Request Booking</h1>
        <p class="page-subtitle">Fill in the details to request this equipment.</p>
    </div>
    <a href="<?= BASE_URL ?>staff/equipment.php" class="btn btn-secondary">&#8592; Back</a>
</div>

<?php if ($msg): ?>
    <div class="alert alert-success">&#10003; <?= $msg ?></div>
    <div style="margin-top:16px;display:flex;gap:10px">
        <a href="<?= BASE_URL ?>staff/my_bookings.php" class="btn btn-primary">View My Bookings</a>
        <a href="<?= BASE_URL ?>staff/equipment.php" class="btn btn-secondary">Browse More</a>
    </div>
<?php else: ?>

<?php if ($err): ?><div class="alert alert-error">&#9888; <?= $err ?></div><?php endif; ?>

<?php if ($futureBooking): ?>
<div class="alert alert-info">
    &#128197; <strong>Future Booking:</strong> This item is currently <?= $eq['status'] ?>.
    You can pre-book it from <strong><?= date('d M Y', strtotime($minDate)) ?></strong> onwards.
    The next available date already includes the disinfection day.
</div>
<?php elseif (!$canBook): ?>
<div class="alert alert-warning">&#9888; This item is <strong><?= $eq['status'] ?></strong> and cannot be booked right now.</div>
<?php endif; ?>

<div class="two-col" style="align-items:start;">
    <div class="card">
        <div class="card-title">&#128230; Equipment Details</div>
        <div style="margin-bottom:16px">
            <?= statusBadge($eq['status']) ?>
            <span class="equip-category" style="margin-left:6px"><?= $eq['category'] ?></span>
        </div>
        <div class="detail-grid" style="margin-bottom:16px">
            <div class="detail-item">
                <label>Equipment Name</label>
                <span><?= htmlspecialchars($eq['equipment_name']) ?></span>
            </div>
            <div class="detail-item">
                <label>Asset Code</label>
                <span><?= htmlspecialchars($eq['asset_code'] ?: '&#8212;') ?></span>
            </div>
            <div class="detail-item" style="grid-column:1/-1">
                <label>Description</label>
                <span><?= htmlspecialchars($eq['description'] ?: '&#8212;') ?></span>
            </div>
            <?php if ($eq['next_available_date']): ?>
            <div class="detail-item">
                <label>Current Booking Ends</label>
                <span><?= date('d M Y', strtotime($eq['next_available_date'])) ?></span>
            </div>
            <div class="detail-item">
                <label>Earliest You Can Book</label>
                <span style="color:var(--green);font-weight:600"><?= date('d M Y', strtotime($minDate)) ?></span>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-title">&#128197; Booking Request</div>
        <form method="POST">
            <div class="form-group">
                <label>Start Date *</label>
                <input type="date" id="start_date" name="start_date"
                       min="<?= $minDate ?>"
                       value="<?= htmlspecialchars($_POST['start_date'] ?? $minDate) ?>"
                       required
                       <?= !$canBook ? 'disabled' : '' ?>>
                <p class="form-hint">
                    <?php if ($futureBooking): ?>
                        Earliest date: <strong><?= date('d M Y', strtotime($minDate)) ?></strong> (1 day disinfection buffer included)
                    <?php else: ?>
                        Earliest available: <?= date('d M Y', strtotime($minDate)) ?>
                    <?php endif; ?>
                </p>
            </div>
            <div class="form-group">
                <label>Duration (Days) *</label>
                <input type="number" id="duration_days" name="duration_days"
                       min="1" max="14"
                       value="<?= htmlspecialchars($_POST['duration_days'] ?? '1') ?>"
                       required
                       <?= !$canBook ? 'disabled' : '' ?>>
                <p class="form-hint">Minimum: 1 day &nbsp;|&nbsp; Maximum: 14 days</p>
            </div>
            <div class="form-group">
                <label>End Date (calculated)</label>
                <div style="padding:10px 14px;background:var(--surface2);border:1px solid var(--border);border-radius:8px;color:var(--text2);font-size:14px">
                    <span id="end_date_display">&#8212;</span>
                </div>
            </div>
            <div class="booking-summary" id="booking_summary" style="display:none"></div>
            <div class="alert alert-info" style="margin:16px 0;font-size:13px">
                &#8505; Your request will be reviewed by an administrator before confirmation.
            </div>
            <button type="submit" class="btn btn-primary btn-lg"
                    style="width:100%;justify-content:center"
                    <?= !$canBook ? 'disabled' : '' ?>>
                Submit Booking Request
            </button>
        </form>
    </div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
