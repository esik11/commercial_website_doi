<?php
// Creates the testimonials table if it does not exist yet (safe to call every time).
// The admin page calls this; the public page only reads, so a missing table simply means "no testimonials yet".
function ensure_testimonials_table(PDO $db): void {
  $db->exec("CREATE TABLE IF NOT EXISTS testimonials (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(80) NOT NULL,
    detail VARCHAR(120) NULL,
    quote TEXT NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    display_order INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_active_order (is_active, display_order)
  ) ENGINE=InnoDB");
}
