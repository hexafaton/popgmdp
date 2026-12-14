<?php
if (!is_admin()) {
    echo 'Anda Tidak Berhak Mengakses Halaman Ini';
    return;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) {
    swal_redirect('Gagal!', 'Permintaan hapus tidak valid.', 'error', '?page=paket');
    return;
}

$id_paket = (int)($_POST['id'] ?? 0);

$cek = $koneksi->prepare('SELECT COUNT(*) AS jml FROM tb_pelanggan WHERE paket = ?');
$cek->bind_param('i', $id_paket);
$cek->execute();
$jmlDipakai = (int)($cek->get_result()->fetch_assoc()['jml'] ?? 0);
$cek->close();

if ($jmlDipakai > 0) {
    swal_redirect('Tidak Dapat Dihapus', 'Paket masih digunakan oleh ' . $jmlDipakai . ' pelanggan.', 'warning', '?page=paket');
    return;
}

$stmt = $koneksi->prepare('DELETE FROM tb_paket WHERE id_paket = ?');
$stmt->bind_param('i', $id_paket);
$ok = $stmt->execute();
$stmt->close();

if ($ok) {
    swal_redirect('OKE!', 'Data Berhasil Dihapus!', 'success', '?page=paket');
}
