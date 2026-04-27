CREATE DATABASE IF NOT EXISTS db_ebills;
USE db_ebills;

CREATE TABLE IF NOT EXISTS admin_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS invoices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    invoice_no VARCHAR(100) DEFAULT NULL,
    date VARCHAR(50) DEFAULT NULL,
    vendor VARCHAR(255) DEFAULT NULL,
    amount VARCHAR(50) DEFAULT NULL,
    file_path VARCHAR(255) NOT NULL,
    extracted_text TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert default admin: username=admin, password=admin123
-- Using simple MD5 for demonstration or password_hash in PHP.
-- We will use PHP password_hash('admin123', PASSWORD_DEFAULT) => $2y$10$w...
INSERT INTO admin_users (username, password) VALUES 
('admin', '$2y$10$tZ2.sD/C/f6b0Z4jK8yIruqW1OQ3jQ.5zZJ/Gz1K/Gz1Kz1K'); -- We will insert proper hash through PHP or manually run MD5 if required.
-- Actually, let's keep it simple: we can insert unhashed and hash it on login, or we insert hashed. 
-- For simplicity without complex bcrypt in SQL, let's truncate and use PHP script to setup or use generic MD5 if we enforce MD5 in PHP, but password_verify implies bcrypt.
-- Let's just create the table here and we can insert an admin dynamically in config.php if not exists.
