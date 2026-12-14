<?php
require_once __DIR__ . '/../../include/koneksi.php';
require_once __DIR__ . '/../../include/helpers.php';

init_session();
require_login('../../login.php');

if (!is_admin()) {
    http_response_code(403);
    exit('Anda Tidak Berhak Mengakses Halaman Ini');
}

$tgl_awal = (string)($_POST['tgl_awal'] ?? date('Y-m-01'));
$tgl_akhir = (string)($_POST['tgl_akhir'] ?? date('Y-m-d'));
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <title>Laporan Kas Masuk dan Keluar</title>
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
        <strong>Laporan Kas Masuk dan Keluar<br>
        Tanggal <?php echo e(tglIndonesia(date('d F Y', strtotime($tgl_awal)))); ?> - Tanggal <?php echo e(tglIndonesia(date('d F Y', strtotime($tgl_akhir)))); ?></strong>
      </div>
    </td>
  </tr>
</table>
<br>

<table class="tabel" border="1" width="100%">
  <thead>
    <tr>
      <th>No</th>
      <th>Tanggal</th>
      <th>Keterangan</th>
      <th>Kas Masuk</th>
      <th>Kas Keluar</th>
    </tr>
  </thead>
  <tbody>
    <?php
    $no = 1;
    $total_masuk = 0;
    $total_keluar = 0;

    $stmt = $koneksi->prepare('SELECT tgl_kas, keterangan, penerimaan, pengeluaran FROM tb_kas WHERE tgl_kas BETWEEN ? AND ? ORDER BY tgl_kas ASC, id_kas ASC');
    $stmt->bind_param('ss', $tgl_awal, $tgl_akhir);
    $stmt->execute();
    $res = $stmt->get_result();

    while ($data = $res->fetch_assoc()):
        $t_masuk = (int)$data['penerimaan'];
        $t_keluar = (int)$data['pengeluaran'];
        $total_masuk += $t_masuk;
        $total_keluar += $t_keluar;
    ?>
    <tr>
      <td><?php echo $no++; ?></td>
      <td><?php echo e(tglIndonesia(date('d F Y', strtotime($data['tgl_kas'])))); ?></td>
      <td><?php echo e($data['keterangan']); ?></td>
      <td align="right"><?php echo formatRupiah($t_masuk); ?></td>
      <td align="right"><?php echo formatRupiah($t_keluar); ?></td>
    </tr>
    <?php
    endwhile;
    $stmt->close();
    $saldo = $total_masuk - $total_keluar;
    ?>
    <tr>
      <td colspan="3" style="text-align: center; font-weight: bold; font-size: 16px">Total</td>
      <td align="right"><b><?php echo formatRupiah($total_masuk); ?></b></td>
      <td align="right"><b><?php echo formatRupiah($total_keluar); ?></b></td>
    </tr>
    <tr>
      <td colspan="3" style="text-align: center; font-weight: bold; font-size: 16px">Saldo</td>
      <td colspan="2" align="center"><b><?php echo formatRupiah($saldo); ?></b></td>
    </tr>
  </tbody>
</table>

</body>
</html>
