<?php
session_start();
if (isset($_SESSION['user_id'])) {
    header('Location: /loantrack/' . ($_SESSION['role'] === 'admin' ? 'admin/dashboard.php' : 'staff/dashboard.php'));
} else {
    header('Location: /loantrack/login.php');
}
exit;
