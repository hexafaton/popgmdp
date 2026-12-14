<?php
require_once __DIR__ . '/../../include/koneksi.php';
require_once __DIR__ . '/../../include/helpers.php';

init_session();
require_login('../../login.php');

if (!has_role(['admin', 'kasir'])) {
    http_response_code(403);
    exit('Anda Tidak Berhak Mengakses Halaman Ini');
}

$bulan = (string)($_GET['bulan'] ?? date('m'));
$tahun = (string)($_GET['tahun'] ?? date('Y'));
$bulantahun = $bulan . $tahun;
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <title>Data Tagihan</title>
  <style type="text/css">
    .tabel { border-collapse: collapse; }
    .tabel th { padding: 8px 5px; background-color: #cccccc; }
    .tabel td { padding: 8px 5px; }
  </style>
</head>
<body onload="window.print()">

<table width="100%">
  <tr>
    <td>
      <div align="center">
        <strong>Data Tagihan<br>Bulan <?php echo e($bulan); ?> Tahun <?php echo e($tahun); ?></strong>
      </div>
    </td>
  </tr>
</table>
<br>

<table class="tabel" border="1" width="100%">
  <thead>
    <tr>
      <th>No</th>
      <th>Nama Pelanggan</th>
      <th>Nama Paket</th>
      <th>Bulan/Tahun</th>
      <th>Tagihan</th>
      <th>Status Bayar</th>
    </tr>
  </thead>
  <tbody>
    <?php
    $no = 1;
    $stmt = $koneksi->prepare(
        'SELECT tb_tagihan.*, tb_pelanggan.nama_pelanggan, tb_pelanggan.alamat, tb_paket.nama_paket, tb_pelanggan.no_telp
         FROM tb_tagihan
         INNER JOIN tb_pelanggan ON tb_tagihan.id_pelanggan = tb_pelanggan.id_pelanggan
         INNER JOIN tb_paket ON tb_pelanggan.paket = tb_paket.id_paket
         WHERE tb_tagihan.bulan_tahun = ?
         ORDER BY tb_tagihan.status_bayar ASC, tb_pelanggan.nama_pelanggan ASC'
    );
    $stmt->bind_param('s', $bulantahun);
    $stmt->execute();
    $res = $stmt->get_result();

    while ($data = $res->fetch_assoc()):
        $status = (int)$data['status_bayar'];
        $status_t = $status === 0 ? 'Belum Lunas' : 'Lunas';
        $color = $status === 0 ? 'red' : 'green';
    ?>
    <tr>
      <td style="color: <?php echo $color; ?>"><?php echo $no++; ?></td>
      <td style="color: <?php echo $color; ?>"><?php echo e($data['nama_pelanggan']); ?></td>
      <td style="color: <?php echo $color; ?>"><?php echo e($data['nama_paket']); ?></td>
      <td style="color: <?php echo $color; ?>"><?php echo e($bulan); ?> / <?php echo e($tahun); ?></td>
      <td style="color: <?php echo $color; ?>"><?php echo formatRupiah($data['jml_bayar']); ?></td>
      <td style="color: <?php echo $color; ?>"><?php echo $status_t; ?></td>
    </tr>
    <?php
    endwhile;
    $stmt->close();
    ?>
  </tbody>
</table>

</body>
</html>
