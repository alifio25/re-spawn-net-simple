# Re-spawn Net (versi simpel)
Stack: HTML + CSS + PHP + MySQL (Laragon).

## Cara jalankan
1. Salin folder `respawn-net` ke folder `www` milik Laragon (contoh: `D:\laragon\www\`)
2. Start Laragon, buka phpMyAdmin, tab Import, pilih `database.sql` (kalau sudah pernah import, import ulang aman: data lama tidak hilang)
3. Buka http://localhost/respawn-net

## Akun admin
admin@respawn.net / admin123

## Booking dan event log
- Pelanggan booking lewat website: pilih paket, tanggal, jam mulai, dan nomor PC (20 PC). Harga, jumlah PC, dan jam buka diatur di `includes/paket.php`.
- Booking bentrok (PC dan jam yang sama) ditolak otomatis oleh database lewat aturan UNIQUE pada tabel `booking_slot`. Satu booking disimpan dalam satu transaksi, jadi kalau satu jam saja bentrok, seluruh booking dibatalkan.
- Event log (tabel `event_log`) mencatat daftar, login, logout, booking (berhasil dan ditolak), pembatalan, reset password, dan hapus akun. Admin melihatnya di halaman Event log.
