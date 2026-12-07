<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = 'localhost';
$db   = 'gym_akuntansi';
$user = 'root';
$pass = ''; // Default Laragon kosong

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    error_log('Koneksi Database Gagal: ' . $e->getMessage());
    http_response_code(500);
    die('Koneksi ke database gagal. Pastikan servis MySQL aktif dan konfigurasi koneksi.php sudah sesuai.');
}

function setFlash(string $pesan, string $tipe = 'emerald'): void
{
    $_SESSION['flash'] = [
        'pesan' => $pesan,
        'tipe'  => $tipe,
    ];
}

function getFlash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}
?>
