<?php
if (current_user_id() <= 0) {
    echo 'Anda Tidak Berhak Mengakses Halaman Ini';
    return;
}

// Selalu gunakan ID user yang sedang login agar tidak bisa mengubah password user lain lewat URL
$idUserTarget = current_user_id();

if (isset($_POST['ubah'])) {
    if (!verify_csrf()) {
        swal_redirect('Gagal!', 'Token keamanan tidak valid.', 'error', '?page=ubah_p');
    } else {
        $pwdlm = (string)($_POST['pwdlm'] ?? '');
        $pwdbr = (string)($_POST['pwdbr'] ?? '');

        if (strlen($pwdbr) < 4) {
            swal_redirect('Gagal!', 'Password baru minimal 4 karakter.', 'error', '?page=ubah_p');
        } else {
            $stmt = $koneksi->prepare('SELECT password FROM tb_user WHERE id = ? LIMIT 1');
            $stmt->bind_param('i', $idUserTarget);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            $validOld = false;
            if ($row) {
                $stored = (string)$row['password'];
                $validOld = password_verify($pwdlm, $stored) || hash_equals($stored, $pwdlm);
            }

            if (!$validOld) {
                swal_redirect('Gagal Ganti Password', 'Password lama salah!', 'error', '?page=ubah_p');
            } else {
                $newHash = password_hash($pwdbr, PASSWORD_DEFAULT);
                $upd = $koneksi->prepare('UPDATE tb_user SET password = ? WHERE id = ?');
                $upd->bind_param('si', $newHash, $idUserTarget);
                $upd->execute();
                $upd->close();

                swal_redirect('Berhasil', 'Password berhasil diubah!', 'success', '?page=ubah_p');
            }
        }
    }
}
?>

<div class="row">
  <div class="col-md-6">
    <div class="box box-success box-solid">
      <div class="box-header with-border">
        <h3 class="box-title">Ubah Password</h3>
      </div>
      <div class="panel-body">
        <form role="form" method="POST">
          <?php echo csrf_field(); ?>
          <div class="form-group">
            <label>Password Lama</label>
            <input type="password" name="pwdlm" class="form-control" required>
          </div>
          <div class="form-group">
            <label>Password Baru</label>
            <input type="password" name="pwdbr" class="form-control" minlength="4" required>
          </div>
          <div>
            <button type="submit" name="ubah" class="btn btn-primary">Ubah</button>
            <a href="index.php" class="btn btn-info">Batal</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
