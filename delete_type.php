<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'manager') {
    header("Location: types.php");
    exit;
}

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    
    // Видаляємо тип
    $sql = "DELETE FROM Project_Types WHERE type_id = ?";
    $stmt = mysqli_prepare($link, $sql);
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
}

header("Location: types.php");
exit;
?>