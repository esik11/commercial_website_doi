<?php
require_once __DIR__ . '/../includes/auth_simple.php';
admin_logout();
header('Location: login_simple.php');
exit;
