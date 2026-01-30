<?php
session_start();

// Hapus semua session
session_unset();
session_destroy();

// Redirect ke homepage
header("Location: index.php");
exit();
?>