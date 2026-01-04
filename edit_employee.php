<?php
session_start();
require 'db.php';

// Перевірка прав
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'manager') { header("Location: employees.php"); exit; }
if (!isset($_GET['id'])) { header("Location: employees.php"); exit; }

$id = $_GET['id'];

// Отримуємо дані працівника
$sql = "SELECT * FROM Employees WHERE employee_id = ?";
$stmt = mysqli_prepare($link, $sql);
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$emp = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$emp) die("Працівника не знайдено");

// Обробка збереження
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    $full_name = trim($_POST['full_name']);
    $position = trim($_POST['position']);
    $phone = trim($_POST['phone']);
    $hire_date = $_POST['hire_date'];

    $error_style = "color: #ffcccc; background-color: #3e2020; padding: 20px; border: 1px solid #d65a5a; font-family: Arial; border-radius: 5px; max-width: 600px; margin: 50px auto;";
    $link_style = "color: #8fa0e0; text-decoration: none; font-weight: bold; margin-top: 15px; display: inline-block;";

    // ВАЛІДАЦІЯ
    if (empty($full_name) || empty($position) || empty($phone) || empty($hire_date)) {
        die("<div style='$error_style'><h3>Помилка!</h3><p>Всі поля мають бути заповнені.</p><a href='edit_employee.php?id=$id' style='$link_style'>← Повернутись назад</a></div>");
    }

    $phone_check = str_replace(' ', '', $phone);
    if (!is_numeric($phone_check)) {
        die("<div style='$error_style'><h3>Помилка!</h3><p>Телефон повинен містити тільки цифри.</p><a href='edit_employee.php?id=$id' style='$link_style'>← Повернутись назад</a></div>");
    }

    // UPDATE
    $sql_upd = "UPDATE Employees SET full_name=?, position=?, phone=?, hire_date=? WHERE employee_id=?";
    $stmt_upd = mysqli_prepare($link, $sql_upd);
    mysqli_stmt_bind_param($stmt_upd, "ssssi", $full_name, $position, $phone, $hire_date, $id);
    
    if (mysqli_stmt_execute($stmt_upd)) {
        header("Location: employees.php");
        exit;
    } else {
        die("<div style='$error_style'>Помилка: " . mysqli_error($link) . "</div>");
    }
}
?>

<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Редагувати працівника</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .btn-save {
            width: 100%; margin-top: 30px; padding: 15px; font-size: 16px;
            background-color: #f39c12; color: white; border: none; border-radius: 4px; cursor: pointer;
        }
        .btn-save:hover { background-color: #d68910; }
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
    <h2>Редагувати працівника #<?php echo $emp['employee_id']; ?></h2>
    
    <form method="POST">
        <div class="form-group">
            <label>ПІБ</label>
            <input type="text" name="full_name" value="<?php echo htmlspecialchars($emp['full_name']); ?>">
        </div>

        <div class="form-group">
            <label>Посада</label>
            <input type="text" name="position" value="<?php echo htmlspecialchars($emp['position']); ?>">
        </div>

        <div class="form-group">
            <label>Телефон</label>
            <input type="text" name="phone" value="<?php echo htmlspecialchars($emp['phone']); ?>">
        </div>

        <div class="form-group">
            <label>Дата найму</label>
            <input type="date" name="hire_date" value="<?php echo $emp['hire_date']; ?>">
        </div>

        <button type="submit" class="btn-save">Зберегти зміни</button>
    </form>
</div>

</body>
</html>