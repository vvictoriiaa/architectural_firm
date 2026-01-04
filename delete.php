<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'manager') {
    header("Location: index.php");
    exit;
}

if (isset($_GET['id'])) {
    $id = $_GET['id'];

    // Перевіряємо статус проєкту перед видаленням
    $check_sql = "SELECT status FROM Projects WHERE project_id = ?";
    $stmt_check = mysqli_prepare($link, $check_sql);
    mysqli_stmt_bind_param($stmt_check, "i", $id);
    mysqli_stmt_execute($stmt_check);
    $result = mysqli_stmt_get_result($stmt_check);
    $project = mysqli_fetch_assoc($result);

    if ($project) {
        // Якщо проєкт "In Progress" - не дозволяємо видалення (Логічне видалення)
        if ($project['status'] == 'In Progress') {
            echo '<link rel="stylesheet" href="style.css">';
            echo '<body style="background-color: #121212; display: flex; justify-content: center; align-items: center; height: 100vh;">';
            echo '<div class="container" style="max-width: 500px; text-align: center;">';
            echo '<h2 style="color: #d65a5a;">ВИДАЛЕННЯ ЗАБОРОНЕНО</h2>';
            echo '<p style="color: #ccc; margin-bottom: 20px;">Цей проєкт знаходиться в стадії <strong>"In Progress"</strong>.<br>Активні проєкти видаляти не можна.</p>';
            echo '<a href="index.php" class="btn btn-primary">Назад</a>';
            echo '</div></body>';
            exit; // Зупиняємо скрипт, видалення не відбувається
        }

        // Якщо статус інший - ВИДАЛЯЄМО
        $del_sql = "DELETE FROM Projects WHERE project_id = ?";
        $stmt_del = mysqli_prepare($link, $del_sql);
        mysqli_stmt_bind_param($stmt_del, "i", $id);
        mysqli_stmt_execute($stmt_del);
    }
}

// Повертаємось на головну після видалення
header("Location: index.php");
exit;
?>