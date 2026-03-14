<?php
// File: logout.php
// Proses logout
session_start();
session_unset();
session_destroy();
header("Location: login.php");
exit();
?>