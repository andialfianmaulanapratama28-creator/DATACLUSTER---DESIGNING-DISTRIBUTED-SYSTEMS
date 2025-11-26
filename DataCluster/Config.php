<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'datacluster_system');

// Node paths
define('NODE1_PATH', __DIR__ . '/node1/storage/');
define('NODE2_PATH', __DIR__ . '/node2/storage/');
define('NODE3_PATH', __DIR__ . '/node3/storage/');

// Create connection (MySQLi)
function getDBConnection() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    return $conn;
}
function getPDOConnection() {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_PERSISTENT         => false
        ]);
        return $pdo;

    } catch (PDOException $e) {
        die("PDO Connection failed: " . $e->getMessage());
    }
}

// Create node directories if not exist
function initializeNodes() {
    $paths = [NODE1_PATH, NODE2_PATH, NODE3_PATH];
    foreach ($paths as $path) {
        if (!is_dir($path)) {
            mkdir($path, 0777, true);
        }
    }
}

initializeNodes();
?>
