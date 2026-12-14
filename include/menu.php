<?php
$sql2 = $koneksi->query('SELECT foto FROM tb_profile LIMIT 1');
$data1 = $sql2->fetch_assoc() ?: ['foto' => 'admin.png'];

$currentPage = (string)($_GET['page'] ?? '');
$aktifHome = '';
$aktifprofile = '';
$aktifAdmin = '';
$aktifA = '';
$aktifA2 = '';
$aktifA4 = '';
$aktifB2 = '';
$aktifTransaksi = '';
$aktifLaporan = '';

switch ($currentPage) {
    case 'pengguna':
        $aktifAdmin = 'active';
        break;
    case 'profile':
        $aktifprofile = 'active';
        break;
    case 'paket':
        $aktifA = 'active';
        $aktifA2 = 'active';
        break;
    case 'pelanggan':
        $aktifA = 'active';
        $aktifA4 = 'active';
        break;
    case 'kas':
        $aktifB2 = 'active';
        break;
    case 'transaksi':
        $aktifTransaksi = 'active';
        break;
    case 'laporan':
        $aktifLaporan = 'active';
        break;
    default:
        $aktifHome = 'active';
        break;
}
?>

<aside class="main-sidebar">
  <section class="sidebar">
    <div class="user-panel">
      <div>
        <img style="margin-left:30px" src="images/<?php echo e($data1['foto']); ?>" width="140" height="120" alt="Logo">
      </div>
      <div class="pull-left info"></div>
    </div>

    <ul class="sidebar-menu" data-widget="tree">
      <li class="header">MAIN NAVIGATION</li>

      <?php if (is_admin()): ?>
        <li class="<?php echo $aktifHome; ?>"><a href="index.php"><i class="fa fa-dashboard"></i> <span>Dashboard</span></a></li>
        <li class="<?php echo $aktifprofile; ?>"><a href="?page=profile"><i class="fa fa-gear"></i> <span>Setting</span></a></li>
        <li class="<?php echo $aktifAdmin; ?>"><a href="?page=pengguna"><i class="fa fa-users"></i> <span>Pengguna</span></a></li>

        <li class="treeview <?php echo $aktifA; ?>">
          <a href="#">
            <i class="fa fa-list-alt"></i> <span>Data Master</span>
            <span class="pull-right-container">
              <i class="fa fa-angle-left pull-right"></i>
            </span>
          </a>
          <ul class="treeview-menu">
            <li class="<?php echo $aktifA2; ?>"><a href="?page=paket"><i class="fa fa-circle-o"></i> Data Paket</a></li>
            <li class="<?php echo $aktifA4; ?>"><a href="?page=pelanggan"><i class="fa fa-circle-o"></i> Data Pelanggan</a></li>
          </ul>
        </li>

        <li class="<?php echo $aktifB2; ?>"><a href="?page=kas"><i class="fa fa-exchange"></i> <span>Kas Masuk dan Keluar</span></a></li>
      <?php endif; ?>

      <?php if (has_role(['admin', 'kasir'])): ?>
        <li class="<?php echo $aktifTransaksi; ?>"><a href="?page=transaksi"><i class="fa fa-money"></i> <span>Transaksi Pembayaran</span></a></li>
      <?php endif; ?>

      <?php if (is_admin()): ?>
        <li class="<?php echo $aktifLaporan; ?>"><a href="?page=laporan"><i class="fa fa-print"></i> <span>Laporan Kas Masuk dan Keluar</span></a></li>
      <?php endif; ?>

      <?php if (is_pelanggan_user()): ?>
        <li class="<?php echo $aktifHome; ?>"><a href="index.php"><i class="fa fa-money"></i> <span>Data Tagihan</span></a></li>
      <?php endif; ?>
    </ul>
  </section>
</aside>
