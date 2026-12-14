<?php
require_once __DIR__ . '/include/koneksi.php';
require_once __DIR__ . '/include/helpers.php';

init_session();
require_login('login.php');

$sqlProfile = $koneksi->query('SELECT nama_sekolah, foto FROM tb_profile LIMIT 1');
$data1 = $sqlProfile->fetch_assoc() ?: ['nama_sekolah' => 'POP GMDP BOJONEGORO', 'foto' => 'Logo GMDP Teknologi Transparan.png'];
$appBrandTitle = ($data1['nama_sekolah'] === '' || $data1['nama_sekolah'] === 'RT RW NET') ? 'POP GMDP BOJONEGORO' : $data1['nama_sekolah'];

$userId = current_user_id();
$stmtUser = $koneksi->prepare('SELECT id, nama_user, level, foto, id_pelanggan FROM tb_user WHERE id = ? LIMIT 1');
$stmtUser->bind_param('i', $userId);
$stmtUser->execute();
$data_user = $stmtUser->get_result()->fetch_assoc();
$stmtUser->close();

if (!$data_user) {
    header('Location: logout.php');
    exit;
}

$nama = (string)$data_user['nama_user'];
$level = (string)$data_user['level'];
$id_user = (int)$data_user['id'];
$id_pelanggan = (int)$data_user['id_pelanggan'];
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title><?php echo e($appBrandTitle); ?></title>
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.5.0/css/font-awesome.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/ionicons/2.0.1/css/ionicons.min.css">
  <link rel="stylesheet" href="plugins/datatables/dataTables.bootstrap.css">
  <link rel="stylesheet" href="dist/css/AdminLTE.min.css">
  <link rel="stylesheet" href="plugins/select2/select2.min.css">
  <link rel="stylesheet" href="dist/css/skins/_all-skins.min.css">
  <link rel="stylesheet" href="dist/css/custom-responsive.css?v=<?php echo filemtime(__DIR__ . '/dist/css/custom-responsive.css'); ?>">
  <link rel="stylesheet" type="text/css" href="sw/dist/sweetalert.css">
  <script type="text/javascript" src="sw/dist/sweetalert.min.js"></script>
</head>
<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">

  <header class="main-header">
    <a href="index.php" class="logo">
      <span class="logo-mini"><b>GMDP</b></span>
      <span class="logo-lg">
        <?php if ($appBrandTitle === 'POP GMDP BOJONEGORO'): ?>
          <b>POP GMDP</b> <span class="logo-sub">BOJONEGORO</span>
        <?php else: ?>
          <b><?php echo e($appBrandTitle); ?></b>
        <?php endif; ?>
      </span>
    </a>
    <nav class="navbar navbar-static-top">
      <a href="#" class="sidebar-toggle" data-toggle="offcanvas" role="button">
        <span class="sr-only">Toggle navigation</span>
        <span class="icon-bar"></span>
        <span class="icon-bar"></span>
        <span class="icon-bar"></span>
      </a>

      <div class="navbar-custom-menu">
        <ul class="nav navbar-nav">
          <li class="dropdown user user-menu">
            <a href="#" class="dropdown-toggle" data-toggle="dropdown">
              <img src="images/<?php echo e($data_user['foto']); ?>" class="user-image" alt="User Image">
              <span class="hidden-xs">Hai, <?php echo e($nama); ?></span>
            </a>
            <ul class="dropdown-menu">
              <li class="user-header">
                <img src="images/<?php echo e($data_user['foto']); ?>" class="img-circle" alt="User Image">
                <p>
                  Anda Login Sebagai
                  <small><?php echo e($level); ?></small>
                </p>
              </li>
              <li class="user-footer">
                <div class="pull-left">
                  <a href="?page=ubah_p" class="btn btn-info btn-flat">Ubah Password</a>
                </div>
                <div class="pull-right">
                  <a href="logout.php" class="btn btn-danger btn-flat">Sign out</a>
                </div>
              </li>
            </ul>
          </li>
        </ul>
      </div>
    </nav>
  </header>

  <?php include __DIR__ . '/include/menu.php'; ?>

  <div class="content-wrapper">
    <section class="content">
      <?php include __DIR__ . '/include/isi.php'; ?>
    </section>

    <div class="modal fade" id="modal-rekap-kas">
      <div class="modal-dialog">
        <div class="modal-content">
          <div class="box box-primary box-solid">
            <div class="box-header with-border">
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
              </button>
              Rekap Kas Masuk dan Keluar
            </div>
            <div class="modal-body">
              <form role="form" method="POST" target="_blank" action="page/laporan/rekap_kas.php">
                <div class="form-group">
                  <label>Tanggal Awal</label>
                  <input type="date" name="tgl_awal" required class="form-control">
                </div>
                <div class="form-group">
                  <label>Tanggal Akhir</label>
                  <input type="date" name="tgl_akhir" required class="form-control">
                </div>
                <div class="modal-footer">
                  <button type="submit" name="tambah" class="btn btn-primary"><i class="fa fa-print"></i> Cetak</button>
                </div>
              </form>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <footer class="main-footer">
    <div class="pull-right hidden-xs">
      <b>Version</b> 1.0
    </div>
    <strong>Copyright &copy; 2023 <a href="https://digitalkoding.com" target="_blank" rel="noopener">Digitalkoding.com</a>.</strong> All rights reserved.
  </footer>

  <div class="control-sidebar-bg"></div>
</div>

<script src="plugins/jQuery/jquery-2.2.3.min.js"></script>
<script src="bootstrap/js/bootstrap.min.js"></script>
<script src="plugins/select2/select2.full.min.js"></script>
<script src="plugins/slimScroll/jquery.slimscroll.min.js"></script>
<script src="plugins/datatables/jquery.dataTables.min.js"></script>
<script src="plugins/datatables/dataTables.bootstrap.min.js"></script>
<script src="plugins/fastclick/fastclick.js"></script>
<script src="dist/js/app.min.js"></script>
<script src="jquery.mask.min.js"></script>

<script type="text/javascript">
  $(function () {
    $('.uang').mask('000.000.000.000.000.000', {reverse: true});

    if ($('#example1').length) {
      $('#example1').DataTable({
        autoWidth: false,
        dom: "<'row dt-top-row'<'col-sm-6 col-xs-12'l><'col-sm-6 col-xs-12'f>>" +
             "<'row'<'col-sm-12'<'table-responsive'tr>>>" +
             "<'row dt-bottom-row'<'col-sm-5 col-xs-12'i><'col-sm-7 col-xs-12'p>>"
      });
    }
    if ($('#example2').length) {
      $('#example2').DataTable({
        paging: true,
        lengthChange: false,
        searching: false,
        ordering: true,
        info: true,
        autoWidth: false
      });
    }
    if ($('.select2').length) {
      $('.select2').select2();
    }
  });
</script>
</body>
</html>
