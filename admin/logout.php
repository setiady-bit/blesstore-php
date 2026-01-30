<?php
require_once '../config.php';
// Clear admin session and redirect to site home
session_unset();
session_destroy();
header('Location: ../index.php');
exit();
?>