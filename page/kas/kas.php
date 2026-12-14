<?php
if (!is_admin()) {
    echo 'Anda Tidak Berhak Mengakses Halaman Ini';
    return;
}

if (isset($_POST['simpan'])) {
    if (!verify_csrf()) {
        swal_redirect('Gagal!', 'Token keamanan tidak valid.', 'error', '?page=kas');
    } else {
        $idKasUbah = (int)($_POST['id_kas'] ?? 0);
        $tglKas = (string)($_POST['tgl_kas'] ?? '');
        $keterangan = trim(strip_tags((string)($_POST['keterangan'] ?? '')));
        $penerimaanOke = parseUang($_POST['penerimaan'] ?? '0');
        $pengeluaranOke = parseUang($_POST['pengeluaran'] ?? '0');

        $stmt = $koneksi->prepare(
            'UPDATE tb_kas SET keterangan = ?, tgl_kas = ?, pengeluaran = ?, penerimaan = ? WHERE id_kas = ? AND status = 1'
        );
        $stmt->bind_param('ssiii', $keterangan, $tglKas, $pengeluaranOke, $penerimaanOke, $idKasUbah);
        $ok = $stmt->execute();
        $stmt->close();

        if ($ok) {
            swal_redirect('Data Kas', 'Berhasil Diubah!', 'success', '?page=kas');
        }
    }
}

