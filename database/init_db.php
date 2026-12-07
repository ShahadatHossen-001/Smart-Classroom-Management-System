<?php
/**
 * Idempotent Cloud & Local Database Initializer
 * Smart Classroom and Schedule Management System (SCSMS)
 *
 * Safe to run on every container boot:
 * - Only initializes schema & seed data if the `users` table does not exist yet.
 * - Never drops existing data unless $forceReset is explicitly true.
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

/**
 * Connect to target database, creating it first if allowed and missing.
 */
function connectOrCreateTargetDatabase(): PDO {
    $options = getDBPDOOptions(false);
    $dsnWithDb = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;

    try {
        return new PDO($dsnWithDb, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        if ($e->getCode() === 1049 || strpos($e->getMessage(), 'Unknown database') !== false) {
            $dsnServer = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";charset=" . DB_CHARSET;
            $pdoServer = new PDO($dsnServer, DB_USER, DB_PASS, $options);
            $safeDbName = str_replace('`', '', DB_NAME);
            $pdoServer->exec("CREATE DATABASE IF NOT EXISTS `{$safeDbName}` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            return new PDO($dsnWithDb, DB_USER, DB_PASS, $options);
        }
        throw $e;
    }
}

/**
 * Checks if the `users` table already exists in DB_NAME.
 */
function isDatabaseInitialized(PDO $pdo): bool {
    $stmt = $pdo->query("SHOW TABLES LIKE 'users'");
    return (bool)$stmt->fetchColumn();
}

/**
 * Executes scsms_db.sql against the active database connection without
 * hardcoded CREATE DATABASE / USE statements so it works on any cloud DB name.
 */
function runDatabaseSchemaAndSeed(PDO $pdo): void {
    $sqlFile = __DIR__ . '/scsms_db.sql';
    if (!file_exists($sqlFile)) {
        throw new Exception("SQL script file not found at " . $sqlFile);
    }

    $sql = file_get_contents($sqlFile);

    // Strip hardcoded database creation/selection so managed DBs (defaultdb, test, etc.) work cleanly
    $sql = preg_replace('/^\s*CREATE\s+DATABASE\b.*?;\s*$/im', '', $sql);
    $sql = preg_replace('/^\s*USE\s+`?scsms_db`?\s*;\s*$/im', '', $sql);

    // Split into individual SQL statements safely for strict PDO drivers
    $statements = array_filter(array_map('trim', preg_split('/;\s*(?:\r?\n|$)/', $sql)));
    foreach ($statements as $statement) {
        // Skip comment-only chunks
        $clean = trim(preg_replace('/^--.*$/m', '', $statement));
        if ($clean !== '') {
            $pdo->exec($clean);
        }
    }

    // Ensure all seeded users have a valid bcrypt hash for 'password123'
    $realHash = password_hash('password123', PASSWORD_BCRYPT);
    $pdo->prepare("UPDATE users SET password = ?")->execute([$realHash]);
}

// Execute automatically only when invoked directly via CLI (e.g., Docker entrypoint)
if (php_sapi_name() === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $autoInit = strtolower((string)(getenv('AUTO_INIT_DB') ?: ''));
    if (!in_array($autoInit, ['1', 'true', 'yes', 'on'], true)) {
        exit(0);
    }

    if (empty(DB_HOST) || DB_HOST === 'localhost') {
        echo "[SCSMS init_db] Skipping cloud auto-init (DB_HOST is localhost).\n";
        exit(0);
    }

    try {
        echo "[SCSMS init_db] Checking database '" . DB_NAME . "' on " . DB_HOST . ":" . DB_PORT . "...\n";
        $pdo = connectOrCreateTargetDatabase();
        if (isDatabaseInitialized($pdo)) {
            echo "[SCSMS init_db] Database already initialized. Preserving existing data.\n";
        } else {
            echo "[SCSMS init_db] Empty database detected. Importing schema and real BAU data...\n";
            runDatabaseSchemaAndSeed($pdo);
            echo "[SCSMS init_db] Initialization completed successfully.\n";
        }
    } catch (Throwable $e) {
        // Do not block Apache startup if DB credentials are still being configured in Render
        fwrite(STDERR, "[SCSMS init_db] Warning: " . $e->getMessage() . "\n");
    }
    exit(0);
}
