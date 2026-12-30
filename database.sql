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


-- ===== Booking dan event log =====
-- Satu booking dipecah jadi baris per jam di booking_slot.
-- Aturan UNIQUE (pc, jam) membuat database sendiri menolak dua booking di PC dan jam yang sama.
CREATE TABLE IF NOT EXISTS booking (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  pc TINYINT UNSIGNED NOT NULL,
  paket VARCHAR(20) NOT NULL,
  harga INT NOT NULL,
  mulai DATETIME NOT NULL,
  selesai DATETIME NOT NULL,
  status ENUM('aktif','batal') NOT NULL DEFAULT 'aktif',
  dibuat TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS booking_slot (
  id INT AUTO_INCREMENT PRIMARY KEY,
  booking_id INT NOT NULL,
  pc TINYINT UNSIGNED NOT NULL,
  jam DATETIME NOT NULL,
  UNIQUE KEY unik_pc_jam (pc, jam),
  FOREIGN KEY (booking_id) REFERENCES booking(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS event_log (
  id INT AUTO_INCREMENT PRIMARY KEY,
  waktu DATETIME NOT NULL,
  user_id INT NULL,
  aktor VARCHAR(100) NOT NULL,
  aksi VARCHAR(30) NOT NULL,
  detail VARCHAR(255) NOT NULL DEFAULT '',
  hasil ENUM('berhasil','ditolak','gagal') NOT NULL,
  ip VARCHAR(45) NOT NULL DEFAULT '',
  INDEX (waktu),
  INDEX (aksi)
) ENGINE=InnoDB;


-- ===== Booking yang diakhiri lebih awal =====
-- Satu baris per booking yang diakhiri sebelum waktunya. Sisa waktu hangus (tidak dikembalikan), hanya dicatat.
CREATE TABLE IF NOT EXISTS booking_selesai_awal (
  booking_id INT PRIMARY KEY,
  selesai_aktual DATETIME NOT NULL,
  menit_pakai INT NOT NULL,
  menit_sisa INT NOT NULL,
  nilai_sisa INT NOT NULL,
  kebijakan VARCHAR(20) NOT NULL DEFAULT 'hangus',
  admin VARCHAR(100) NOT NULL,
  dicatat DATETIME NOT NULL,
  FOREIGN KEY (booking_id) REFERENCES booking(id) ON DELETE CASCADE
) ENGINE=InnoDB;