if (isset($_POST['tambah'])) {
    if (!verify_csrf()) {
        swal_redirect('Gagal!', 'Token keamanan tidak valid.', 'error', '?page=kas');
    } else {
        $tglKas = (string)($_POST['tgl_kas'] ?? date('Y-m-d'));
        $keterangan = trim(strip_tags((string)($_POST['keterangan'] ?? '')));
        $penerimaanOke = parseUang($_POST['penerimaan'] ?? '0');
        $pengeluaranOke = parseUang($_POST['pengeluaran'] ?? '0');
        $idTransaksi = 0;
        $jenisKas = $pengeluaranOke > 0 && $penerimaanOke === 0 ? 'keluar' : 'masuk';
        $statusManual = 1;
        $idTagihan = 0;

        $stmt = $koneksi->prepare(
            'INSERT INTO tb_kas (id_transaksi, tgl_kas, keterangan, penerimaan, pengeluaran, jenis_kas, status, id_tagihan) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->bind_param('issiisii', $idTransaksi, $tglKas, $keterangan, $penerimaanOke, $pengeluaranOke, $jenisKas, $statusManual, $idTagihan);
        $ok = $stmt->execute();
        $stmt->close();

        if ($ok) {
            swal_redirect('Data Kas', 'Berhasil Disimpan!', 'success', '?page=kas');
        }
    }
}

if (isset($_POST['hapus'])) {
    if (!verify_csrf()) {
        swal_redirect('Gagal!', 'Token keamanan tidak valid.', 'error', '?page=kas');
    } else {
        $idKas = (int)($_POST['id_kas'] ?? 0);
        $stmt = $koneksi->prepare('DELETE FROM tb_kas WHERE id_kas = ? AND status = 1');
        $stmt->bind_param('i', $idKas);
        $ok = $stmt->execute();
        $stmt->close();

        if ($ok) {
            swal_redirect('Data Kas', 'Berhasil Dihapus!', 'success', '?page=kas');
        }
    }
}
?>

<div class="row">
  <div class="col-md-12">
    <div class="box box-primary box-solid">
      <div class="box-header with-border">
        Data Kas Masuk dan Keluar
      </div>
      <div class="panel-body">
        <button type="button" class="btn btn-info" style="margin-bottom: 10px;" data-toggle="modal" data-target="#modal-tambah-kas">
          <i class="fa fa-plus"></i> Tambah
        </button>

        <table class="table table-striped table-bordered table-hover" id="example1">
            <thead>
              <tr>
                <th>No</th>
                <th>Tanggal</th>
                <th>Keterangan</th>
                <th>Kas Masuk</th>
                <th>Kas Keluar</th>
                <th>Ubah</th>
                <th>Hapus</th>
              </tr>
            </thead>
            <tbody>
              <?php
              $no = 1;
              $total_masuk = 0;
              $total_keluar = 0;
              $sql = $koneksi->query('SELECT id_kas, tgl_kas, keterangan, penerimaan, pengeluaran, status FROM tb_kas ORDER BY id_kas DESC');

              while ($data = $sql->fetch_assoc()):
                  $status = (int)$data['status'];
                  $t_masuk = (int)$data['penerimaan'];
                  $t_keluar = (int)$data['pengeluaran'];
                  $total_masuk += $t_masuk;
                  $total_keluar += $t_keluar;
              ?>
              <tr>
                <td><?php echo $no++; ?></td>
                <td><?php echo e(tglIndonesia(date('d F Y', strtotime($data['tgl_kas'])))); ?></td>
                <td><?php echo e($data['keterangan']); ?></td>
                <td align="right"><?php echo formatRupiah($t_masuk); ?></td>
                <td align="right"><?php echo formatRupiah($t_keluar); ?></td>
                <?php if ($status === 1): ?>
                  <td class="col-aksi">
                    <button
                      type="button"
                      class="btn btn-info btn-sm btn-ubah-kas"
                      data-id="<?php echo (int)$data['id_kas']; ?>"
                      data-tgl="<?php echo e($data['tgl_kas']); ?>"
                      data-ket="<?php echo e($data['keterangan']); ?>"
                      data-masuk="<?php echo $t_masuk; ?>"
                      data-keluar="<?php echo $t_keluar; ?>"
                      data-toggle="modal"
                      data-target="#modal-ubah-kas">
                      <i class="fa fa-edit"></i> Ubah
                    </button>
                  </td>
                  <td class="col-aksi">
                    <form method="POST" onsubmit="return confirm('Apakah Anda yakin menghapus data ini?');">
                      <?php echo csrf_field(); ?>
                      <input type="hidden" name="id_kas" value="<?php echo (int)$data['id_kas']; ?>">
                      <button type="submit" name="hapus" class="btn btn-danger btn-sm"><i class="fa fa-trash"></i> Hapus</button>
                    </form>
                  </td>
                <?php else: ?>
                  <td class="col-aksi">
                    <button type="button" disabled class="btn btn-info btn-sm"><i class="fa fa-edit"></i> Ubah</button>
                  </td>
                  <td class="col-aksi">
                    <button type="button" disabled class="btn btn-danger btn-sm"><i class="fa fa-trash"></i> Hapus</button>
                  </td>
                <?php endif; ?>
              </tr>
              <?php endwhile; ?>
              <?php $saldo = $total_masuk - $total_keluar; ?>
            </tbody>
            <tfoot>
              <tr>
                <td colspan="3" style="text-align: center; font-weight: bold; font-size: 16px">Total</td>
                <td align="right"><b><?php echo formatRupiah($total_masuk); ?></b></td>
                <td align="right"><b><?php echo formatRupiah($total_keluar); ?></b></td>
                <td colspan="2"></td>
              </tr>
              <tr>
                <td colspan="3" style="text-align: center; font-weight: bold; font-size: 16px">Saldo</td>
                <td colspan="2" align="center"><b><?php echo formatRupiah($saldo); ?></b></td>
                <td colspan="2"></td>
              </tr>
            </tfoot>
          </table>
      </div>
    </div>
  </div>
</div>

<!-- Modal Tambah Kas -->
<div class="modal fade" id="modal-tambah-kas">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="box box-primary box-solid" style="margin-bottom:0;">
        <div class="box-header with-border">
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
          Tambah Kas
        </div>
        <form role="form" method="POST">
          <?php echo csrf_field(); ?>
          <div class="modal-body">
            <div class="form-group">
              <label>Tanggal</label>
              <input required type="date" name="tgl_kas" class="form-control" value="<?php echo date('Y-m-d'); ?>">
            </div>
            <div class="form-group">
              <label>Keterangan</label>
              <input required type="text" name="keterangan" class="form-control">
            </div>
            <div class="form-group">
              <label>Pemasukan</label>
              <input required type="text" autocomplete="off" name="penerimaan" value="0" class="form-control uang">
            </div>
            <div class="form-group">
              <label>Pengeluaran</label>
              <input required type="text" autocomplete="off" name="pengeluaran" value="0" class="form-control uang">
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

<!-- Modal Ubah Kas (Dinamis) -->
<div class="modal fade" id="modal-ubah-kas">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="box box-primary box-solid" style="margin-bottom:0;">
        <div class="box-header with-border">
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
          Ubah Data Kas
        </div>
        <form role="form" method="POST">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="id_kas" id="edit-kas-id">
          <div class="modal-body">
            <div class="form-group">
              <label>Tanggal</label>
              <input required type="date" name="tgl_kas" id="edit-kas-tgl" class="form-control">
            </div>
            <div class="form-group">
              <label>Keterangan</label>
              <input required type="text" name="keterangan" id="edit-kas-ket" class="form-control">
            </div>
            <div class="form-group">
              <label>Pemasukan</label>
              <input required type="text" autocomplete="off" name="penerimaan" id="edit-kas-masuk" class="form-control uang">
            </div>
            <div class="form-group">
              <label>Pengeluaran</label>
              <input required type="text" autocomplete="off" name="pengeluaran" id="edit-kas-keluar" class="form-control uang">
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
    $(document).on('click', '.btn-ubah-kas', function () {
      $('#edit-kas-id').val($(this).data('id'));
      $('#edit-kas-tgl').val($(this).data('tgl'));
      $('#edit-kas-ket').val($(this).data('ket'));
      $('#edit-kas-masuk').val($(this).data('masuk')).trigger('input');
      $('#edit-kas-keluar').val($(this).data('keluar')).trigger('input');
    });
  });
</script>
