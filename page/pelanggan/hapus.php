<?php
if (!is_admin()) {
    echo 'Anda Tidak Berhak Mengakses Halaman Ini';
    return;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) {
    swal_redirect('Gagal!', 'Permintaan hapus tidak valid.', 'error', '?page=pelanggan');
    return;
}

$id_pelanggan = (int)($_POST['id'] ?? 0);

$cek = $koneksi->prepare('SELECT COUNT(*) AS jml FROM tb_tagihan WHERE id_pelanggan = ?');
$cek->bind_param('i', $id_pelanggan);
$cek->execute();
$jmlTagihan = (int)($cek->get_result()->fetch_assoc()['jml'] ?? 0);
$cek->close();

if ($jmlTagihan > 0) {
    swal_redirect('Tidak Dapat Dihapus', 'Pelanggan masih memiliki ' . $jmlTagihan . ' riwayat tagihan.', 'warning', '?page=pelanggan');
    return;
}

$koneksi->begin_transaction();
try {
    $stmtUsr = $koneksi->prepare('DELETE FROM tb_user WHERE id_pelanggan = ?');
    $stmtUsr->bind_param('i', $id_pelanggan);
    $stmtUsr->execute();
    $stmtUsr->close();

    $stmtPel = $koneksi->prepare('DELETE FROM tb_pelanggan WHERE id_pelanggan = ?');
    $stmtPel->bind_param('i', $id_pelanggan);
    $stmtPel->execute();
    $stmtPel->close();

    $koneksi->commit();
    swal_redirect('OKE!', 'Data Berhasil Dihapus!', 'success', '?page=pelanggan');
} catch (Throwable $e) {
    $koneksi->rollback();
    swal_redirect('Gagal', 'Terjadi kesalahan saat menghapus data pelanggan.', 'error', '?page=pelanggan');
}
