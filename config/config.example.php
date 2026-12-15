<?php
/**
 * MicroFinance Pro - Example Configuration File
 * Copy this file to config/database.php or update credentials for your environment.
 */

define('APP_NAME', 'MicroFinance Pro');
define('APP_VERSION', '1.0.0');
define('BASE_URL', '/MicroFinance-Pro'); // Change to '' if hosted at domain root (e.g. InfinityFree)

// Database Configuration (XAMPP Defaults)
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'microfinance_pro');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// SMS Gateway Configuration (Optional - Simulation mode used when empty)
define('SMS_API_KEY', '');
define('SMS_SENDER_ID', 'MicroFinPro');
