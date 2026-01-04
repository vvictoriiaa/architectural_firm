<?php
session_start();
require 'db.php';

// Перевірка прав
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'manager') {
    header("Location: employees.php");
    exit;
}

// Обробка форми
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    $full_name = trim($_POST['full_name']);
    $position = trim($_POST['position']);
    $phone = trim($_POST['phone']);
    $hire_date = $_POST['hire_date'];

    // Стилі помилок
    $error_style = "color: #ffcccc; background-color: #3e2020; padding: 20px; border: 1px solid #d65a5a; font-family: Arial; border-radius: 5px; max-width: 600px; margin: 50px auto;";
    $link_style = "color: #8fa0e0; text-decoration: none; font-weight: bold; margin-top: 15px; display: inline-block;";

    // ВАЛІДАЦІЯ (Пустота)
    if (empty($full_name) || empty($position) || empty($phone) || empty($hire_date)) {
        die("<div style='$error_style'>
                <h3>Помилка!</h3>
                <p>Всі поля мають бути заповнені.</p>
                <a href='create_employee.php' style='$link_style'>← Повернутись назад</a>
             </div>");
    }

    // ВАЛІДАЦІЯ (Телефон - тільки цифри)
    $phone_check = str_replace(' ', '', $phone);
    if (!is_numeric($phone_check)) {
        die("<div style='$error_style'>
                <h3>Помилка!</h3>
                <p>Телефон повинен містити тільки цифри.</p>
                <a href='create_employee.php' style='$link_style'>← Повернутись назад</a>
             </div>");
    }

    // ЗАПИС У БАЗУ
    $sql = "INSERT INTO Employees (full_name, position, phone, hire_date) VALUES (?, ?, ?, ?)";
    $stmt = mysqli_prepare($link, $sql);
    mysqli_stmt_bind_param($stmt, "ssss", $full_name, $position, $phone, $hire_date);
    
    if (mysqli_stmt_execute($stmt)) {
        header("Location: employees.php");
        exit;
    } else {
        die("<div style='$error_style'>Помилка бази даних: " . mysqli_error($link) . "</div>");
    }
}
?>

<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Додати працівника</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .btn-save {
            width: 100%; margin-top: 30px; padding: 15px; font-size: 16px;
            background-color: #666699; color: white; border: none; border-radius: 4px; cursor: pointer; transition: 0.3s;
        }
        .btn-save:hover { background-color: #555588; }
    </style>
</head>
<body>

<div class="header-bar">
    <div class="container header-content" style="margin: 0 auto; padding: 0; border: none; box-shadow: none;">
        <div class="logo">ARCHITECTURAL FIRM</div>
        <div><a href="employees.php" class="btn btn-small"><-Скасувати</a></div>
    </div>
</div>

<div class="container" style="max-width: 600px;">
    <h2>Додати нового працівника</h2>
    
    <form method="POST">
        
        <div class="form-group">
            <label>ПІБ</label>
            <input type="text" name="full_name" placeholder="Іванов Іван Іванович">
        </div>

        <div class="form-group">
            <label>Посада</label>
            <input type="text" name="position" placeholder="Наприклад: Архітектор">
        </div>

        <div class="form-group">
            <label>Телефон</label>
            <!-- pattern дозволяє тільки цифри та пробіли -->
            <input type="text" name="phone" placeholder="0XX XXX XX XX">
        </div>

        <div class="form-group">
            <label>Дата найму</label>
            <input type="date" name="hire_date" value="<?php echo date('Y-m-d'); ?>">
        </div>

        <button type="submit" class="btn-save">Додати</button>

    </form>
</div>

</body>
</html>