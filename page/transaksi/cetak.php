<?php
require_once __DIR__ . '/../../include/koneksi.php';
require_once __DIR__ . '/../../include/helpers.php';

init_session();
require_login('../../login.php');

$id_tagihan = (int)($_GET['id_tagihan'] ?? 0);

$sql = $koneksi->query('SELECT * FROM tb_profile LIMIT 1');
$data1 = $sql->fetch_assoc() ?: ['nama_sekolah' => 'RT RW NET', 'alamat' => '', 'foto' => 'admin.png'];

$stmt = $koneksi->prepare(
    'SELECT tb_tagihan.*, tb_pelanggan.nama_pelanggan, tb_pelanggan.alamat, tb_paket.nama_paket, tb_pelanggan.no_telp
     FROM tb_tagihan
     INNER JOIN tb_pelanggan ON tb_tagihan.id_pelanggan = tb_pelanggan.id_pelanggan
     INNER JOIN tb_paket ON tb_pelanggan.paket = tb_paket.id_paket
     WHERE tb_tagihan.id_tagihan = ?
     LIMIT 1'
);
$stmt->bind_param('i', $id_tagihan);
$stmt->execute();
$data2 = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$data2) {
    http_response_code(404);
    exit('Data tagihan tidak ditemukan.');
}

// Cek otorisasi: admin/kasir boleh cetak semua, pelanggan hanya boleh cetak tagihannya sendiri
if (!has_role(['admin', 'kasir'])) {
    $uid = current_user_id();
    $stmtUsr = $koneksi->prepare('SELECT id_pelanggan FROM tb_user WHERE id = ? LIMIT 1');
    $stmtUsr->bind_param('i', $uid);
    $stmtUsr->execute();
    $usr = $stmtUsr->get_result()->fetch_assoc();
    $stmtUsr->close();

    if (!$usr || (int)$usr['id_pelanggan'] !== (int)$data2['id_pelanggan']) {
        http_response_code(403);
        exit('Anda tidak berhak mengakses bukti pembayaran ini.');
    }
}

$total_bayar = (int)$data2['jml_bayar'];
$tglBayarFormatted = !empty($data2['tgl_bayar']) ? date('d-m-Y', strtotime($data2['tgl_bayar'])) : '-';
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <title>Bukti Pembayaran</title>
  <style type="text/css">
    .tabel { border-collapse: collapse; }
    .tabel th { padding: 8px 5px; background-color: #3b4e87; }
    .tabel td { padding: 8px 5px; }

    .tabel2 { border-collapse: collapse; }
    .tabel2 th { padding: 7px 4px; color: white; background-color: #3b4e87; }
    .tabel2 td { padding: 4px 6px; }

    .tabel3 { border-collapse: collapse; }
    .tabel3 th { padding: 8px 5px; color: white; background-color: #3b4e87; }
    .tabel3 td { padding: 5px 6px; }

    .isi { width: 100%; overflow: hidden; margin-bottom: 25px; }
    .isi .kiri { float: left; width: 50%; text-align: justify; }
    .isi .kanan { float: right; width: 45%; }
  </style>
</head>
<body onload="window.print()">

<div class="isi">
  <div class="kiri">
    <img src="../../images/<?php echo e($data1['foto']); ?>" width="150" height="75" alt="Logo"><br><br>
    <b><?php echo e($data1['nama_sekolah']); ?></b><br>
    <b><?php echo nl2br(e($data1['alamat'])); ?></b>
  </div>

  <div class="kanan">
    <br><br>
    <table width="321" border="1" class="tabel2">
      <tr>
        <th colspan="2" align="center">Bukti Pembayaran</th>
      </tr>
      <tr>
        <td width="135">Tanggal Bayar</td>
        <td width="185"><?php echo e($tglBayarFormatted); ?></td>
      </tr>
      <tr>
        <td>NO. INVOICE</td>
        <td><?php echo e($data2['no_invoice']); ?> <?php echo e($data2['bulan_tahun']); ?></td>
      </tr>
    </table>
  </div>
</div>

<table width="321" border="1" class="tabel2">
  <tr>
    <th align="center">Kepada</th>
  </tr>
  <tr>
    <td><?php echo e($data2['nama_pelanggan']); ?><br><?php echo e($data2['alamat']); ?></td>
  </tr>
</table>
<br><br>

<table width="100%" border="1" class="tabel3">
  <tr>
    <th width="140" height="40"><div align="center">Keterangan</div></th>
    <th width="89"><div align="center">Pembayaran</div></th>
    <th width="45"><div align="center">QTY</div></th>
    <th width="102"><div align="center">Total</div></th>
  </tr>
  <tr>
    <td height="40"><?php echo e($data2['nama_paket']); ?></td>
    <td align="right">Rp. <?php echo formatRupiah($data2['jml_bayar']); ?></td>
    <td align="center">1</td>
    <td align="right">Rp. <?php echo formatRupiah($data2['jml_bayar']); ?></td>
  </tr>
  <tr>
    <td colspan="3"><div align="right">Subtotal</div></td>
    <td align="right">Rp. <?php echo formatRupiah($data2['jml_bayar']); ?></td>
  </tr>
  <tr>
    <td colspan="3"><div align="right">Administrasi</div></td>
    <td align="right">Rp. -</td>
  </tr>
  <tr>
    <td colspan="3"><div align="right">Discount</div></td>
    <td align="right">Rp. -</td>
  </tr>
  <tr>
    <td colspan="3"><div align="right">PPN</div></td>
    <td align="right">Rp. -</td>
  </tr>
  <tr>
    <td colspan="3"><div align="right"><b>TOTAL</b></div></td>
    <td align="right"><b>Rp. <?php echo formatRupiah($total_bayar); ?></b></td>
  </tr>
</table>
<br><br>

<table width="321" border="1" class="tabel2">
  <tr>
    <th align="center">CATATAN</th>
  </tr>
  <tr>
    <td align="justify">
      Terima Kasih Telah Melakukan Pembayaran, Simpanlah Struk Ini Sebagai Bukti Pembayaran
    </td>
  </tr>
</table>

</body>
</html>
