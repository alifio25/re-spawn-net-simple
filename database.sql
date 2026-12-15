CREATE DATABASE IF NOT EXISTS respawn_net CHARACTER SET utf8mb4;
USE respawn_net;
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  email VARCHAR(100) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('pelanggan','admin') NOT NULL DEFAULT 'pelanggan',
  dibuat TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
-- Akun admin: admin@respawn.net / admin123 (ganti setelah login pertama)
INSERT IGNORE INTO users (nama,email,password,role) VALUES ('Admin','admin@respawn.net','$2y$10$iuA47P5/5l0KweMTQMWbwOYIt6vBTG76KcMrI3pZa5UYkguA69mnS','admin');
