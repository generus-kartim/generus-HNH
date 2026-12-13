<?php
/**
 * File: logout.php
 * Deskripsi: Proses logout dan session destroy
 */

session_start();

// Hapus semua session
session_destroy();

// Redirect ke login
header('Location: login.php');
exit();
?>
