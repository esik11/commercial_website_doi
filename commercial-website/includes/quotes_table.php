<?php
// Creates the quote_requests table if it does not exist yet (safe to call every time).
function ensure_quote_table(PDO $db): void {
  $db->exec("CREATE TABLE IF NOT EXISTS quote_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(120) NULL,
    phone VARCHAR(30) NOT NULL,
    build_type VARCHAR(50) NULL,
    budget VARCHAR(50) NULL,
    message TEXT NULL,
    bundle_id INT NULL,
    bundle_name VARCHAR(100) NULL,
    status ENUM('New','Contacted','Quoted','Converted','Closed') NOT NULL DEFAULT 'New',
    ip VARCHAR(45) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_status (status),
    INDEX idx_created (created_at)
  ) ENGINE=InnoDB");
}
