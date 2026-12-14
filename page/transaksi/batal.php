<?php
if (!has_role(['admin', 'kasir'])) {
    echo 'Anda Tidak Berhak Mengakses Halaman Ini';
    return;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) {
    swal_redirect('Gagal!', 'Permintaan pembatalan tidak valid.', 'error', '?page=transaksi');
    return;
}

$id_tagihan = (int)($_POST['id'] ?? 0);

$koneksi->begin_transaction();
try {
    $stmtUpd = $koneksi->prepare("UPDATE tb_tagihan SET terbayar = 0, status_bayar = 0, tgl_bayar = NULL, no_invoice = '' WHERE id_tagihan = ?");
    $stmtUpd->bind_param('i', $id_tagihan);
    $stmtUpd->execute();
    $stmtUpd->close();

    $stmtKas = $koneksi->prepare('DELETE FROM tb_kas WHERE id_tagihan = ?');
    $stmtKas->bind_param('i', $id_tagihan);
    $stmtKas->execute();
    $stmtKas->close();

    $koneksi->commit();
    swal_redirect('Tagihan', 'Berhasil Dibatalkan!', 'success', '?page=transaksi');
} catch (Throwable $e) {
    $koneksi->rollback();
    swal_redirect('Gagal', 'Terjadi kesalahan saat membatalkan pembayaran.', 'error', '?page=transaksi');
}
