<?php if (is_admin()): ?>
<?php
$tgl = date('Y-m-d');

$stmtToday = $koneksi->prepare('SELECT COALESCE(SUM(penerimaan), 0) AS kas_hari_ini FROM tb_kas WHERE tgl_kas = ?');
$stmtToday->bind_param('s', $tgl);
$stmtToday->execute();
$kas_hari_ini = (int)($stmtToday->get_result()->fetch_assoc()['kas_hari_ini'] ?? 0);
$stmtToday->close();

$rowKas = $koneksi->query('SELECT COALESCE(SUM(penerimaan), 0) AS total_masuk, COALESCE(SUM(pengeluaran), 0) AS total_keluar FROM tb_kas')->fetch_assoc();
$penerimaan = (int)($rowKas['total_masuk'] ?? 0);
$pengeluaran = (int)($rowKas['total_keluar'] ?? 0);
$saldo = $penerimaan - $pengeluaran;
?>
<section class="content-header">
  <h1>
    Dashboard
    <small>Control panel</small>
  </h1>
  <ol class="breadcrumb">
    <li><a href="index.php"><i class="fa fa-dashboard"></i> Home</a></li>
    <li class="active">Dashboard</li>
  </ol>
</section>

<section class="content">
  <div class="row">
    <div class="col-lg-3 col-sm-6 col-xs-12">
      <div class="small-box bg-aqua">
        <div class="inner">
          <h3><?php echo formatRupiah($kas_hari_ini); ?></h3>
          <p>Pemasukan Hari Ini</p>
        </div>
        <div class="icon">
          <i class="ion ion-stats-bars"></i>
        </div>
        <a href="?page=kas" class="small-box-footer">More info <i class="fa fa-arrow-circle-right"></i></a>
      </div>
    </div>

    <div class="col-lg-3 col-sm-6 col-xs-12">
      <div class="small-box bg-green">
        <div class="inner">
          <h3><?php echo formatRupiah($penerimaan); ?></h3>
          <p>Total Pemasukan</p>
        </div>
        <div class="icon">
          <i class="ion ion-stats-bars"></i>
        </div>
        <a href="?page=kas" class="small-box-footer">More info <i class="fa fa-arrow-circle-right"></i></a>
      </div>
    </div>

    <div class="col-lg-3 col-sm-6 col-xs-12">
      <div class="small-box bg-red">
        <div class="inner">
          <h3><?php echo formatRupiah($pengeluaran); ?></h3>
          <p>Total Pengeluaran</p>
        </div>
        <div class="icon">
          <i class="ion ion-stats-bars"></i>
        </div>
        <a href="?page=kas" class="small-box-footer">More info <i class="fa fa-arrow-circle-right"></i></a>
      </div>
    </div>

    <div class="col-lg-3 col-sm-6 col-xs-12">
      <div class="small-box bg-yellow">
        <div class="inner">
          <h3><?php echo formatRupiah($saldo); ?></h3>
          <p>SALDO</p>
        </div>
        <div class="icon">
          <i class="ion ion-stats-bars"></i>
        </div>
        <a href="?page=laporan" class="small-box-footer">More info <i class="fa fa-arrow-circle-right"></i></a>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if (is_pelanggan_user()): ?>
<div class="row">
  <div class="col-md-12">
    <div class="box box-primary box-solid">
      <div class="box-header with-border">
        Data Tagihan
      </div>
      <div class="panel-body">
        <table class="table table-striped table-bordered table-hover" id="example1">
            <thead>
              <tr>
                <th>No</th>
                <th>Nama Pelanggan</th>
                <th>Nama Paket</th>
                <th>Bulan/Tahun</th>
                <th>Tagihan</th>
                <th>Status Bayar</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php
              $no = 1;
              $stmtTagihan = $koneksi->prepare(
                  'SELECT tb_tagihan.*, tb_pelanggan.nama_pelanggan, tb_pelanggan.alamat, tb_paket.nama_paket, tb_pelanggan.no_telp
                   FROM tb_tagihan
                   INNER JOIN tb_pelanggan ON tb_tagihan.id_pelanggan = tb_pelanggan.id_pelanggan
                   INNER JOIN tb_paket ON tb_pelanggan.paket = tb_paket.id_paket
                   WHERE tb_tagihan.id_pelanggan = ?
                   ORDER BY tb_tagihan.id_tagihan DESC'
              );
              $stmtTagihan->bind_param('i', $id_pelanggan);
              $stmtTagihan->execute();
              $resTagihan = $stmtTagihan->get_result();

              while ($data = $resTagihan->fetch_assoc()):
                  $status = (int)$data['status_bayar'];
                  $status_t = $status === 0 ? 'Belum Lunas' : 'Lunas';
                  $color = $status === 0 ? 'red' : 'green';
                  [$bulan, $tahun] = formatBulanTahun($data['bulan_tahun']);
              ?>
              <tr>
                <td style="color: <?php echo $color; ?>"><?php echo $no++; ?></td>
                <td style="color: <?php echo $color; ?>"><?php echo e($data['nama_pelanggan']); ?></td>
                <td style="color: <?php echo $color; ?>"><?php echo e($data['nama_paket']); ?></td>
                <td style="color: <?php echo $color; ?>"><?php echo e($bulan); ?>/<?php echo e($tahun); ?></td>
                <td style="color: <?php echo $color; ?>"><?php echo formatRupiah($data['jml_bayar']); ?></td>
                <td style="color: <?php echo $color; ?>"><?php echo $status_t; ?></td>
                <td class="col-aksi">
                  <?php if ($status === 0): ?>
                    <span class="btn btn-info btn-sm disabled"><i class="fa fa-money"></i> Cetak Bukti Bayar</span>
                  <?php else: ?>
                    <a target="_blank" href="page/transaksi/cetak.php?id_tagihan=<?php echo (int)$data['id_tagihan']; ?>" class="btn btn-info btn-sm"><i class="fa fa-money"></i> Cetak Bukti Bayar</a>
                  <?php endif; ?>
                </td>
              </tr>
              <?php
              endwhile;
              $stmtTagihan->close();
              ?>
            </tbody>
          </table>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>

<?php if (is_kasir()): ?>
<section class="content-header">
  <h1>Dashboard Kasir</h1>
</section>
<div class="pad margin no-print">
  <div class="callout callout-info" style="margin-bottom: 0!important; font-size: 20px;">
    Selamat Datang di Aplikasi Tagihan Internet <?php echo e($data1['nama_sekolah']); ?>. Silakan akses menu <b>Transaksi Pembayaran</b> di sebelah kiri.
  </div>
</div>
<?php endif; ?>
