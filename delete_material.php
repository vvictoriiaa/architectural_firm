<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'manager') {
    header("Location: materials.php");
    exit;
}

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    
    // Видаляємо матеріал
    $sql = "DELETE FROM Materials WHERE material_id = ?";
    $stmt = mysqli_prepare($link, $sql);
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
}

header("Location: materials.php");
exit;
?>