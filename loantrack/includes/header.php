<?php
$user    = getCurrentUser($conn);
$isAdmin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
$currentPage = basename($_SERVER['PHP_SELF'], '.php');

// Auto-generate notifications on every page load
generateNotifications($conn, $user);

// Unread count for bell badge
$uid_notif = (int)($user['id'] ?? 0);
$unread = 0;
try {
    $unread = (int)$conn->query("SELECT COUNT(*) c FROM notifications WHERE user_id=$uid_notif AND is_read=0")->fetch_assoc()['c'];
} catch (Exception $e) { /* notifications table not yet created */ }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? 'LoanTrack') ?> - LoanTrack</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700;800&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>css/main.css">
</head>
<body>
<nav class="navbar">
    <!-- Brand -->
    <a href="<?= BASE_URL ?><?= $isAdmin ? 'admin/dashboard.php' : 'staff/dashboard.php' ?>" class="nav-brand" style="text-decoration:none">
        <div class="nav-brand-icon">&#128230;</div>
        <div>
            <span class="nav-logo-text">LoanTrack</span>
            <span class="nav-org">NCG Digital Technologies</span>
        </div>
    </a>

    <!-- Nav links -->
    <ul class="nav-links">
        <?php if ($isAdmin): ?>
            <li><a href="<?= BASE_URL ?>admin/dashboard.php"     class="<?= $currentPage==='dashboard'     ? 'active':'' ?>">Dashboard</a></li>
            <li><a href="<?= BASE_URL ?>admin/equipment.php"      class="<?= $currentPage==='equipment'      ? 'active':'' ?>">Equipment</a></li>
            <li><a href="<?= BASE_URL ?>admin/approvals.php"      class="<?= $currentPage==='approvals'      ? 'active':'' ?>">Approvals</a></li>
            <li><a href="<?= BASE_URL ?>admin/returns.php"        class="<?= $currentPage==='returns'        ? 'active':'' ?>">Returns</a></li>
            <li><a href="<?= BASE_URL ?>admin/reset_password.php" class="<?= $currentPage==='reset_password' ? 'active':'' ?>">Users</a></li>
        <?php else: ?>
            <li><a href="<?= BASE_URL ?>staff/dashboard.php"   class="<?= $currentPage==='dashboard'   ? 'active':'' ?>">Dashboard</a></li>
            <li><a href="<?= BASE_URL ?>staff/equipment.php"   class="<?= $currentPage==='equipment'   ? 'active':'' ?>">Equipment</a></li>
            <li><a href="<?= BASE_URL ?>staff/my_bookings.php" class="<?= $currentPage==='my_bookings' ? 'active':'' ?>">My Bookings</a></li>
            <li><a href="<?= BASE_URL ?>staff/profile.php"     class="<?= $currentPage==='profile'     ? 'active':'' ?>">My Profile</a></li>
        <?php endif; ?>
    </ul>

    <!-- Right side: Bell + User + Logout -->
    <div class="nav-user">

        <!-- Notification Bell — links to dedicated page -->
        <a href="<?= BASE_URL ?>notifications.php"
           class="notif-bell <?= $currentPage==='notifications' ? 'active' : '' ?>"
           title="<?= $unread > 0 ? "$unread unread notification" . ($unread > 1 ? 's' : '') : 'Notifications' ?>">
            &#128276;
            <?php if ($unread > 0): ?>
                <span class="notif-badge"><?= $unread > 9 ? '9+' : $unread ?></span>
            <?php endif; ?>
        </a>

        <div class="user-avatar"><?= strtoupper(substr($user['full_name'] ?? 'U', 0, 1)) ?></div>
        <div class="user-info">
            <span class="user-name"><?= htmlspecialchars($user['full_name'] ?? '') ?></span>
            <span class="user-role"><?= ucfirst($user['role'] ?? '') ?></span>
        </div>
        <a href="<?= BASE_URL ?>logout.php" class="btn-logout" title="Logout">&#9211;</a>
    </div>
</nav>
<main class="main-content">
