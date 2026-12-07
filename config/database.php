<?php
/**
 * Database Connection using PDO
 * Smart Classroom and Schedule Management System (SCSMS)
 * Supports local XAMPP defaults and cloud environment variables (Render / Aiven / TiDB / Railway).
 */

require_once __DIR__ . '/config.php';

// Parse DATABASE_URL / MYSQL_URL if provided (e.g., mysql://user:pass@host:port/dbname)
$_dbUrl = getenv('DATABASE_URL') ?: getenv('MYSQL_URL') ?: '';
$_parsedDb = $_dbUrl ? parse_url($_dbUrl) : [];

define('DB_HOST', getenv('DB_HOST') ?: ($_parsedDb['host'] ?? 'localhost'));
define('DB_PORT', getenv('DB_PORT') ?: (isset($_parsedDb['port']) ? (string)$_parsedDb['port'] : '3306'));
define('DB_USER', getenv('DB_USER') ?: (isset($_parsedDb['user']) ? urldecode($_parsedDb['user']) : 'root'));
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : (isset($_parsedDb['pass']) ? urldecode($_parsedDb['pass']) : ''));
define('DB_NAME', getenv('DB_NAME') ?: (isset($_parsedDb['path']) ? ltrim($_parsedDb['path'], '/') : 'scsms_db'));
define('DB_CHARSET', getenv('DB_CHARSET') ?: 'utf8mb4');

// SSL/TLS toggle for managed cloud MySQL databases (e.g., Aiven, TiDB Cloud)
$_dbSslRaw = strtolower((string)(getenv('DB_SSL') ?: ''));
define('DB_SSL', in_array($_dbSslRaw, ['1', 'true', 'required', 'on', 'yes'], true) || stripos($_dbUrl, 'ssl-mode=REQUIRED') !== false);
define('DB_SSL_CA', getenv('DB_SSL_CA') ?: '');

/**
 * Returns PDO options including optional MySQL TLS/SSL settings.
 */
function getDBPDOOptions(bool $includeDefaults = true): array {
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ];

    if ($includeDefaults) {
        $options[PDO::ATTR_DEFAULT_FETCH_MODE] = PDO::FETCH_ASSOC;
        $options[PDO::ATTR_EMULATE_PREPARES]   = false;
    }

    if (DB_SSL) {
        $caValue = DB_SSL_CA;
        if (!empty($caValue) && strpos($caValue, '-----BEGIN') !== false) {
            $tmpCa = rtrim(sys_get_temp_dir(), '/\\') . '/scsms_mysql_ca.pem';
            if (!file_exists($tmpCa)) {
                @file_put_contents($tmpCa, $caValue);
            }
            $caValue = $tmpCa;
        }

        if (!empty($caValue) && file_exists($caValue)) {
            $options[PDO::MYSQL_ATTR_SSL_CA] = $caValue;
        } elseif (file_exists('/etc/ssl/certs/ca-certificates.crt')) {
            $options[PDO::MYSQL_ATTR_SSL_CA] = '/etc/ssl/certs/ca-certificates.crt';
        }
        $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
    }

    return $options;
}

function getDBConnection() {
    static $pdo = null;

    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = getDBPDOOptions(true);

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Check if database doesn't exist error (error code 1049)
            if ($e->getCode() === 1049 || strpos($e->getMessage(), 'Unknown database') !== false) {
                if (php_sapi_name() !== 'cli' && basename($_SERVER['PHP_SELF']) !== 'setup.php' && APP_ENV !== 'production') {
                    $setupUrl = BASE_URL . 'database/setup.php';
                    die("
                    <div style='font-family:Segoe UI, sans-serif; max-width:600px; margin:50px auto; padding:30px; background:#fff; border:1px solid #e2e8f0; border-radius:12px; box-shadow:0 10px 25px rgba(0,0,0,0.05); text-align:center;'>
                        <h2 style='color:#e53e3e; margin-bottom:10px;'>Database Not Found</h2>
                        <p style='color:#4a5568; line-height:1.6;'>Database <strong>" . htmlspecialchars(DB_NAME) . "</strong> has not been created yet.</p>
                        <a href='{$setupUrl}' style='display:inline-block; margin-top:20px; padding:12px 25px; background:#4f46e5; color:#fff; text-decoration:none; border-radius:8px; font-weight:600;'>Run One-Click Database Setup</a>
                    </div>
                    ");
                }
            }
            error_log("SCSMS DB Connection Error: " . $e->getMessage());
            $displayMsg = (APP_ENV === 'production')
                ? 'Unable to connect to the database. Please check server environment variables (DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS).'
                : htmlspecialchars($e->getMessage());
            die("<div style='font-family:Segoe UI, sans-serif; padding:20px; color:#c53030; background:#fff5f5; border:1px solid #feb2b2; border-radius:8px;'><strong>Database Connection Error:</strong> " . $displayMsg . "</div>");
        }
    }

    return $pdo;
}
