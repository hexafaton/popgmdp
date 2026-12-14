<?php
if (!is_admin()) {
    echo 'Anda Tidak Berhak Mengakses Halaman Ini';
    return;
}

$id = (int)($_GET['id'] ?? 0);
$stmtGet = $koneksi->prepare('SELECT id, username, nama_user, level, foto FROM tb_user WHERE id = ? LIMIT 1');
$stmtGet->bind_param('i', $id);
$stmtGet->execute();
$data = $stmtGet->get_result()->fetch_assoc();
$stmtGet->close();

if (!$data) {
    echo '<div class="alert alert-danger">Data pengguna tidak ditemukan.</div>';
    return;
}

if (isset($_POST['simpan'])) {
    if (!verify_csrf()) {
        swal_redirect('Gagal!', 'Token keamanan tidak valid.', 'error', '?page=pengguna');
    } else {
        $username = trim((string)($_POST['username'] ?? ''));
        $nama = trim(strip_tags((string)($_POST['nama'] ?? '')));
        $level = (string)($_POST['level'] ?? $data['level']);
        $passwordBaru = (string)($_POST['password'] ?? '');

        if (!in_array($level, ['admin', 'kasir', 'user'], true)) {
            $level = $data['level'];
        }

        $cek = $koneksi->prepare('SELECT id FROM tb_user WHERE username = ? AND id <> ? LIMIT 1');
        $cek->bind_param('si', $username, $id);
        $cek->execute();
        $dup = $cek->get_result()->num_rows > 0;
        $cek->close();

        if ($dup) {
            swal_redirect('Gagal', 'Username sudah dipakai pengguna lain.', 'error', '?page=pengguna&aksi=ubah&id=' . $id);
        } else {
            $upload = upload_image($_FILES['foto'] ?? [], 'images');
            if (!$upload['ok']) {
                swal_redirect('Upload Gagal', $upload['error'], 'error', '?page=pengguna&aksi=ubah&id=' . $id);
            } else {
                $fotoName = $upload['filename'] ?? $data['foto'];

                if ($passwordBaru !== '') {
                    $hash = password_hash($passwordBaru, PASSWORD_DEFAULT);
                    $stmtUpd = $koneksi->prepare('UPDATE tb_user SET username = ?, nama_user = ?, password = ?, foto = ?, level = ? WHERE id = ?');
                    $stmtUpd->bind_param('sssssi', $username, $nama, $hash, $fotoName, $level, $id);
                } else {
                    $stmtUpd = $koneksi->prepare('UPDATE tb_user SET username = ?, nama_user = ?, foto = ?, level = ? WHERE id = ?');
                    $stmtUpd->bind_param('ssssi', $username, $nama, $fotoName, $level, $id);
                }
                $ok = $stmtUpd->execute();
                $stmtUpd->close();

                if ($ok) {
                    swal_redirect('Data Pengguna', 'Berhasil Diubah!', 'success', '?page=pengguna');
                }
            }
        }
    }
}
?>

<div class="row">
  <div class="col-md-6">
    <div class="box box-primary">
      <div class="box-header with-border">
        <h3 class="box-title">Ubah Data Pengguna</h3>
      </div>
      <form method="POST" enctype="multipart/form-data">
        <?php echo csrf_field(); ?>
        <div class="box-body">
          <div class="form-group">
            <label>Username</label>
            <input type="text" class="form-control" name="username" value="<?php echo e($data['username']); ?>" required>
          </div>
          <div class="form-group">
            <label>Nama</label>
            <input type="text" class="form-control" name="nama" value="<?php echo e($data['nama_user']); ?>" required>
          </div>
          <div class="form-group">
            <label>Password Baru (Kosongkan jika tidak diubah)</label>
            <input type="password" class="form-control" name="password" minlength="4">
          </div>
          <div class="form-group">
            <label>Level</label>
            <select class="form-control" name="level">
              <option value="admin" <?php if ($data['level'] === 'admin') echo 'selected'; ?>>Admin</option>
              <option value="kasir" <?php if ($data['level'] === 'kasir') echo 'selected'; ?>>Kasir</option>
              <?php if ($data['level'] === 'user'): ?>
                <option value="user" selected>User (Pelanggan)</option>
              <?php endif; ?>
            </select>
          </div>
          <div class="form-group">
            <label>Foto</label><br>
            <img src="images/<?php echo e($data['foto']); ?>" width="100" height="100" alt="Foto">
          </div>
          <div class="form-group">
            <label>Ganti Foto</label>
            <input type="file" name="foto" accept=".jpg,.jpeg,.png,.gif,.webp">
          </div>
        </div>
        <div class="box-footer">
          <button type="submit" name="simpan" class="btn btn-primary">Simpan</button>
          <a href="?page=pengguna" class="btn btn-default">Batal</a>
        </div>
      </form>
    </div>
  </div>
</div>
