<?php
$CONFIG = require __DIR__ . '/config.php';

$host = $CONFIG['db']['host'];
$port = $CONFIG['db']['port'];
$dbname = $CONFIG['db']['name'];
$username = $CONFIG['db']['user'];
$password = $CONFIG['db']['password'];

try {
    $pdo = new PDO(
        "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]
    );

} catch (PDOException $e) {
    error_log("Database connection failed: " . $e->getMessage());
    http_response_code(500);
    die("Database connection unavailable.");
}

require_once __DIR__ . '/auth.php';

if (empty($AUTH_PUBLIC)) {
    requireLogin();
}
?>
