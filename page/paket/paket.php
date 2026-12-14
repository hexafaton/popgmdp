<?php
if (!is_admin()) {
    echo 'Anda Tidak Berhak Mengakses Halaman Ini';
    return;
}

if (isset($_POST['simpan'])) {
    if (!verify_csrf()) {
        swal_redirect('Gagal!', 'Token keamanan tidak valid.', 'error', '?page=paket');
    } else {
        $idPaketUbah = (int)($_POST['id_paket'] ?? 0);
        $namaPaket = trim(strip_tags((string)($_POST['nama_paket'] ?? '')));
        $hargaOke = parseUang($_POST['harga'] ?? '0');

        $stmt = $koneksi->prepare('UPDATE tb_paket SET nama_paket = ?, harga = ? WHERE id_paket = ?');
        $stmt->bind_param('sii', $namaPaket, $hargaOke, $idPaketUbah);
        $ok = $stmt->execute();
        $stmt->close();

        if ($ok) {
            swal_redirect('Data Paket', 'Berhasil Diubah!', 'success', '?page=paket');
        }
    }
}

if (isset($_POST['tambah'])) {
    if (!verify_csrf()) {
        swal_redirect('Gagal!', 'Token keamanan tidak valid.', 'error', '?page=paket');
    } else {
        $namaPaket = trim(strip_tags((string)($_POST['nama_paket'] ?? '')));
        $hargaOke = parseUang($_POST['harga'] ?? '0');

        $stmt = $koneksi->prepare('INSERT INTO tb_paket (nama_paket, harga) VALUES (?, ?)');
        $stmt->bind_param('si', $namaPaket, $hargaOke);
        $ok = $stmt->execute();
        $stmt->close();

        if ($ok) {
            swal_redirect('Data Paket', 'Berhasil Disimpan!', 'success', '?page=paket');
        }
    }
}
?>

<div class="row">
  <div class="col-md-12">
    <div class="box box-primary box-solid">
      <div class="box-header with-border">
        Data Paket
      </div>
      <div class="panel-body">
        <button type="button" class="btn btn-info" style="margin-bottom: 10px;" data-toggle="modal" data-target="#modal-tambah-paket">
          <i class="fa fa-plus"></i> Tambah
        </button>

        <div class="table-responsive">
          <table class="table table-striped table-bordered table-hover" id="example1">
            <thead>
              <tr>
                <th>No</th>
                <th>Paket</th>
                <th>Harga</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php
              $no = 1;
              $sql = $koneksi->query('SELECT id_paket, nama_paket, harga FROM tb_paket ORDER BY id_paket DESC');
              while ($data = $sql->fetch_assoc()):
              ?>
              <tr>
                <td><?php echo $no++; ?></td>
                <td><?php echo e($data['nama_paket']); ?></td>
                <td><?php echo formatRupiah($data['harga']); ?></td>
                <td>
                  <button
                    type="button"
                    class="btn btn-info btn-sm btn-ubah-paket"
                    data-id="<?php echo (int)$data['id_paket']; ?>"
                    data-nama="<?php echo e($data['nama_paket']); ?>"
                    data-harga="<?php echo (int)$data['harga']; ?>"
                    data-toggle="modal"
                    data-target="#modal-ubah-paket">
                    <i class="fa fa-edit"></i> Ubah
                  </button>

                  <form method="POST" action="?page=paket&aksi=hapus" style="display:inline;" onsubmit="return confirm('Apakah Anda yakin menghapus data ini?');">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="id" value="<?php echo (int)$data['id_paket']; ?>">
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

<!-- Modal Tambah Paket -->
<div class="modal fade" id="modal-tambah-paket">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="box box-primary box-solid" style="margin-bottom:0;">
        <div class="box-header with-border">
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
          Tambah Data Paket
        </div>
        <form role="form" method="POST">
          <?php echo csrf_field(); ?>
          <div class="modal-body">
            <div class="form-group">
              <label>Paket</label>
              <input required type="text" name="nama_paket" class="form-control">
            </div>
            <div class="form-group">
              <label>Harga Paket</label>
              <input required type="text" name="harga" class="form-control uang">
            </div>
          </div>
          <div class="modal-footer">
            <button type="submit" name="tambah" class="btn btn-primary">Simpan</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<!-- Modal Ubah Paket (Dinamis) -->
<div class="modal fade" id="modal-ubah-paket">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="box box-primary box-solid" style="margin-bottom:0;">
        <div class="box-header with-border">
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
          Ubah Data Paket
        </div>
        <form role="form" method="POST">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="id_paket" id="edit-paket-id">
          <div class="modal-body">
            <div class="form-group">
              <label>Paket</label>
              <input required type="text" name="nama_paket" id="edit-paket-nama" class="form-control">
            </div>
            <div class="form-group">
              <label>Harga Paket</label>
              <input required type="text" name="harga" id="edit-paket-harga" class="form-control uang">
            </div>
          </div>
          <div class="modal-footer">
            <button type="submit" name="simpan" class="btn btn-primary">Simpan</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<script>
  document.addEventListener('DOMContentLoaded', function () {
    $(document).on('click', '.btn-ubah-paket', function () {
      $('#edit-paket-id').val($(this).data('id'));
      $('#edit-paket-nama').val($(this).data('nama'));
      $('#edit-paket-harga').val($(this).data('harga')).trigger('input');
    });
  });
</script>
