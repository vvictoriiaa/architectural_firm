<?php
session_start();
require 'db.php';

// Перевірка прав
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'manager') {
    header("Location: employees.php");
    exit;
}

if (isset($_GET['id'])) {
    $id = $_GET['id'];

    // КРОК 1: Перевіряємо, чи є у цього працівника проєкти
    $check_sql = "SELECT COUNT(*) as count FROM Projects WHERE employee_id = ?";
    $stmt_check = mysqli_prepare($link, $check_sql);
    mysqli_stmt_bind_param($stmt_check, "i", $id);
    mysqli_stmt_execute($stmt_check);
    $result = mysqli_stmt_get_result($stmt_check);
    $row = mysqli_fetch_assoc($result);

    if ($row['count'] > 0) {
        ?>
        <!DOCTYPE html>
        <html lang="uk">
        <head>
            <meta charset="UTF-8">
            <title>Помилка видалення</title>
            <link rel="stylesheet" href="style.css">
            <style>
                body { 
                    background-color: #121212; 
                    display: flex; 
                    justify-content: center; 
                    align-items: center; 
                    height: 100vh; 
                    margin: 0;
                }
                .error-card {
                    background-color: #1e1e1e;
                    padding: 40px;
                    border-radius: 8px;
                    text-align: center;
                    max-width: 500px;
                    box-shadow: 0 10px 30px rgba(0,0,0,0.5);
                    border: 1px solid #333;
                }
                h2 { color: #d65a5a; margin-bottom: 20px; text-transform: uppercase; letter-spacing: 1px;}
                p { color: #ccc; margin-bottom: 30px; line-height: 1.6; font-size: 16px; }
                .btn-back {
                    background-color: #666699; 
                    color: white; 
                    padding: 12px 30px; 
                    border-radius: 4px; 
                    text-decoration: none; 
                    font-weight: 600;
                    transition: 0.3s;
                }
                .btn-back:hover { background-color: #555588; }
            </style>
        </head>
        <body>
            <div class="error-card">
                <h2>Видалення заборонено</h2>
                <p>
                    Цей працівник відповідальний за <strong><?php echo $row['count']; ?></strong> проєкт(ів).<br>
                    Спочатку перепризначте проєкти іншому менеджеру, щоб не втратити дані.
                </p>
                <a href="employees.php" class="btn-back">Назад</a>
            </div>
        </body>
        </html>
        <?php
        exit; // Зупиняємо скрипт, щоб видалення не відбулося
    }

    // КРОК 2: Якщо проєктів немає — ВИДАЛЯЄМО
    $del_sql = "DELETE FROM Employees WHERE employee_id = ?";
    $stmt_del = mysqli_prepare($link, $del_sql);
    mysqli_stmt_bind_param($stmt_del, "i", $id);
    
    if (mysqli_stmt_execute($stmt_del)) {
        header("Location: employees.php");
        exit;
    } else {
        echo "Помилка видалення: " . mysqli_error($link);
    }
} else {
    header("Location: employees.php");
    exit;
}
?>