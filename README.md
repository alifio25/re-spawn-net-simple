# Re-spawn Net

Website warnet (warung internet) gaming dengan fitur booking PC, pencegah booking bentrok, dan event log. Dibuat sebagai tugas kuliah Teknik Informatika, Universitas Muhammadiyah Bengkulu, dengan teknologi yang sederhana: HTML, CSS, PHP, dan MySQL.

## Fitur

**Pengunjung**
- Beranda, daftar harga, fasilitas, dan kontak (dengan peta Google Maps).
- Daftar akun dan login.

**Pelanggan (setelah login)**
- Booking PC: pilih paket, tanggal, jam mulai, dan nomor PC (1 sampai 20).
- Melihat riwayat booking beserta statusnya, dan membatalkan booking yang belum dimulai.
- Menekan **Selesai sekarang** kalau harus pulang sebelum waktu booking habis.

**Admin**
- Kelola pelanggan: cari, reset password, dan hapus akun.
- Melihat semua booking, memfilter berdasarkan tanggal, dan membatalkan booking.
- Mengakhiri booking lebih awal kalau pelanggan pulang sebelum waktunya.
- Melihat event log dengan filter hasil dan aksi.

## Teknologi

| Bagian | Yang dipakai |
| :-- | :-- |
| Tampilan | HTML dan CSS (tanpa framework) |
| Server | PHP 8 |
| Database | MySQL (dikelola lewat phpMyAdmin) |
| Lingkungan lokal | Laragon |

## Cara menjalankan

