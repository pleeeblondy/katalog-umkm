<?php
/**
 * ============================================
 * LOGOUT (Use Case: Logout)
 * ============================================
 * Menghapus semua data session lalu kembali ke katalog.
 */
require_once 'config/koneksi.php';

session_unset();     // hapus semua variabel session
session_destroy();   // hancurkan session

header('Location: index.php');
exit;
