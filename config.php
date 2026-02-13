<?php
/**
 * Database Configuration
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'mini_builder');
define('DB_USER', 'root');
define('DB_PASS', 'wersdf@12345');

// Site Configuration
define('SITE_URL', 'http://localhost/mini_builder');
define('SITE_NAME', 'Mini Website Builder');

// Error Reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

// Timezone
date_default_timezone_set('UTC');
