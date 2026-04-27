<?php
session_start();

$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'db_ebills';

try {
    $pdo = new PDO("mysql:host=$db_host", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create DB if not exists
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$db_name`");
    $pdo->exec("USE `$db_name`");

    // Initialize tables
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS admin_users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) NOT NULL,
            password VARCHAR(255) NOT NULL,
            remember_token VARCHAR(255) DEFAULT NULL,
            failed_attempts INT DEFAULT 0,
            lockout_time TIMESTAMP NULL DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        );
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS invoices (
            id INT AUTO_INCREMENT PRIMARY KEY,
            invoice_no VARCHAR(100) DEFAULT NULL,
            date VARCHAR(50) DEFAULT NULL,
            vendor VARCHAR(255) DEFAULT NULL,
            amount VARCHAR(50) DEFAULT NULL,
            file_path VARCHAR(255) NOT NULL,
            extracted_text TEXT DEFAULT NULL,
            status VARCHAR(50) DEFAULT 'Pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        );
    ");

    // Add status column to existing table if it doesn't exist
    try {
        $pdo->exec("ALTER TABLE invoices ADD COLUMN status VARCHAR(50) DEFAULT 'Pending'");
    } catch(PDOException $e) {
        // Column might already exist, ignore error
    }

    try {
        $pdo->exec("ALTER TABLE admin_users ADD COLUMN remember_token VARCHAR(255) DEFAULT NULL");
        $pdo->exec("ALTER TABLE admin_users ADD COLUMN failed_attempts INT DEFAULT 0");
        $pdo->exec("ALTER TABLE admin_users ADD COLUMN lockout_time TIMESTAMP NULL DEFAULT NULL");
    } catch(PDOException $e) {
        // Columns might already exist, ignore error
    }

    // Insert default admin if table is empty
    $stmt = $pdo->query("SELECT COUNT(*) FROM admin_users");
    if ($stmt->fetchColumn() == 0) {
        $hash = password_hash('admin123', PASSWORD_DEFAULT);
        $insert = $pdo->prepare("INSERT INTO admin_users (username, password) VALUES ('admin', ?)");
        $insert->execute([$hash]);
    }

} catch(PDOException $e) {
    die("Database Connection failed: " . $e->getMessage());
}

// Auto-login via Remember Me cookie
if (!isset($_SESSION['admin_id']) && isset($_COOKIE['remember_token'])) {
    $token = $_COOKIE['remember_token'];
    $stmt = $pdo->prepare("SELECT * FROM admin_users WHERE remember_token = ?");
    $stmt->execute([$token]);
    $user = $stmt->fetch();
    if ($user) {
        $_SESSION['admin_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
    }
}

?>
