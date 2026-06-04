<?php
// LoanTrack - Database Configuration
// Place this file at: htdocs/loantrack/includes/db.php

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'loantrack');
define('SITE_NAME', 'LoanTrack');
define('ORG_NAME', 'NCG Digital Technologies');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die('<div style="font-family:sans-serif;padding:40px;text-align:center;background:#fff0f0;color:#c00;">
        <h2>Database Connection Failed</h2>
        <p>Please ensure XAMPP MySQL is running and the <strong>loantrack</strong> database exists.</p>
        <p>Error: ' . htmlspecialchars($conn->connect_error) . '</p>
    </div>');
}

$conn->set_charset('utf8mb4');

// Session helper
function getCurrentUser($conn) {
    if (!isset($_SESSION['user_id'])) return null;
    $id = (int)$_SESSION['user_id'];
    $res = $conn->query("SELECT * FROM users WHERE id = $id LIMIT 1");
    return $res ? $res->fetch_assoc() : null;
}

function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: ' . BASE_URL . 'login.php');
        exit;
    }
}

function requireAdmin() {
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
        header('Location: ' . BASE_URL . 'login.php');
        exit;
    }
}

// Base URL
define('BASE_URL', '/loantrack/');

// Status badge helper
function statusBadge($status) {
    $map = [
        'Available'       => ['class' => 'badge-available',    'icon' => '✓'],
        'Pending Approval'=> ['class' => 'badge-pending',      'icon' => '⏳'],
        'Booked'          => ['class' => 'badge-booked',       'icon' => '🔒'],
        'In Disinfection' => ['class' => 'badge-disinfection', 'icon' => '🧼'],
        'Unavailable'     => ['class' => 'badge-unavailable',  'icon' => '✗'],
    ];
    $b = $map[$status] ?? ['class' => 'badge-unavailable', 'icon' => '?'];
    return '<span class="badge ' . $b['class'] . '">' . $b['icon'] . ' ' . htmlspecialchars($status) . '</span>';
}

function approvalBadge($status) {
    $map = [
        'Pending'   => 'badge-pending',
        'Approved'  => 'badge-available',
        'Collected' => 'badge-disinfection',
        'Returned'  => 'badge-booked',
        'Rejected'  => 'badge-unavailable',
        'Cancelled' => 'badge-unavailable',
    ];
    $cls = $map[$status] ?? 'badge-unavailable';
    return '<span class="badge ' . $cls . '">' . htmlspecialchars($status) . '</span>';
}

// ---- NOTIFICATION HELPERS ----

