<?php
if (!has_role(['admin', 'kasir'])) {
    echo 'Anda Tidak Berhak Mengakses Halaman Ini';
    return;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) {
    swal_redirect('Gagal!', 'Permintaan pembayaran tidak valid.', 'error', '?page=transaksi');
    return;
}

$id_tagihan = (int)($_POST['id'] ?? 0);
$tgl_bayar = date('Y-m-d');

$koneksi->begin_transaction();
try {
    $stmtGet = $koneksi->prepare(
        'SELECT tb_tagihan.id_tagihan, tb_tagihan.jml_bayar, tb_tagihan.status_bayar,
                tb_pelanggan.nama_pelanggan, tb_paket.nama_paket
         FROM tb_tagihan
         INNER JOIN tb_pelanggan ON tb_pelanggan.id_pelanggan = tb_tagihan.id_pelanggan
         INNER JOIN tb_paket ON tb_paket.id_paket = tb_pelanggan.paket
         WHERE tb_tagihan.id_tagihan = ?
         LIMIT 1
         FOR UPDATE'
    );
    $stmtGet->bind_param('i', $id_tagihan);
    $stmtGet->execute();
    $data = $stmtGet->get_result()->fetch_assoc();
    $stmtGet->close();

    if (!$data) {
        $koneksi->rollback();
        swal_redirect('Tidak Ditemukan', 'Data tagihan tidak ditemukan.', 'error', '?page=transaksi');
        return;
    }

    if ((int)$data['status_bayar'] === 1) {
        $koneksi->rollback();
        swal_redirect('Sudah Lunas', 'Tagihan ini sudah dibayar sebelumnya.', 'info', '?page=transaksi');
        return;
    }

    $resInv = $koneksi->query("SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(no_invoice, '.', 1) AS UNSIGNED)), 0) AS max_urut FROM tb_tagihan");
    $maxUrut = (int)($resInv->fetch_assoc()['max_urut'] ?? 0);
    $format = str_pad((string)($maxUrut + 1), 5, '0', STR_PAD_LEFT) . '.BLR.MST.';

    $jml_bayar = (int)$data['jml_bayar'];
    $ket = 'Pembayaran Internet AN. ' . $data['nama_pelanggan'] . ', Paket ' . $data['nama_paket'];

    $stmtUpd = $koneksi->prepare('UPDATE tb_tagihan SET terbayar = ?, status_bayar = 1, tgl_bayar = ?, no_invoice = ? WHERE id_tagihan = ?');
    $stmtUpd->bind_param('issi', $jml_bayar, $tgl_bayar, $format, $id_tagihan);
    $stmtUpd->execute();
    $stmtUpd->close();

    $idTransaksi = 0;
    $pengeluaran = 0;
    $jenisKas = 'masuk';
    $statusAuto = 0;

    $stmtKas = $koneksi->prepare(
        'INSERT INTO tb_kas (id_transaksi, tgl_kas, keterangan, penerimaan, pengeluaran, jenis_kas, status, id_tagihan)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmtKas->bind_param('issiisii', $idTransaksi, $tgl_bayar, $ket, $jml_bayar, $pengeluaran, $jenisKas, $statusAuto, $id_tagihan);
    $stmtKas->execute();
    $stmtKas->close();

    $koneksi->commit();
    swal_redirect('Tagihan', 'Berhasil Dibayar!', 'success', '?page=transaksi');
} catch (Throwable $e) {
    $koneksi->rollback();
    swal_redirect('Gagal', 'Terjadi kesalahan saat memproses pembayaran.', 'error', '?page=transaksi');
}
