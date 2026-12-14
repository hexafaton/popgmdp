<?php
require_once __DIR__ . '/include/koneksi.php';
require_once __DIR__ . '/include/helpers.php';

init_session();

if (current_user_id() > 0) {
    header('Location: index.php');
    exit;
}

$loginError = false;
$csrfError = false;

if (isset($_POST['login'])) {
    if (!verify_csrf()) {
        $csrfError = true;
    } else {
        $username = trim((string)($_POST['username'] ?? ''));
        $pass = trim((string)($_POST['pass'] ?? ''));

        $stmt = $koneksi->prepare('SELECT id, username, password, level FROM tb_user WHERE username = ? LIMIT 1');
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $result = $stmt->get_result();
        $data = $result->fetch_assoc();
        $stmt->close();

        $authenticated = false;
        if ($data) {
            $storedPass = (string)$data['password'];
            if (password_verify($pass, $storedPass)) {
                $authenticated = true;
                if (password_needs_rehash($storedPass, PASSWORD_DEFAULT)) {
                    $newHash = password_hash($pass, PASSWORD_DEFAULT);
                    $upd = $koneksi->prepare('UPDATE tb_user SET password = ? WHERE id = ?');
                    $uid = (int)$data['id'];
                    $upd->bind_param('si', $newHash, $uid);
                    $upd->execute();
                    $upd->close();
                }
            } elseif (hash_equals($storedPass, $pass)) {
                // Upgrade otomatis password plaintext lama ke bcrypt saat login berhasil
                $authenticated = true;
                $newHash = password_hash($pass, PASSWORD_DEFAULT);
                $upd = $koneksi->prepare('UPDATE tb_user SET password = ? WHERE id = ?');
                $uid = (int)$data['id'];
                $upd->bind_param('si', $newHash, $uid);
                $upd->execute();
                $upd->close();
            }
        }

        if ($authenticated) {
            session_regenerate_id(true);
            $level = (string)$data['level'];
            $uid = (int)$data['id'];

            $_SESSION['user_id'] = $uid;
            $_SESSION['user_role'] = $level;
            if (in_array($level, ['admin', 'user', 'kasir'], true)) {
                $_SESSION[$level] = $uid;
            }

            header('Location: index.php');
            exit;
        }

        $loginError = true;
    }
}

$sqlProfile = $koneksi->query('SELECT nama_sekolah, foto FROM tb_profile LIMIT 1');
$data1 = $sqlProfile->fetch_assoc() ?: ['nama_sekolah' => 'POP BOJONEGORO', 'foto' => 'Logo GMDP Teknologi Transparan.png'];
$loginTitle = ($data1['nama_sekolah'] === '' || $data1['nama_sekolah'] === 'RT RW NET') ? 'POP BOJONEGORO' : $data1['nama_sekolah'];
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Login - <?php echo e($loginTitle); ?></title>
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">
  <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.5.0/css/font-awesome.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/ionicons/2.0.1/css/ionicons.min.css">
  <link rel="stylesheet" href="dist/css/AdminLTE.min.css">
  <link rel="stylesheet" href="dist/css/custom-responsive.css?v=<?php echo filemtime(__DIR__ . '/dist/css/custom-responsive.css'); ?>">
  <link rel="stylesheet" type="text/css" href="sw/dist/sweetalert.css">
  <script type="text/javascript" src="sw/dist/sweetalert.min.js"></script>
  <style>
    body {
      background: url('images/photo2.png') no-repeat center fixed;
      -webkit-background-size: cover;
      -moz-background-size: cover;
      -o-background-size: cover;
      background-size: cover;
    }
  </style>
</head>
<body class="hold-transition login-page login-img">
<div class="login-box">
  <div class="login-logo"></div>

  <div class="login-box-body">
    <div class="login-logo-wrap">
      <img src="<?php echo app_logo_url($data1['foto']); ?>" class="login-logo-img" alt="Logo GMDP">
    </div>

    <h3 style="color: black; font-size: 17px; text-align: center; margin-top: 6px;">
      <b><?php echo e($loginTitle); ?></b>
    </h3>
    <p style="color: black; font-size: 16px;" class="login-box-msg">Halaman Login</p>

    <form method="post">
      <?php echo csrf_field(); ?>
      <div class="form-group has-feedback">
        <input type="text" class="form-control" autofocus name="username" placeholder="Username" required>
        <span class="glyphicon glyphicon-user form-control-feedback"></span>
      </div>
      <div class="form-group has-feedback">
        <input type="password" class="form-control" name="pass" placeholder="Password" required>
        <span class="glyphicon glyphicon-lock form-control-feedback"></span>
      </div>
      <div class="row">
        <div class="col-xs-12 login-btn-wrap">
          <button type="submit" name="login" class="btn btn-info btn-block btn-flat">Login</button>
        </div>
      </div>
    </form>
  </div>
</div>

<script src="plugins/jQuery/jquery-2.2.3.min.js"></script>
<script src="bootstrap/js/bootstrap.min.js"></script>

<?php if ($csrfError): ?>
<script>
  setTimeout(function() {
    sweetAlert({
      title: 'Sesi Tidak Valid!',
      text: 'Silahkan muat ulang halaman dan coba login kembali.',
      type: 'error'
    }, function() {
      window.location = 'login.php';
    });
  }, 200);
</script>
<?php elseif ($loginError): ?>
<script>
  setTimeout(function() {
    sweetAlert({
      title: 'Username atau Password Salah!',
      text: 'Silahkan masukkan username dan password yang benar!',
      type: 'error'
    }, function() {
      window.location = 'login.php';
    });
  }, 200);
</script>
<?php endif; ?>

</body>
</html>
