<?php
$page = (string)($_GET['page'] ?? '');
$aksi = (string)($_GET['aksi'] ?? '');

switch ($page) {
    case 'paket':
        if ($aksi === '') {
            include 'page/paket/paket.php';
        } elseif ($aksi === 'hapus') {
            include 'page/paket/hapus.php';
        } else {
            include 'home.php';
        }
        break;

    case 'laporan':
        if ($aksi === '') {
            include 'page/laporan/laporan.php';
        } else {
            include 'home.php';
        }
        break;

    case 'profile':
        if ($aksi === '') {
            include 'page/profile/profile.php';
        } else {
            include 'home.php';
        }
        break;

    case 'pelanggan':
        if ($aksi === '') {
            include 'page/pelanggan/pelanggan.php';
        } elseif ($aksi === 'hapus') {
            include 'page/pelanggan/hapus.php';
        } else {
            include 'home.php';
        }
        break;

    case 'ubah_p':
        include 'ubah_password.php';
        break;

    case 'transaksi':
        if ($aksi === '') {
            include 'page/transaksi/transaksi.php';
        } elseif ($aksi === 'tambah') {
            include 'page/transaksi/tambah.php';
        } elseif ($aksi === 'bayar') {
            include 'page/transaksi/bayar.php';
        } elseif ($aksi === 'hapus') {
            include 'page/transaksi/batal.php';
        } else {
            include 'home.php';
        }
        break;

    case 'pengguna':
        if ($aksi === '') {
            include 'page/pengguna/pengguna.php';
        } elseif ($aksi === 'tambah') {
            include 'page/pengguna/tambah.php';
        } elseif ($aksi === 'ubah') {
            include 'page/pengguna/ubah.php';
        } elseif ($aksi === 'hapus') {
            include 'page/pengguna/hapus.php';
        } else {
            include 'home.php';
        }
        break;

    case 'kas':
        if ($aksi === '') {
            include 'page/kas/kas.php';
        } else {
            include 'home.php';
        }
        break;

    case '':
    default:
        include 'home.php';
        break;
}
