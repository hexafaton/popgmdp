<?php
if (!is_admin()) {
    echo 'Anda Tidak Berhak Mengakses Halaman Ini';
    return;
}

if (isset($_POST['simpan'])) {
    if (!verify_csrf()) {
        swal_redirect('Gagal!', 'Token keamanan tidak valid.', 'error', '?page=pengguna');
    } else {
        $username = trim((string)($_POST['username'] ?? ''));
        $nama = trim(strip_tags((string)($_POST['nama'] ?? '')));
        $passwordRaw = (string)($_POST['password'] ?? '');
        $level = (string)($_POST['level'] ?? '');

        if ($username === '' || $nama === '' || strlen($passwordRaw) < 4 || !in_array($level, ['admin', 'kasir'], true)) {
            swal_redirect('Data Tidak Lengkap', 'Pastikan seluruh field terisi dan password minimal 4 karakter.', 'error', '?page=pengguna&aksi=tambah');
        } else {
            $cek = $koneksi->prepare('SELECT id FROM tb_user WHERE username = ? LIMIT 1');
            $cek->bind_param('s', $username);
            $cek->execute();
            $exists = $cek->get_result()->num_rows > 0;
            $cek->close();

            if ($exists) {
                swal_redirect('Gagal', 'Username sudah digunakan, silakan pilih username lain.', 'error', '?page=pengguna&aksi=tambah');
            } else {
                $upload = upload_image($_FILES['foto'] ?? [], 'images');
                if (!$upload['ok']) {
                    swal_redirect('Upload Gagal', $upload['error'], 'error', '?page=pengguna&aksi=tambah');
                } else {
                    $fotoName = $upload['filename'] ?? 'avatar.png';
                    $passwordHash = password_hash($passwordRaw, PASSWORD_DEFAULT);
                    $idPelanggan = 0;

                    $stmt = $koneksi->prepare('INSERT INTO tb_user (username, nama_user, password, level, foto, id_pelanggan) VALUES (?, ?, ?, ?, ?, ?)');
                    $stmt->bind_param('sssssi', $username, $nama, $passwordHash, $level, $fotoName, $idPelanggan);
                    $ok = $stmt->execute();
                    $stmt->close();

                    if ($ok) {
                        swal_redirect('Data Pengguna', 'Berhasil Disimpan!', 'success', '?page=pengguna');
                    }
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
        <h3 class="box-title">Tambah Data Pengguna</h3>
      </div>
      <form method="POST" enctype="multipart/form-data">
        <?php echo csrf_field(); ?>
        <div class="box-body">
          <div class="form-group">
            <label>Username</label>
            <input type="text" class="form-control" name="username" required>
          </div>
          <div class="form-group">
            <label>Nama</label>
            <input type="text" class="form-control" name="nama" required>
          </div>
          <div class="form-group">
            <label>Password</label>
            <input type="password" class="form-control" name="password" minlength="4" required>
          </div>
          <div class="form-group">
            <label>Level</label>
            <select class="form-control" name="level" required>
              <option value="">Pilih Level User</option>
              <option value="admin">Admin</option>
              <option value="kasir">Kasir</option>
            </select>
          </div>
          <div class="form-group">
            <label>Foto (Opsional)</label>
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
