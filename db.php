<?php
$host = 'localhost';
$user = 'arch_admin';
$pass = 'arch_password';
$db   = 'architectural_firm';

// Підключення
$link = mysqli_connect($host, $user, $pass, $db);

if (!$link) {
    die("Помилка підключення: " . mysqli_connect_error());
}

mysqli_set_charset($link, "utf8mb4");
?>