<?php
// config/database.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host     = '127.0.0.1'; // Menggunakan 127.0.0.1 (TCP/IP) agar kompatibel di Termux & XAMPP
$port     = '3306';
$dbname   = 'db_keuangan';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    try {
        $pdo = new PDO("mysql:host=localhost;dbname=$dbname;charset=utf8mb4", $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } catch (PDOException $e2) {
        $db_error = $e->getMessage() . " (127.0.0.1) | " . $e2->getMessage() . " (localhost)";
    }
}

/**
 * Autentikasi User Session
 */
function checkAuth() {
    if (!isset($_SESSION['user_id'])) {
        if (!headers_sent()) {
            header('Location: login.php');
        } else {
            echo '<script>window.location.href="login.php";</script>';
        }
        exit;
    }
}

function getUserId() {
    return $_SESSION['user_id'] ?? 1;
}

function getUserName() {
    return $_SESSION['user_name'] ?? 'Pengguna';
}

function getUserEmail() {
    return $_SESSION['user_email'] ?? '';
}

/**
 * Format Angka ke Rupiah
 */
function formatRupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

/**
 * Format Tanggal Indonesia
 */
function formatTanggal($tanggal) {
    if (!$tanggal) return '-';
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    $split = explode('-', date('Y-m-d', strtotime($tanggal)));
    return $split[2] . ' ' . $bulan[(int)$split[1]] . ' ' . $split[0];
}

/**
 * Sanitize string input
 */
function sanitize($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}
?>