1. Pasang [Laragon](https://laragon.org), lalu klik **Start All**.
2. Unduh proyek ini (**Code > Download ZIP**, atau `git clone`), lalu taruh di folder `www` milik Laragon, misalnya `D:\laragon\www\respawn-net`. Pastikan `index.php` langsung berada di dalam folder proyek.
3. Buka phpMyAdmin (`http://localhost/phpmyadmin`, user `root`, password kosong), klik **Import**, lalu pilih `database.sql`. File ini membuat database `respawn_net`, semua tabel, dan akun admin. Mengimpor ulang aman dilakukan: data yang sudah ada tidak dihapus.
4. Buka `http://localhost/respawn-net`.

Pengaturan koneksi database dan nomor WhatsApp ada di `includes/config.php`. Pengaturan bawaan sudah cocok dengan Laragon.

## Akun demo

| Peran | Email | Password |
| :-- | :-- | :-- |
| Admin | `admin@respawn.net` | `admin123` |

Akun ini hanya untuk demo di komputer lokal. Pelanggan dibuat lewat halaman **Daftar**.

## Struktur proyek

```
respawn-net/
├── index.php, harga.php, fasilitas.php, kontak.php   halaman publik
├── daftar.php, login.php, logout.php, akun.php       akun pengguna
├── booking.php                                       booking oleh pelanggan
├── admin.php, admin-booking.php, admin-log.php       dashboard admin
├── database.sql                                      skema database dan akun admin
├── css/style.css                                     seluruh gaya tampilan
├── images/                                           gambar fasilitas dan latar poster game
└── includes/
    ├── config.php                                    koneksi database, sesi, dan pencatatan log
    ├── paket.php                                     data paket, harga, jumlah PC, dan aturan jam
    ├── header.php, footer.php, admin-nav.php         bagian halaman yang dipakai bersama
```

## Aturan booking

- Warnet punya **20 PC** dan buka **09.00 sampai 06.00**.
- Booking dipilih per jam mulai dan tidak boleh melewati jam tutup 06.00.
- **Paket malam** (Paket X dan Y) hanya bisa dipesan atau diambil pukul **22.00**.
- Booking maksimal 7 hari ke depan, dan jam yang sudah lewat tidak bisa dipilih.
- Booking yang sudah dimulai tidak bisa dibatalkan oleh pelanggan.

Harga, durasi paket, jumlah PC, dan jam buka diatur di satu tempat: `includes/paket.php`.

## Basis data

| Tabel | Fungsi |
| :-- | :-- |
| `users` | Akun pelanggan dan admin. Password disimpan dalam bentuk hash. |
| `booking` | Satu baris per booking: pelanggan, PC, paket, harga, waktu mulai dan selesai, status. |
| `booking_slot` | Satu baris per jam yang dipakai sebuah booking. Dipakai untuk mencegah bentrok. |
| `booking_selesai_awal` | Catatan booking yang diakhiri sebelum waktunya: pemakaian, sisa waktu, dan nilai sisa. |
| `event_log` | Catatan kejadian penting di sistem. |

## Penanganan booking bentrok

Bagaimana kalau dua orang memesan PC dan jam yang sama pada saat bersamaan?

1. Setiap booking dipecah menjadi baris per jam di tabel `booking_slot`.
2. Tabel itu punya aturan `UNIQUE (pc, jam)`, jadi **database sendiri menolak** dua baris dengan PC dan jam yang sama, termasuk kalau kedua permintaan masuk hampir bersamaan.
3. Seluruh booking disimpan dalam **satu transaksi**. Kalau satu jam saja bentrok, seluruh booking dibatalkan (rollback), sehingga tidak ada booking yang tersimpan setengah.
4. Pemesan pertama berhasil, pemesan kedua mendapat pesan penolakan, dan keduanya tercatat di event log.

## Pelanggan pulang sebelum waktunya

Contoh: booking 1 jam, tetapi pelanggan selesai di menit ke-20 karena ada urusan mendesak.

1. Pelanggan menekan **Selesai sekarang** pada booking yang sedang berlangsung di halaman **Booking**. Admin juga bisa melakukannya lewat **Akun > Booking** dengan tombol **Akhiri lebih awal**.
2. Sistem menghitung pemakaian sebenarnya (misalnya 20 menit), sisa waktu (40 menit), dan nilai sisa secara proporsional dari harga paket.
3. **Kebijakan: sisa waktu hangus.** Tidak ada pengembalian uang atau saldo. Nilai sisa dihitung hanya sebagai catatan.
4. Jam penuh berikutnya yang belum terpakai (untuk paket multi-jam) dilepas, sehingga PC bisa dipesan orang lain.
5. Semuanya disimpan di tabel `booking_selesai_awal` dan dicatat di event log: siapa yang mengakhiri (pelanggan atau admin), pemakaian, sisa, dan keputusannya. Admin dan pelanggan sama-sama melihat keterangannya di tabel booking, jadi admin tetap bisa memeriksa.

Satu booking hanya bisa diakhiri sekali, dan booking yang sudah diakhiri lebih awal tidak bisa dibatalkan lagi.

## Event log

Event log mencatat siapa melakukan apa, kapan, dan hasilnya. Berbeda dengan tabel biasa yang menyimpan keadaan saat ini, log menyimpan **sejarah kejadian**: booking yang dibatalkan hilang dari daftar slot, tetapi catatannya tetap ada.

**Kolom:** waktu, user_id, pelaku (email), aksi, detail, hasil (`berhasil`, `ditolak`, atau `gagal`), dan alamat IP.

**Kejadian yang dicatat:** daftar akun, login, login gagal, logout, booking (berhasil, ditolak karena aturan atau bentrok, dan gagal), pembatalan booking oleh pelanggan maupun admin, booking yang diakhiri lebih awal, reset password, dan hapus akun.

**Rancangan:**
- Password tidak pernah dicatat. Login gagal hanya mencatat email yang diketik.
- Pelaku disimpan sebagai teks email, sehingga catatan tetap terbaca setelah akunnya dihapus.
- Pencatatan dilakukan di luar transaksi booking, supaya penolakan akibat bentrok tetap tersimpan walaupun transaksinya dibatalkan.
- Kalau pencatatan gagal, website tetap berjalan agar pelanggan tidak ikut terganggu.
- Hanya admin yang bisa melihat log, dan tidak ada fitur untuk mengubah atau menghapusnya dari website.

## Keamanan

- Password di-hash dengan `password_hash`.
- Semua query memakai prepared statement.
- Aksi yang mengubah data (booking, batal, hapus akun, reset password) dilindungi token CSRF.
- Halaman admin hanya bisa dibuka oleh akun berperan admin.

## Keterbatasan

- Event log belum tahan manipulasi jika seseorang mengakses database langsung.
- Tampilan log dibatasi 200 kejadian terbaru, tanpa halaman berikutnya, ekspor, atau penghapusan data lama.
- Belum ada fitur ganti password dan lupa password. Admin dapat mereset password pelanggan dari dashboard.
- Pembayaran dilakukan di warnet, tidak ada pembayaran online.
