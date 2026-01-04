<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'manager') {
    header("Location: types.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['type_name']);
    $price = trim($_POST['design_price_sqm']);

    if (empty($name) || empty($price)) {
        $error = "Всі поля мають бути заповнені!";
    } elseif (!is_numeric($price)) {
        $error = "Ціна має бути числом!";
    } else {
        $sql = "INSERT INTO Project_Types (type_name, design_price_sqm) VALUES (?, ?)";
        $stmt = mysqli_prepare($link, $sql);
        mysqli_stmt_bind_param($stmt, "sd", $name, $price);
        
        if (mysqli_stmt_execute($stmt)) {
            header("Location: types.php");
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
    <title>Додати тип проєкту</title>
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
        <div><a href="types.php" class="btn btn-small"><-Скасувати</a></div>
    </div>
</div>

<div class="container" style="max-width: 600px;">
    <h2>Додати тип проєкту</h2>

    <?php if (isset($error)): ?>
        <div class="error-msg"><?php echo $error; ?></div>
    <?php endif; ?>

    <form method="POST">
        <label>Назва типу послуги</label>
        <input type="text" name="type_name" required pattern=".*\S+.*" placeholder="Наприклад: Ландшафтний дизайн">

        <label>Вартість робіт (за м²)</label>
        <input type="text" name="design_price_sqm" required pattern="^[0-9.]+$" placeholder="0.00">

        <button type="submit" class="btn-save">Додати</button>
    </form>
</div>

</body>
</html>