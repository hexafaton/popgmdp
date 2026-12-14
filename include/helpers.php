<?php
/**
 * Kumpulan fungsi bantu bersama (escape XSS, tanggal, format angka, auth, CSRF, upload).
 */

/**
 * Memulai session secara aman dengan parameter cookie standar.
 */
function init_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure' => $isHttps,
        ]);
        session_start();
    }
}

/**
 * Escape string untuk output HTML yang aman dari XSS.
 */
function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Terjemahkan nama hari dan bulan bahasa Inggris ke bahasa Indonesia.
 */
function tglIndonesia(?string $str): string
{
    $tr = trim((string)($str ?? ''));
    return str_replace(
        ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
        ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', "Jum'at", 'Sabtu', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'],
        $tr
    );
}

/**
 * Format angka menjadi format ribuan Rupiah (tanpa prefix Rp).
 */
function formatRupiah($angka): string
{
    return number_format((float)($angka ?? 0), 0, ',', '.');
}

/**
 * Mengubah string nominal berformat ribuan (mis. "100.000") menjadi integer.
 */
function parseUang(?string $nilai): int
{
    $cleaned = preg_replace('/\D/', '', (string)($nilai ?? '0'));
    return $cleaned === '' ? 0 : (int)$cleaned;
}

/**
 * Memformat string bulan_tahun (MMYYYY) menjadi "MM / YYYY".
 */
function formatBulanTahun(?string $bulanTahun): array
{
    $bt = (string)($bulanTahun ?? '');
    if (strlen($bt) >= 6) {
        return [substr($bt, 0, 2), substr($bt, 2, 4)];
    }
    return ['', ''];
}

/**
 * Mengembalikan ID user yang sedang login, atau 0 jika belum login.
 */
function current_user_id(): int
{
    if (!empty($_SESSION['user_id'])) {
        return (int)$_SESSION['user_id'];
    }
    foreach (['admin', 'kasir', 'user'] as $roleKey) {
        if (!empty($_SESSION[$roleKey])) {
            return (int)$_SESSION[$roleKey];
        }
    }
    return 0;
}

/**
 * Mengembalikan role user yang sedang login ('admin', 'kasir', 'user', atau '').
 */
function current_user_role(): string
{
    if (!empty($_SESSION['user_role'])) {
        return (string)$_SESSION['user_role'];
    }
    foreach (['admin', 'kasir', 'user'] as $roleKey) {
        if (!empty($_SESSION[$roleKey])) {
            return $roleKey;
        }
    }
    return '';
}

function is_admin(): bool
{
    return current_user_role() === 'admin';
}

function is_kasir(): bool
{
    return current_user_role() === 'kasir';
}

function is_pelanggan_user(): bool
{
    return current_user_role() === 'user';
}

/**
 * Memastikan user sudah login, jika tidak redirect ke halaman login.
 */
function require_login(string $loginUrl = 'login.php'): void
{
    if (current_user_id() <= 0) {
        header('Location: ' . $loginUrl);
        exit;
    }
}

/**
 * Memastikan user memiliki salah satu role yang diizinkan.
 */
function has_role(array $allowedRoles): bool
{
    return in_array(current_user_role(), $allowedRoles, true);
}

/**
 * Mengambil atau membuat CSRF token pada session saat ini.
 */
function csrf_token(): string
{
    init_session();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Input hidden CSRF untuk disisipkan di dalam form HTML.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Memverifikasi token CSRF dari POST atau GET.
 */
function verify_csrf(): bool
{
    init_session();
    $token = $_POST['csrf_token'] ?? $_GET['csrf_token'] ?? '';
    return is_string($token)
        && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Validasi dan simpan upload file gambar secara aman (ekstensi + getimagesize + nama acak).
 */
function upload_image(array $file, string $targetDir = 'images'): array
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'filename' => null, 'error' => null];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'filename' => null, 'error' => 'Upload gagal (kode error: ' . (int)$file['error'] . ').'];
    }

    if (($file['size'] ?? 0) > 2 * 1024 * 1024) {
        return ['ok' => false, 'filename' => null, 'error' => 'Ukuran file maksimal 2 MB.'];
    }

    $ext = strtolower(pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION));
    $allowedExt = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if (!in_array($ext, $allowedExt, true)) {
        return ['ok' => false, 'filename' => null, 'error' => 'Format file harus JPG, JPEG, PNG, GIF, atau WEBP.'];
    }

    $imgInfo = @getimagesize($file['tmp_name']);
    if ($imgInfo === false) {
        return ['ok' => false, 'filename' => null, 'error' => 'File yang diunggah bukan gambar yang valid.'];
    }

    $newName = str_replace('.', '', uniqid('img_', true)) . '.' . $ext;
    $destPath = rtrim($targetDir, '/\\') . DIRECTORY_SEPARATOR . $newName;

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        return ['ok' => false, 'filename' => null, 'error' => 'Gagal menyimpan file gambar ke server.'];
    }

    return ['ok' => true, 'filename' => $newName, 'error' => null];
}

/**
 * Menampilkan SweetAlert lalu mengarahkan ke URL tujuan.
 */
function swal_redirect(string $title, string $text, string $type, string $redirectUrl): void
{
    $titleJson = json_encode($title, JSON_UNESCAPED_UNICODE);
    $textJson = json_encode($text, JSON_UNESCAPED_UNICODE);
    $typeJson = json_encode($type, JSON_UNESCAPED_UNICODE);
    $urlJson = json_encode($redirectUrl, JSON_UNESCAPED_UNICODE);

    echo "<script>
        setTimeout(function() {
            swal({
                title: {$titleJson},
                text: {$textJson},
                type: {$typeJson}
            }, function() {
                window.location = {$urlJson};
            });
        }, 200);
    </script>";
}

/**
 * Mengembalikan nama file logo aplikasi yang valid (default: Logo GMDP Teknologi Transparan.png).
 */
function app_logo(?string $foto = null): string
{
    $foto = trim((string)($foto ?? ''));
    if ($foto === '' || $foto === 'admin.png') {
        return 'Logo GMDP Teknologi Transparan.png';
    }
    return $foto;
}

/**
 * Mengembalikan URL gambar logo aplikasi yang sudah di-encode aman untuk atribut src.
 */
function app_logo_url(?string $foto = null, string $prefix = 'images/'): string
{
    return $prefix . rawurlencode(app_logo($foto));
}

