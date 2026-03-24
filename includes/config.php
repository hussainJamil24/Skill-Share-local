<?php
// Database Configuration File

// Database credentials
define('DB_HOST', 'localhost'); // localhost
define('DB_NAME', 'skillshare_local'); // name of my MySQL databse
define('DB_USER', 'root'); // default MySQL username in XAMPP
define('DB_PASS', ''); // blank by default unless you’ve set a password.

// Create PDO connection
try{
    $pdo = new PDO (
        "mysql:host=". DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
        );
} catch(PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// site wide settings
define('SITE_NAME', 'SkillShare Local');
define('SITE_URL', 'http://localhost/skillshare_local');

// start session if not already started
if(session_status() === PHP_SESSION_NONE) {
    session_start();
}

?>