<?php
/*
File: logout.php
Tujuan: Menghancurkan session dan keluar
*/
session_start();
session_unset();
session_destroy();
header("Location: login.php");
exit();
?>