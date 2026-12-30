<?php
// Mengakhiri booking yang sedang berlangsung sebelum waktunya. Dipakai admin dan pelanggan.
// Kebijakan: sisa waktu hangus (tidak dikembalikan), hanya dicatat di tabel dan event log.
// $pemilikId diisi kalau yang mengakhiri adalah pelanggan, supaya hanya booking miliknya yang bisa diakhiri.
// Mengembalikan [pesan_galat, pesan_sukses].
function akhiri_lebih_awal($db, $id, $aktor, $pemilikId = null) {
  $sql = "SELECT b.id,b.pc,b.paket,b.harga,b.mulai,b.selesai,u.nama FROM booking b JOIN users u ON u.id = b.user_id WHERE b.id = ? AND b.status = 'aktif' AND NOT EXISTS (SELECT 1 FROM booking_selesai_awal s WHERE s.booking_id = b.id)";
  if ($pemilikId === null) {
    $q = $db->prepare($sql);
    $q->bind_param('i', $id);
  } else {
    $q = $db->prepare($sql . ' AND b.user_id = ?');
    $q->bind_param('ii', $id, $pemilikId);
  }
  $q->execute();
  $b = $q->get_result()->fetch_assoc();
  if (!$b) return ['Booking tidak ditemukan, sudah dibatalkan, atau sudah diakhiri.', ''];

  $sekarang = time();
  if ($sekarang < strtotime($b['mulai'])) return ['Booking ini belum dimulai. Gunakan tombol Batalkan.', ''];
  if ($sekarang >= strtotime($b['selesai'])) return ['Waktu booking ini sudah habis.', ''];

  $h = hitung_sisa($b['mulai'], $b['selesai'], (int)$b['harga'], $sekarang);
  $selesaiAktual = date('Y-m-d H:i:s', $sekarang);
  $kebijakan = 'hangus';
  // jam penuh berikutnya yang belum terpakai dilepas supaya PC bisa dipesan orang lain
  $jamBerikutnya = date('Y-m-d H:00:00', strtotime(date('Y-m-d H:00:00', $sekarang)) + 3600);
  $ringkas = 'PC ' . $b['pc'] . ', ' . nama_paket($b['paket']);
  $pelaku = $pemilikId === null ? 'Admin' : 'Pelanggan';

  $db->begin_transaction();
  try {
    $i = $db->prepare('INSERT INTO booking_selesai_awal (booking_id,selesai_aktual,menit_pakai,menit_sisa,nilai_sisa,kebijakan,admin,dicatat) VALUES (?,?,?,?,?,?,?,?)');
    $i->bind_param('isiiisss', $id, $selesaiAktual, $h['pakai'], $h['sisa'], $h['nilai'], $kebijakan, $aktor, $selesaiAktual);
    $i->execute();
    $d = $db->prepare('DELETE FROM booking_slot WHERE booking_id = ? AND jam >= ?');
    $d->bind_param('is', $id, $jamBerikutnya); $d->execute();
    $dilepas = $d->affected_rows;
    $db->commit();
  } catch (mysqli_sql_exception $ex) {
    $db->rollback();
    return ['Booking ini sudah diakhiri sebelumnya.', ''];
  }

  $ket = 'dipakai ' . $h['pakai'] . ' menit dari ' . $h['total'] . ', sisa ' . $h['sisa'] . ' menit senilai ' . rupiah($h['nilai']) . ' hangus (tidak dikembalikan)';
  $pesan = 'Booking diakhiri lebih awal: ' . $ringkas . ($pemilikId === null ? ', milik ' . $b['nama'] : '') . ', ' . $ket . '.'
         . ($dilepas > 0 ? ' ' . $dilepas . ' jam berikutnya dibuka untuk booking lain.' : '');
  catat('booking_selesai_awal', $pelaku . ' mengakhiri booking #' . $id . ' lebih awal: ' . $ringkas . ', milik ' . $b['nama'] . ', ' . $ket);
  return ['', $pesan];
}
