<?php
// Satu sumber data paket dan aturan jam. Dipakai halaman harga dan booking.
// Ubah harga atau jumlah PC cukup di file ini.
const JUMLAH_PC = 20;
const JAM_BUKA = 9;    // buka pukul 09.00
const JAM_TUTUP = 6;   // tutup pukul 06.00 (dini hari)
const JAM_MALAM = 22;  // paket malam hanya bisa mulai pukul 22.00
const MAKS_HARI = 7;   // booking maksimal 7 hari ke depan

const PAKET = [
  'reguler' => ['nama' => 'Reguler', 'harga' => 8000,  'jam' => 1, 'malam' => false],
  'a'       => ['nama' => 'Paket A', 'harga' => 23000, 'jam' => 3, 'malam' => false],
  'b'       => ['nama' => 'Paket B', 'harga' => 35000, 'jam' => 5, 'malam' => false],
  'c'       => ['nama' => 'Paket C', 'harga' => 50000, 'jam' => 7, 'malam' => false],
  'x'       => ['nama' => 'Paket X', 'harga' => 17000, 'jam' => 3, 'malam' => true],
  'y'       => ['nama' => 'Paket Y', 'harga' => 26000, 'jam' => 5, 'malam' => true],
];

function rupiah($angka) { return 'Rp ' . number_format($angka, 0, ',', '.'); }
function waktu_tampil($s) { return date('d/m/Y H.i', strtotime($s)); }
function nama_paket($kunci) { $semua = PAKET; return $semua[$kunci]['nama'] ?? $kunci; }

// jam buka: 09.00 sampai 23.59, lalu 00.00 sampai 05.59
function jam_buka($h) { return $h >= JAM_BUKA || $h < JAM_TUTUP; }
function daftar_jam() {
  $j = [];
  for ($h = JAM_BUKA; $h <= 23; $h++) $j[] = $h;
  for ($h = 0; $h < JAM_TUTUP; $h++) $j[] = $h;
  return $j;
}
function label_jam($h) { return sprintf('%02d.00', $h) . ($h === 0 ? ' (tengah malam)' : ''); }

// Memecah satu booking menjadi daftar jam (slot per jam) yang akan dipakai.
// Mengembalikan [pesan_galat, daftar_slot]. Kalau pesan_galat null, booking boleh diproses.
function hitung_slot($kunci, $tanggal, $jamMulai, $sekarang) {
  $semua = PAKET;
  if (!isset($semua[$kunci])) return ['Paket tidak dikenal.', []];
  $p = $semua[$kunci];
  if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $tanggal, $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1])) {
    return ['Tanggal tidak valid.', []];
  }
  if (!preg_match('/^\d{1,2}$/', (string)$jamMulai) || (int)$jamMulai > 23) return ['Jam mulai tidak valid.', []];
  $jamMulai = (int)$jamMulai;
  if (!jam_buka($jamMulai)) return ['Warnet tutup pada jam itu (buka 09.00 - 06.00).', []];
  if ($p['malam'] && $jamMulai !== JAM_MALAM) return ['Paket malam hanya bisa dipesan atau diambil pada pukul 22.00.', []];
  if ($tanggal > date('Y-m-d', strtotime('+' . MAKS_HARI . ' days', $sekarang))) {
    return ['Booking maksimal ' . MAKS_HARI . ' hari ke depan.', []];
  }
  $mulaiTs = strtotime(sprintf('%s %02d:00:00', $tanggal, $jamMulai));
  if ($mulaiTs < strtotime(date('Y-m-d H:00:00', $sekarang))) return ['Waktu mulai sudah lewat. Pilih jam yang masih ke depan.', []];
  $slot = [];
  for ($i = 0; $i < $p['jam']; $i++) {
    $ts = $mulaiTs + $i * 3600;
    if (!jam_buka((int)date('G', $ts))) {
      return ['Paket ini melewati jam tutup (06.00). Pilih jam mulai lebih awal atau paket yang lebih pendek.', []];
    }
    $slot[] = date('Y-m-d H:00:00', $ts);
  }
  return [null, $slot];
}

// Menghitung pemakaian dan sisa waktu booking yang diakhiri lebih awal.
// Nilai sisa dihitung proporsional dari harga paket (hanya untuk catatan, sisa waktu hangus).
function hitung_sisa($mulai, $selesai, $harga, $sekarang) {
  $m = strtotime($mulai); $s = strtotime($selesai);
  $total = max(1, (int)round(($s - $m) / 60));
  $pakai = max(0, min($total, (int)floor(($sekarang - $m) / 60)));
  $sisa = $total - $pakai;
  return ['total' => $total, 'pakai' => $pakai, 'sisa' => $sisa, 'nilai' => (int)round($harga * $sisa / $total)];
}

// [teks, kelas warna] untuk status sebuah booking
function label_status($status, $mulai, $selesai, $sekarang = null, $awal = false) {
  $sekarang = $sekarang ?? time();
  if ($status === 'batal') return ['dibatalkan', 'batal'];
  if ($awal) return ['selesai lebih awal', 'ditolak'];
  if (strtotime($selesai) <= $sekarang) return ['selesai', 'batal'];
  if (strtotime($mulai) <= $sekarang) return ['berlangsung', 'berhasil'];
  return ['terjadwal', 'berhasil'];
}
