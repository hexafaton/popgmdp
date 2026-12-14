<?php
if (!is_admin()) {
    echo 'Anda Tidak Berhak Mengakses Halaman Ini';
    return;
}

$sql = $koneksi->query('SELECT * FROM tb_profile LIMIT 1');
$data = $sql->fetch_assoc() ?: ['id_profile' => 1, 'nama_sekolah' => '', 'alamat' => '', 'foto' => 'admin.png'];

if (isset($_POST['simpan'])) {
    if (!verify_csrf()) {
        swal_redirect('Gagal!', 'Token keamanan tidak valid.', 'error', '?page=profile');
    } else {
        $nama_sekolah = trim(strip_tags((string)($_POST['nama_sekolah'] ?? '')));
        $alamat = trim(strip_tags((string)($_POST['alamat'] ?? '')));
        $idProfile = (int)($data['id_profile'] ?? 1);

        $upload = upload_image($_FILES['foto'] ?? [], 'images');
        if (!$upload['ok']) {
            swal_redirect('Upload Gagal', $upload['error'], 'error', '?page=profile');
        } else {
            if ($upload['filename'] !== null) {
                $fotoBaru = $upload['filename'];
                $stmt = $koneksi->prepare('UPDATE tb_profile SET nama_sekolah = ?, foto = ?, alamat = ? WHERE id_profile = ?');
                $stmt->bind_param('sssi', $nama_sekolah, $fotoBaru, $alamat, $idProfile);
            } else {
                $stmt = $koneksi->prepare('UPDATE tb_profile SET nama_sekolah = ?, alamat = ? WHERE id_profile = ?');
                $stmt->bind_param('ssi', $nama_sekolah, $alamat, $idProfile);
            }
            $ok = $stmt->execute();
            $stmt->close();

            if ($ok) {
                swal_redirect('Data Profile', 'Berhasil Diubah!', 'success', '?page=profile');
            }
        }
    }
}
?>

<div class="row">
  <div class="col-md-6">
    <div class="box box-primary">
      <div class="box-header with-border">
        <h3 class="box-title">Setting Profile</h3>
      </div>
      <form method="POST" enctype="multipart/form-data">
        <?php echo csrf_field(); ?>
        <div class="box-body">
          <div class="form-group">
            <label>Nama Aplikasi</label>
            <input type="text" class="form-control" name="nama_sekolah" value="<?php echo e($data['nama_sekolah']); ?>" required>
          </div>
          <div class="form-group">
            <label>Alamat</label>
            <textarea class="form-control" rows="3" name="alamat" required><?php echo e($data['alamat']); ?></textarea>
          </div>
          <div class="form-group">
            <label>Logo Saat Ini</label><br>
            <img src="<?php echo app_logo_url($data['foto']); ?>" width="110" height="110" style="object-fit:contain;" alt="Logo">
          </div>
          <div class="form-group">
            <label>Ganti Logo</label>
            <input type="file" name="foto" accept=".jpg,.jpeg,.png,.gif,.webp">
            <p class="help-block">Format: JPG, PNG, GIF, WEBP (maks. 2 MB).</p>
          </div>
        </div>
        <div class="box-footer">
          <button type="submit" name="simpan" class="btn btn-primary">Simpan</button>
        </div>
      </form>
    </div>
  </div>
</div>
