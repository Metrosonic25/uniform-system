-- database/schema.sql (v6)
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) UNIQUE NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','staff') NOT NULL DEFAULT 'staff',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE IF NOT EXISTS settings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  site_name VARCHAR(200) NOT NULL,
  logo_path VARCHAR(255) NOT NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE IF NOT EXISTS cadets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(120),
  phone VARCHAR(40),
  rank VARCHAR(80),
  head VARCHAR(40),
  cbw VARCHAR(40),
  chest VARCHAR(40),
  waist VARCHAR(40),
  inseam VARCHAR(40),
  shoe_size VARCHAR(40),
  profile_image VARCHAR(255),
  notes TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE IF NOT EXISTS items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  size VARCHAR(60),
  stock_qty INT NOT NULL DEFAULT 0,
  barcode_value VARCHAR(80),
  barcode_image VARCHAR(255),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE IF NOT EXISTS issues (
  id INT AUTO_INCREMENT PRIMARY KEY,
  cadet_id INT NOT NULL,
  item_id INT NOT NULL,
  qty INT NOT NULL,
  issued_at DATETIME NOT NULL,
  returned_at DATETIME NULL,
  CONSTRAINT fk_issue_cadet FOREIGN KEY (cadet_id) REFERENCES cadets(id) ON DELETE CASCADE,
  CONSTRAINT fk_issue_item  FOREIGN KEY (item_id)  REFERENCES items(id)  ON DELETE CASCADE
);
CREATE TABLE IF NOT EXISTS requests (
  id INT AUTO_INCREMENT PRIMARY KEY,
  cadet_id INT NOT NULL,
  item_name VARCHAR(120) NOT NULL,
  size VARCHAR(60),
  qty INT NOT NULL DEFAULT 1,
  status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  attachment_path VARCHAR(255) NULL,
  notes TEXT NULL,
  CONSTRAINT fk_request_cadet FOREIGN KEY (cadet_id) REFERENCES cadets(id) ON DELETE CASCADE
);

-- Default settings row (AAFC defaults)
INSERT INTO settings (site_name, logo_path) VALUES ('AAFC Uniform System', '/AAFC_Uniform_System_v6/public/assets/aafc_logo.png');

-- Default users (passwords: admin123 / staff123)
INSERT INTO users (username, password_hash, role) VALUES
('admin', '$2y$10$Xk1i2tB8G7f8m7q2xk8/Se4qjM6G1yZ3X2kILe6JjJ9H3q2s0x9pS', 'admin'),
('staff', '$2y$10$0Kc8vA8B9f9F8nY5c4NiuO6t8k0k1s8oYfo4fX9s0kZ0iUQm8QkMu', 'staff');
