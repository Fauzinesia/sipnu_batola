<?php
// Konfigurasi Database
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'db_sipnu_batola');

// Koneksi ke Database menggunakan MySQLi
$koneksi = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Cek koneksi
if (!$koneksi) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

// Set charset UTF-8
mysqli_set_charset($koneksi, "utf8mb4");

// Fungsi untuk membersihkan input (mencegah SQL Injection)
function clean($data) {
    global $koneksi;
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    $data = mysqli_real_escape_string($koneksi, $data);
    return $data;
}

// Fungsi untuk query dengan error handling
function query($sql) {
    global $koneksi;
    $result = mysqli_query($koneksi, $sql);
    
    if (!$result) {
        error_log("MySQL Error: " . mysqli_error($koneksi));
        return false;
    }
    
    return $result;
}

// Fungsi untuk mendapatkan satu baris data
function fetch_assoc($result) {
    return mysqli_fetch_assoc($result);
}

// Fungsi untuk mendapatkan semua baris data
function fetch_all($result) {
    return mysqli_fetch_all($result, MYSQLI_ASSOC);
}

// Fungsi untuk mendapatkan jumlah baris
function num_rows($result) {
    return mysqli_num_rows($result);
}

// Fungsi untuk mendapatkan ID terakhir yang di-insert
function insert_id() {
    global $koneksi;
    return mysqli_insert_id($koneksi);
}

// Fungsi untuk menutup koneksi
function close_connection() {
    global $koneksi;
    mysqli_close($koneksi);
}
?>
