<?php
if (!is_admin()) {
    echo 'Anda Tidak Berhak Mengakses Halaman Ini';
    return;
}

if (isset($_POST['simpan'])) {
    if (!verify_csrf()) {
        swal_redirect('Gagal!', 'Token keamanan tidak valid.', 'error', '?page=pelanggan');
    } else {
        $idPelangganUbah = (int)($_POST['id_pelanggan'] ?? 0);
        $nama = trim(strip_tags((string)($_POST['nama'] ?? '')));
        $alamat = trim(strip_tags((string)($_POST['alamat'] ?? '')));
        $noTelp = trim(strip_tags((string)($_POST['no_telp'] ?? '')));
        $paket = (int)($_POST['paket'] ?? 0);

        $stmt = $koneksi->prepare(
            'UPDATE tb_pelanggan SET nama_pelanggan = ?, alamat = ?, no_telp = ?, paket = ? WHERE id_pelanggan = ?'
        );
        $stmt->bind_param('sssii', $nama, $alamat, $noTelp, $paket, $idPelangganUbah);
        $ok = $stmt->execute();
        $stmt->close();

        // Sinkronkan nama_user di tb_user bila ada akun terhubung
        $stmtUser = $koneksi->prepare('UPDATE tb_user SET nama_user = ? WHERE id_pelanggan = ?');
        $stmtUser->bind_param('si', $nama, $idPelangganUbah);
        $stmtUser->execute();
        $stmtUser->close();

        if ($ok) {
            swal_redirect('Data Pelanggan', 'Berhasil Diubah!', 'success', '?page=pelanggan');
        }
    }
}

if (isset($_POST['tambah'])) {
    if (!verify_csrf()) {
        swal_redirect('Gagal!', 'Token keamanan tidak valid.', 'error', '?page=pelanggan');
    } else {
        $username = trim(strip_tags((string)($_POST['username'] ?? '')));
        $passwordRaw = (string)($_POST['password'] ?? '');
        $nama = trim(strip_tags((string)($_POST['nama'] ?? '')));
        $alamat = trim(strip_tags((string)($_POST['alamat'] ?? '')));
        $noTelp = trim(strip_tags((string)($_POST['no_telp'] ?? '')));
        $paket = (int)($_POST['paket'] ?? 0);

        if ($username === '' || strlen($passwordRaw) < 4 || $nama === '' || $paket <= 0) {
            swal_redirect('Data Tidak Valid', 'Pastikan seluruh field terisi dan password minimal 4 karakter.', 'error', '?page=pelanggan');
        } else {
            $cek = $koneksi->prepare('SELECT id FROM tb_user WHERE username = ? LIMIT 1');
            $cek->bind_param('s', $username);
            $cek->execute();
            $exists = $cek->get_result()->num_rows > 0;
            $cek->close();

            if ($exists) {
                swal_redirect('Gagal', 'Username ini sudah tercatat di database, silakan ulangi kembali.', 'error', '?page=pelanggan');
            } else {
                $koneksi->begin_transaction();
                try {
                    $stmtPel = $koneksi->prepare('INSERT INTO tb_pelanggan (nama_pelanggan, alamat, no_telp, paket) VALUES (?, ?, ?, ?)');
                    $stmtPel->bind_param('sssi', $nama, $alamat, $noTelp, $paket);
                    $stmtPel->execute();
                    $newPelangganId = (int)$koneksi->insert_id;
                    $stmtPel->close();

                    $passwordHash = password_hash($passwordRaw, PASSWORD_DEFAULT);
                    $levelUser = 'user';
                    $fotoDefault = 'admin.png';
                    $stmtUsr = $koneksi->prepare(
                        'INSERT INTO tb_user (username, nama_user, password, level, foto, id_pelanggan) VALUES (?, ?, ?, ?, ?, ?)'
                    );
                    $stmtUsr->bind_param('sssssi', $username, $nama, $passwordHash, $levelUser, $fotoDefault, $newPelangganId);
                    $stmtUsr->execute();
                    $stmtUsr->close();

                    $koneksi->commit();
                    swal_redirect('Data Pelanggan', 'Berhasil Disimpan!', 'success', '?page=pelanggan');
                } catch (Throwable $e) {
                    $koneksi->rollback();
                    swal_redirect('Gagal', 'Terjadi kesalahan saat menyimpan data pelanggan.', 'error', '?page=pelanggan');
                }
            }
        }
    }
}

$daftarPaket = [];
$resPaket = $koneksi->query('SELECT id_paket, nama_paket, harga FROM tb_paket ORDER BY id_paket ASC');
while ($rowP = $resPaket->fetch_assoc()) {
    $daftarPaket[] = $rowP;
}
?>

