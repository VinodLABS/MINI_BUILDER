<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$auth->logout();
setFlash('success', 'Logged out successfully');
redirect('login.php');