function addNotification($conn, $userId, $message, $type = 'info') {
    // Silently skip if notifications table doesn't exist
    $check = $conn->query("SHOW TABLES LIKE 'notifications'");
    if (!$check || $check->num_rows === 0) return;
    // Avoid duplicates: don't add same message if already unread today
    $safe = $conn->real_escape_string($message);
    $uid  = (int)$userId;
    $existing = $conn->query("
        SELECT id FROM notifications
        WHERE user_id=$uid AND message='$safe'
          AND DATE(created_at)=CURDATE()
        LIMIT 1
    ");
    if ($existing && $existing->num_rows > 0) return;
    $conn->query("INSERT INTO notifications (user_id,message,type) VALUES ($uid,'$safe','$type')");
}

function generateNotifications($conn, $user) {
    if (!$user) return;
    $uid  = (int)$user['id'];
    $role = $user['role'];

    if ($role === 'staff') {
        // 1. Overdue: collected but not returned, past end_date
        $overdue = $conn->query("
            SELECT b.id, b.end_date, e.equipment_name
            FROM bookings b
            JOIN equipment e ON e.id = b.equipment_id
            WHERE b.user_id=$uid AND b.approval_status='Collected'
              AND b.end_date < CURDATE() AND b.actual_return_date IS NULL
        ");
        while ($r = $overdue->fetch_assoc()) {
            $days = (int)((time() - strtotime($r['end_date'])) / 86400);
            addNotification($conn, $uid,
                "OVERDUE: Your loan of \"{$r['equipment_name']}\" was due back on {$r['end_date']} ({$days} day(s) ago). Please return it immediately.",
                'danger');
        }

        // 2. Due soon: collected, end_date within 2 days
        $soon = $conn->query("
            SELECT b.id, b.end_date, e.equipment_name
            FROM bookings b
            JOIN equipment e ON e.id = b.equipment_id
            WHERE b.user_id=$uid AND b.approval_status='Collected'
              AND b.end_date >= CURDATE()
              AND b.end_date <= DATE_ADD(CURDATE(), INTERVAL 2 DAY)
              AND b.actual_return_date IS NULL
        ");
        while ($r = $soon->fetch_assoc()) {
            $days = (int)((strtotime($r['end_date']) - time()) / 86400) + 1;
            addNotification($conn, $uid,
                "Reminder: \"{$r['equipment_name']}\" is due back on {$r['end_date']} ({$days} day(s) remaining). Please plan your return.",
                'warning');
        }

        // 3. Booking approved
        $approved = $conn->query("
            SELECT b.id, e.equipment_name, b.start_date
            FROM bookings b
            JOIN equipment e ON e.id = b.equipment_id
            WHERE b.user_id=$uid AND b.approval_status='Approved'
              AND DATE(b.request_date) >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
        ");
        while ($r = $approved->fetch_assoc()) {
            addNotification($conn, $uid,
                "Your booking for \"{$r['equipment_name']}\" (from {$r['start_date']}) has been approved. Please collect it from the equipment office.",
                'success');
        }

        // 4. Booking rejected
        $rejected = $conn->query("
            SELECT b.id, e.equipment_name, b.admin_notes
            FROM bookings b
            JOIN equipment e ON e.id = b.equipment_id
            WHERE b.user_id=$uid AND b.approval_status='Rejected'
              AND DATE(b.request_date) >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
              AND (b.admin_notes IS NULL OR b.admin_notes != 'Cancelled by staff member.')
        ");
        while ($r = $rejected->fetch_assoc()) {
            $reason = $r['admin_notes'] ? " Reason: {$r['admin_notes']}" : '';
            addNotification($conn, $uid,
                "Your booking request for \"{$r['equipment_name']}\" was rejected.{$reason}",
                'danger');
        }
    }

    if ($role === 'admin') {
        // 5. New pending bookings
        $pending = $conn->query("
            SELECT b.id, e.equipment_name, u.full_name, b.request_date
            FROM bookings b
            JOIN equipment e ON e.id = b.equipment_id
            JOIN users u ON u.id = b.user_id
            WHERE b.approval_status='Pending'
              AND b.request_date >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
        ");
        while ($r = $pending->fetch_assoc()) {
            addNotification($conn, $uid,
                "New booking request: {$r['full_name']} requested \"{$r['equipment_name']}\". Awaiting your approval.",
                'info');
        }

        // 6. Overdue items (collected by staff but not returned)
        $overdue = $conn->query("
            SELECT b.id, b.end_date, e.equipment_name, u.full_name
            FROM bookings b
            JOIN equipment e ON e.id = b.equipment_id
            JOIN users u ON u.id = b.user_id
            WHERE b.approval_status='Collected'
              AND b.end_date < CURDATE()
              AND b.actual_return_date IS NULL
        ");
        while ($r = $overdue->fetch_assoc()) {
            $days = (int)((time() - strtotime($r['end_date'])) / 86400);
            addNotification($conn, $uid,
                "Overdue: {$r['full_name']} has not returned \"{$r['equipment_name']}\" (due: {$r['end_date']}, {$days} day(s) overdue).",
                'danger');
        }
    }
}
// ---- PASSWORD VALIDATION ----
function validatePassword($password) {
    $errors = [];
    if (strlen($password) < 8)
        $errors[] = 'At least 8 characters long';
    if (!preg_match('/[A-Z]/', $password))
        $errors[] = 'At least one uppercase letter (A-Z)';
    if (!preg_match('/[a-z]/', $password))
        $errors[] = 'At least one lowercase letter (a-z)';
    if (!preg_match('/[0-9]/', $password))
        $errors[] = 'At least one number (0-9)';
    return $errors; // empty = valid
}
