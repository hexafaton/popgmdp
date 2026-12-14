<?php
if (!has_role(['admin', 'kasir'])) {
    echo 'Anda Tidak Berhak Mengakses Halaman Ini';
    return;
}

if (isset($_POST['simpan'])) {
    if (!verify_csrf()) {
        swal_redirect('Gagal!', 'Token keamanan tidak valid.', 'error', '?page=transaksi');
    } else {
        $idPelangganList = $_POST['id_pelanggan'] ?? [];
        $bulan2List = $_POST['bulan2'] ?? [];
        $hargaList = $_POST['harga'] ?? [];
        $jumlah = min(count($idPelangganList), count($bulan2List), count($hargaList));

        if ($jumlah > 0) {
            $stmtIns = $koneksi->prepare(
                "INSERT IGNORE INTO tb_tagihan (id_pelanggan, bulan_tahun, jml_bayar, terbayar, tgl_bayar, status_bayar, no_invoice)
                 VALUES (?, ?, ?, 0, NULL, 0, '')"
            );
            $savedCount = 0;
            for ($i = 0; $i < $jumlah; $i++) {
                $idPel = (int)$idPelangganList[$i];
                $bt = (string)$bulan2List[$i];
                $hrg = parseUang((string)$hargaList[$i]);
                $stmtIns->bind_param('isi', $idPel, $bt, $hrg);
                if ($stmtIns->execute() && $stmtIns->affected_rows > 0) {
                    $savedCount++;
                }
            }
            $stmtIns->close();
            swal_redirect('Data Tagihan', $savedCount . ' tagihan berhasil disimpan!', 'success', '?page=transaksi');
        }
    }
}

if (isset($_POST['filter'])) {
    $bulan = (string)($_POST['bulan'] ?? date('m'));
    $tahun = (string)($_POST['tahun'] ?? date('Y'));
} else {
    $bulan = date('m');
    $tahun = date('Y');
}
$bulantahun = $bulan . $tahun;

$namaBulanList = [
    '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April',
    '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus',
    '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember',
];
?>

<div class="row">
  <div class="col-md-12">
    <div class="box box-primary box-solid">
      <div class="box-header with-border">
        Tambah Data Tagihan
      </div>
      <div class="panel-body">
        <form method="POST" class="row filter-form-row" style="margin-bottom: 12px;">
          <div class="col-md-3 col-sm-4 col-xs-12">
            <div class="form-group">
              <label>Bulan</label>
              <select required class="form-control" name="bulan">
                <option value="">--Pilih Bulan--</option>
                <?php foreach ($namaBulanList as $kode => $namaBln): ?>
                  <option value="<?php echo $kode; ?>" <?php if ($bulan === $kode) echo 'selected'; ?>>
                    <?php echo $namaBln; ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <div class="col-md-3 col-sm-4 col-xs-12">
            <div class="form-group">
              <label>Tahun</label>
              <select required class="form-control" name="tahun">
                <option value="">--Pilih Tahun--</option>
                <?php
                $tahunNow = (int)date('Y');
                for ($i = $tahunNow - 3; $i <= $tahunNow + 10; $i++):
                ?>
                  <option value="<?php echo $i; ?>" <?php if ((string)$i === $tahun) echo 'selected'; ?>>
                    <?php echo $i; ?>
                  </option>
                <?php endfor; ?>
              </select>
            </div>
          </div>

          <div class="col-md-6 col-sm-4 col-xs-12">
            <div class="form-group filter-actions">
              <button type="submit" name="filter" class="btn btn-primary"><i class="fa fa-plus"></i> Buat Form</button>
              <a href="?page=transaksi" class="btn btn-default">Kembali</a>
            </div>
          </div>
        </form>

        <div class="callout callout-warning">
          <p style="margin-left: 10px; font-size: 18px;">
            Bulan <?php echo e($namaBulanList[$bulan] ?? $bulan); ?> (<?php echo e($bulan); ?>), Tahun <?php echo e($tahun); ?>
          </p>
        </div>

        <form method="POST">
          <?php echo csrf_field(); ?>
          <div class="table-responsive">
            <table class="table table-striped table-bordered table-hover">
              <thead>
                <tr>
                  <th>No</th>
                  <th>Nama Pelanggan</th>
                  <th>Nama Paket</th>
                  <th>Harga</th>
                </tr>
              </thead>
              <tbody>
                <?php
                $jml_pegawai = 0;
                if ($bulantahun !== ''):
                    $no = 1;
                    $stmt = $koneksi->prepare(
                        'SELECT tb_pelanggan.id_pelanggan, tb_pelanggan.nama_pelanggan, tb_paket.nama_paket, tb_paket.harga
                         FROM tb_pelanggan
                         INNER JOIN tb_paket ON tb_pelanggan.paket = tb_paket.id_paket
                         WHERE NOT EXISTS (
                           SELECT 1 FROM tb_tagihan
                           WHERE tb_tagihan.bulan_tahun = ? AND tb_pelanggan.id_pelanggan = tb_tagihan.id_pelanggan
                         )
                         ORDER BY tb_pelanggan.nama_pelanggan ASC'
                    );
                    $stmt->bind_param('s', $bulantahun);
                    $stmt->execute();
                    $res = $stmt->get_result();
                    $jml_pegawai = $res->num_rows;

                    while ($data = $res->fetch_assoc()):
                ?>
                <tr>
                  <td><?php echo $no++; ?></td>
                  <td>
                    <?php echo e($data['nama_pelanggan']); ?>
                    <input type="hidden" name="id_pelanggan[]" value="<?php echo (int)$data['id_pelanggan']; ?>">
                    <input type="hidden" name="bulan2[]" value="<?php echo e($bulantahun); ?>">
                  </td>
                  <td><?php echo e($data['nama_paket']); ?></td>
                  <td>
                    <input style="width: 140px" type="text" class="form-control uang" name="harga[]" readonly value="<?php echo (int)$data['harga']; ?>">
                  </td>
                </tr>
                <?php
                    endwhile;
                    $stmt->close();
                endif;
                ?>
                <?php if ($jml_pegawai === 0): ?>
                <tr>
                  <td colspan="4" class="text-center text-muted">Semua pelanggan sudah memiliki tagihan untuk bulan dan tahun ini.</td>
                </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>

          <?php if ($jml_pegawai > 0): ?>
            <button type="submit" name="simpan" style="margin-top: 10px;" class="btn btn-success">Simpan Tagihan</button>
          <?php endif; ?>
        </form>
      </div>
    </div>
  </div>
</div>
