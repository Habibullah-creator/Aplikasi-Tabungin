<?php
// File: index.php
// Halaman landing page / redirect
require_once 'config/database.php';

if (isLoggedIn()) {
    redirect('dashboard.php');
} else {
    redirect('login.php');
}
?>