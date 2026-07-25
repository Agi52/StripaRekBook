<?php
// =============================================
// KONFIGURASI DATABASE
// =============================================
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'buku-stripa');
define('SITE_NAME', 'RekomendasiBuku SMPN 3 Pagedongan');

// Koneksi Database
function getDB() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        die("Koneksi gagal: " . $conn->connect_error);
    }
    $conn->set_charset("utf8mb4");
    return $conn;
}

// Session start
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Fungsi helper
function redirect($url) {
    header("Location: $url");
    exit();
}

function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']);
}

function isSiswaLoggedIn() {
    return isset($_SESSION['siswa_id']);
}

function requireAdmin() {
    if (!isAdminLoggedIn()) {
        redirect('../index.php');
    }
}

function requireSiswa() {
    if (!isSiswaLoggedIn()) {
        redirect('../index.php');
    }
}

function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}
?>