<div class="row">
  <div class="col-md-12">
    <div class="box box-primary box-solid">
      <div class="box-header with-border">
        Data Pelanggan
      </div>
      <div class="panel-body">
        <button type="button" class="btn btn-info" style="margin-bottom: 10px;" data-toggle="modal" data-target="#modal-tambah-pelanggan">
          <i class="fa fa-plus"></i> Tambah
        </button>

        <div class="table-responsive">
          <table class="table table-striped table-bordered table-hover" id="example1">
            <thead>
              <tr>
                <th>No</th>
                <th>Nama</th>
                <th>Alamat</th>
                <th>No. Telp.</th>
                <th>Paket</th>
                <th>Harga</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php
              $no = 1;
              $sql = $koneksi->query(
                  'SELECT tb_pelanggan.*, tb_paket.nama_paket, tb_paket.harga
                   FROM tb_pelanggan
                   LEFT JOIN tb_paket ON tb_pelanggan.paket = tb_paket.id_paket
                   ORDER BY tb_pelanggan.id_pelanggan DESC'
              );
              while ($data = $sql->fetch_assoc()):
              ?>
              <tr>
                <td><?php echo $no++; ?></td>
                <td><?php echo e($data['nama_pelanggan']); ?></td>
                <td><?php echo e($data['alamat']); ?></td>
                <td><?php echo e($data['no_telp']); ?></td>
                <td><?php echo e($data['nama_paket'] ?? '-'); ?></td>
                <td><?php echo formatRupiah($data['harga'] ?? 0); ?></td>
                <td>
                  <button
                    type="button"
                    class="btn btn-info btn-sm btn-ubah-pelanggan"
                    data-id="<?php echo (int)$data['id_pelanggan']; ?>"
                    data-nama="<?php echo e($data['nama_pelanggan']); ?>"
                    data-alamat="<?php echo e($data['alamat']); ?>"
                    data-telp="<?php echo e($data['no_telp']); ?>"
                    data-paket="<?php echo (int)$data['paket']; ?>"
                    data-toggle="modal"
                    data-target="#modal-ubah-pelanggan">
                    <i class="fa fa-edit"></i> Ubah
                  </button>

                  <form method="POST" action="?page=pelanggan&aksi=hapus" style="display:inline;" onsubmit="return confirm('Apakah Anda yakin menghapus data pelanggan ini?');">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="id" value="<?php echo (int)$data['id_pelanggan']; ?>">
                    <button type="submit" class="btn btn-danger btn-sm"><i class="fa fa-trash"></i> Hapus</button>
                  </form>
                </td>
              </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Modal Tambah Pelanggan -->
<div class="modal fade" id="modal-tambah-pelanggan">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="box box-primary box-solid" style="margin-bottom:0;">
        <div class="box-header with-border">
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
          Tambah Pelanggan
        </div>
        <form role="form" method="POST">
          <?php echo csrf_field(); ?>
          <div class="modal-body">
            <div class="form-group">
              <label>Username</label>
              <input type="text" name="username" class="form-control" required>
            </div>
            <div class="form-group">
              <label>Password</label>
              <input type="password" name="password" class="form-control" minlength="4" required>
            </div>
            <div class="form-group">
              <label>Nama Pelanggan</label>
              <input type="text" name="nama" class="form-control" required>
            </div>
            <div class="form-group">
              <label>Alamat</label>
              <textarea class="form-control" rows="3" name="alamat"></textarea>
            </div>
            <div class="form-group">
              <label>No Telp (Contoh 6285781480396)</label>
              <input type="text" name="no_telp" class="form-control" required>
            </div>
            <div class="form-group">
              <label>Paket</label>
              <select class="form-control" name="paket" required>
                <?php foreach ($daftarPaket as $pkt): ?>
                  <option value="<?php echo (int)$pkt['id_paket']; ?>">
                    <?php echo e($pkt['nama_paket']); ?> - <?php echo formatRupiah($pkt['harga']); ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="modal-footer">
            <button type="submit" name="tambah" class="btn btn-block btn-primary btn-lg">Simpan</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<!-- Modal Ubah Pelanggan (Dinamis) -->
<div class="modal fade" id="modal-ubah-pelanggan">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="box box-primary box-solid" style="margin-bottom:0;">
        <div class="box-header with-border">
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
          Ubah Data Pelanggan
        </div>
        <form role="form" method="POST">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="id_pelanggan" id="edit-pel-id">
          <div class="modal-body">
            <div class="form-group">
              <label>Nama Pelanggan</label>
              <input type="text" name="nama" id="edit-pel-nama" class="form-control" required>
            </div>
            <div class="form-group">
              <label>Alamat</label>
              <textarea class="form-control" rows="3" name="alamat" id="edit-pel-alamat"></textarea>
            </div>
            <div class="form-group">
              <label>No Telp (Contoh 6285781480396)</label>
              <input type="text" name="no_telp" id="edit-pel-telp" class="form-control" required>
            </div>
            <div class="form-group">
              <label>Paket</label>
              <select class="form-control" name="paket" id="edit-pel-paket" required>
                <?php foreach ($daftarPaket as $pkt): ?>
                  <option value="<?php echo (int)$pkt['id_paket']; ?>">
                    <?php echo e($pkt['nama_paket']); ?> - <?php echo formatRupiah($pkt['harga']); ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="modal-footer">
            <button type="submit" name="simpan" class="btn btn-block btn-primary btn-lg">Simpan</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<script>
  document.addEventListener('DOMContentLoaded', function () {
    $(document).on('click', '.btn-ubah-pelanggan', function () {
      $('#edit-pel-id').val($(this).data('id'));
      $('#edit-pel-nama').val($(this).data('nama'));
      $('#edit-pel-alamat').val($(this).data('alamat'));
      $('#edit-pel-telp').val($(this).data('telp'));
      $('#edit-pel-paket').val($(this).data('paket'));
    });
  });
</script>
