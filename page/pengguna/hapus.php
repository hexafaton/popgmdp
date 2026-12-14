<?php
if (!is_admin()) {
    echo 'Anda Tidak Berhak Mengakses Halaman Ini';
    return;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) {
    swal_redirect('Gagal!', 'Permintaan hapus tidak valid.', 'error', '?page=pengguna');
    return;
}

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0 || $id === current_user_id()) {
    swal_redirect('Ditolak', 'Akun yang sedang aktif tidak dapat dihapus.', 'error', '?page=pengguna');
    return;
}

$stmt = $koneksi->prepare('DELETE FROM tb_user WHERE id = ?');
$stmt->bind_param('i', $id);
$ok = $stmt->execute();
$stmt->close();

if ($ok) {
    swal_redirect('OKE!', 'Data Berhasil Dihapus!', 'success', '?page=pengguna');
}
