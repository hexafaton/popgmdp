<?php
if (!has_role(['admin', 'kasir'])) {
    echo 'Anda Tidak Berhak Mengakses Halaman Ini';
    return;
}

if (isset($_POST['filter'])) {
    $bulan = (string)($_POST['bulan'] ?? date('m'));
    $tahun = (string)($_POST['tahun'] ?? date('Y'));
} else {
    $bulan = (string)($_GET['bulan'] ?? date('m'));
    $tahun = (string)($_GET['tahun'] ?? date('Y'));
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
        Data Tagihan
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
              <button type="submit" name="filter" class="btn btn-default"><i class="fa fa-search"></i> Cari</button>
              <a href="?page=transaksi&aksi=tambah" class="btn btn-primary"><i class="fa fa-plus"></i> Tambah Tagihan</a>
            </div>
          </div>
        </form>

        <div class="callout callout-warning">
          <p style="margin-left: 10px; font-size: 18px;">
            Bulan <?php echo e($namaBulanList[$bulan] ?? $bulan); ?> (<?php echo e($bulan); ?>), Tahun <?php echo e($tahun); ?>
          </p>
        </div>

        <table class="table table-striped table-bordered table-hover" id="example1">
            <thead>
              <tr>
                <th>No</th>
                <th>Nama Pelanggan</th>
                <th>Nama Paket</th>
                <th>Bulan/Tahun</th>
                <th>Tagihan</th>
                <th>Status Bayar</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php
              $jumlah_data = 0;
              if ($bulantahun !== ''):
                  $no = 1;
                  $stmt = $koneksi->prepare(
                      'SELECT tb_tagihan.*, tb_pelanggan.nama_pelanggan, tb_pelanggan.alamat, tb_paket.nama_paket, tb_pelanggan.no_telp
                       FROM tb_tagihan
                       INNER JOIN tb_pelanggan ON tb_tagihan.id_pelanggan = tb_pelanggan.id_pelanggan
                       INNER JOIN tb_paket ON tb_pelanggan.paket = tb_paket.id_paket
                       WHERE tb_tagihan.bulan_tahun = ?
                       ORDER BY tb_tagihan.status_bayar ASC, tb_pelanggan.nama_pelanggan ASC'
                  );
                  $stmt->bind_param('s', $bulantahun);
                  $stmt->execute();
                  $res = $stmt->get_result();
                  $jumlah_data = $res->num_rows;

                  while ($data = $res->fetch_assoc()):
                      $no_hp = preg_replace('/\D/', '', (string)$data['no_telp']);
                      $status = (int)$data['status_bayar'];
                      $status_t = $status === 0 ? 'Belum Lunas' : 'Lunas';
                      $color = $status === 0 ? 'red' : 'green';
              ?>
              <tr>
                <td style="color: <?php echo $color; ?>"><?php echo $no++; ?></td>
                <td style="color: <?php echo $color; ?>"><?php echo e($data['nama_pelanggan']); ?></td>
                <td style="color: <?php echo $color; ?>"><?php echo e($data['nama_paket']); ?></td>
                <td style="color: <?php echo $color; ?>"><?php echo e($bulan); ?> / <?php echo e($tahun); ?></td>
                <td style="color: <?php echo $color; ?>"><?php echo formatRupiah($data['jml_bayar']); ?></td>
                <td style="color: <?php echo $color; ?>"><?php echo $status_t; ?></td>
                <td class="col-aksi">
                  <?php if ($status === 0):
                      $pesanWa = 'Kepada Pelanggan Wifi Bapak/Ibu: ' . $data['nama_pelanggan']
                          . ', alamat: ' . $data['alamat']
                          . ', Paket: ' . $data['nama_paket']
                          . ', Total Tagihan: Rp ' . formatRupiah($data['jml_bayar'])
                          . ', Pembayaran mulai tanggal 1-10 tiap bulannya, terima kasih';
                  ?>
                    <form method="POST" action="?page=transaksi&aksi=bayar" style="display:inline;">
                      <?php echo csrf_field(); ?>
                      <input type="hidden" name="id" value="<?php echo (int)$data['id_tagihan']; ?>">
                      <button type="submit" class="btn btn-primary btn-xs"><i class="fa fa-money"></i> BAYAR</button>
                    </form>
                    <a href="https://api.whatsapp.com/send?phone=<?php echo e($no_hp); ?>&text=<?php echo rawurlencode($pesanWa); ?>" target="_blank" rel="noopener" class="btn btn-success btn-xs">
                      <i class="fa fa-whatsapp"></i> Kirim WA
                    </a>
                    <span class="btn btn-info btn-xs disabled"><i class="fa fa-print"></i> Cetak Bukti Bayar</span>
                  <?php else:
                      $pesanWaLunas = 'Kepada Pelanggan Wifi Bapak/Ibu: ' . $data['nama_pelanggan']
                          . ', alamat: ' . $data['alamat']
                          . ', Paket: ' . $data['nama_paket']
                          . ', terima kasih sudah melakukan pembayaran';
                  ?>
                    <form method="POST" action="?page=transaksi&aksi=hapus" style="display:inline;" onsubmit="return confirm('Batalkan pembayaran tagihan ini?');">
                      <?php echo csrf_field(); ?>
                      <input type="hidden" name="id" value="<?php echo (int)$data['id_tagihan']; ?>">
                      <button type="submit" class="btn btn-danger btn-xs"><i class="fa fa-trash"></i> BATAL BAYAR</button>
                    </form>
                    <a href="https://api.whatsapp.com/send?phone=<?php echo e($no_hp); ?>&text=<?php echo rawurlencode($pesanWaLunas); ?>" target="_blank" rel="noopener" class="btn btn-success btn-xs">
                      <i class="fa fa-whatsapp"></i> Kirim WA
                    </a>
                    <a target="_blank" href="page/transaksi/cetak.php?id_tagihan=<?php echo (int)$data['id_tagihan']; ?>" class="btn btn-info btn-xs">
                      <i class="fa fa-print"></i> Cetak Bukti Bayar
                    </a>
                  <?php endif; ?>
                </td>
              </tr>
              <?php
                  endwhile;
                  $stmt->close();
              endif;
              ?>
            </tbody>
          </table>

        <?php if ($jumlah_data > 0): ?>
          <a target="_blank" href="page/transaksi/cetak_semua.php?bulan=<?php echo e($bulan); ?>&tahun=<?php echo e($tahun); ?>" class="btn btn-info" style="margin-top: 10px;">
            <i class="fa fa-print"></i> Cetak Tagihan
          </a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
