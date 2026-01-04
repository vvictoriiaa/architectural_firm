<?php
session_start();
require 'db.php';

// Перевірка прав
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'manager') {
    header("Location: materials.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['material_name']);
    $unit = trim($_POST['unit']);
    $price = trim($_POST['price']);

    // Перевірка
    if (empty($name) || empty($unit) || empty($price)) {
        $error = "Всі поля мають бути заповнені!";
    } elseif (!is_numeric($price)) {
        $error = "Ціна має бути числом!";
    } else {
        $sql = "INSERT INTO Materials (material_name, unit, price) VALUES (?, ?, ?)";
        $stmt = mysqli_prepare($link, $sql);
        mysqli_stmt_bind_param($stmt, "ssd", $name, $unit, $price);
        
        if (mysqli_stmt_execute($stmt)) {
            header("Location: materials.php");
            exit;
        } else {
            $error = "Помилка: " . mysqli_error($link);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Додати матеріал</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .error-msg { background: #3e2020; color: #ffcccc; padding: 10px; border-radius: 4px; margin-bottom: 15px; }
        label { display: block; margin-top: 15px; color: #aaa; margin-bottom: 5px; font-size: 14px; }
        input { width: 100%; padding: 12px; background: #252526; border: 1px solid #444; color: white; border-radius: 4px; box-sizing: border-box; }
        input:focus { border-color: #666699; outline: none; }
        .btn-save { width: 100%; margin-top: 30px; padding: 15px; font-size: 16px; background-color: #666699; color: white; border: none; border-radius: 4px; cursor: pointer; }
        .btn-save:hover { background-color: #555588; }
    </style>
</head>
<body>

<div class="header-bar">
    <div class="container header-content" style="margin: 0 auto; padding: 0; border: none; box-shadow: none;">
        <div class="logo">ARCHITECTURAL FIRM</div>
        <div><a href="materials.php" class="btn btn-small"><-Скасувати</a></div>
    </div>
</div>

<div class="container" style="max-width: 600px;">
    <h2>Додати матеріал</h2>

    <?php if (isset($error)): ?>
        <div class="error-msg"><?php echo $error; ?></div>
    <?php endif; ?>

    <form method="POST">
        <label>Назва матеріалу</label>
        <input type="text" name="material_name" required pattern=".*\S+.*" placeholder="Наприклад: Цегла М100">

        <label>Одиниця виміру</label>
        <input type="text" name="unit" required pattern=".*\S+.*" placeholder="шт, м2, кг, л...">

        <label>Ціна за одиницю (грн)</label>
        <input type="text" name="price" required pattern="^[0-9.]+$" placeholder="0.00">

        <button type="submit" class="btn-save">Додати</button>
    </form>
</div>

</body>
</html>