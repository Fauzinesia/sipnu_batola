<?php
session_start();
require_once 'config/koneksi.php';

// Cek apakah user sudah login
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $username = $_SESSION['username'];
    
    // Log aktivitas logout
    try {
        query("INSERT INTO tb_log_aktivitas (id_user, aktivitas) VALUES ($user_id, 'Logout dari sistem')");
    } catch (Exception $e) {
        // Tetap lanjut logout meskipun gagal log
    }
    
    // Hapus semua session variables
    $_SESSION = array();
    
    // Hapus session cookie jika ada
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time() - 3600, '/');
    }
    
    // Hancurkan session
    session_destroy();
    
    // Redirect ke login dengan pesan sukses
    header('Location: login.php?logout=success');
} else {
    // Jika belum login, redirect langsung ke login
    header('Location: login.php');
}

exit;
?>
