<?php
session_start();
session_destroy();
header('Location: /loantrack/login.php');
exit;
