<?php
if (!is_admin()) {
    echo 'Anda Tidak Berhak Mengakses Halaman Ini';
    return;
}
?>
<div class="row">
  <div class="col-md-12">
    <div class="box box-primary box-solid">
      <div class="box-header with-border">
        Data Pengguna
      </div>
      <div class="panel-body">
        <a href="?page=pengguna&aksi=tambah" class="btn btn-info" style="margin-bottom: 10px;"><i class="fa fa-plus"></i> Tambah</a>
        <table id="example1" class="table table-bordered table-striped table-hover">
          <thead>
            <tr>
              <th>No</th>
              <th>Username</th>
              <th>Nama</th>
              <th>Password</th>
              <th>Level</th>
              <th>Foto</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php
            $no = 1;
            $sql = $koneksi->query('SELECT id, username, nama_user, level, foto FROM tb_user ORDER BY id DESC');
            while ($data = $sql->fetch_assoc()):
            ?>
            <tr>
              <td><?php echo $no++; ?></td>
              <td><?php echo e($data['username']); ?></td>
              <td><?php echo e($data['nama_user']); ?></td>
              <td><span class="label label-default">Terenkripsi</span></td>
              <td><?php echo e($data['level']); ?></td>
              <td><img src="images/<?php echo e($data['foto']); ?>" width="60" height="60" style="object-fit:cover; border-radius:4px;" alt="Foto"></td>
              <td class="col-aksi">
                <a href="?page=pengguna&aksi=ubah&id=<?php echo (int)$data['id']; ?>" class="btn btn-success btn-sm"><i class="fa fa-edit"></i> Ubah</a>
                <?php if ((int)$data['id'] !== current_user_id()): ?>
                  <form method="POST" action="?page=pengguna&aksi=hapus" style="display:inline;" onsubmit="return confirm('Apakah Anda yakin menghapus data ini?');">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="id" value="<?php echo (int)$data['id']; ?>">
                    <button type="submit" class="btn btn-danger btn-sm"><i class="fa fa-trash"></i> Hapus</button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
