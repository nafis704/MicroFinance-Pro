<?php
/**
 * MicroFinance Pro - Database Connection & App Constants
 */

if (!defined('APP_NAME')) {
    define('APP_NAME', 'MicroFinance Pro');
}
if (!defined('APP_VERSION')) {
    define('APP_VERSION', '1.0.0');
}

// Auto-detect base path for XAMPP subfolder or root domain deployment
if (!defined('BASE_URL')) {
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $base = '';
    foreach (['/admin/', '/officer/', '/api/'] as $segment) {
        $pos = strpos($scriptName, $segment);
        if ($pos !== false) {
            $base = substr($scriptName, 0, $pos);
            break;
        }
    }
    if ($base === '' && $scriptName !== '') {
        $dir = rtrim(dirname($scriptName), '/');
        $base = ($dir === '.' || $dir === '/') ? '' : $dir;
    }
    define('BASE_URL', $base);
}

define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_NAME', getenv('DB_NAME') ?: 'microfinance_pro');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
define('DB_CHARSET', 'utf8mb4');

/**
 * Returns a singleton PDO instance.
 */
function getDB(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=%s',
            DB_HOST,
            DB_NAME,
            DB_CHARSET
        );
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            error_log('Database connection failed: ' . $e->getMessage());
            http_response_code(500);
            die('Database connection error. Please check your configuration.');
        }
    }
    return $pdo;
}
