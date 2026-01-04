<?php
session_start();
require 'db.php';

// Перевіряємо права
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'manager') {
    header("Location: index.php");
    exit;
}

if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit;
}
$id = $_GET['id'];

$sql = "SELECT * FROM Projects WHERE project_id = ?";
$stmt = mysqli_prepare($link, $sql);
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$project = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$project) {
    echo "Проєкт не знайдено!";
    exit;
}

// Вибираємо тільки тих, у кого в посаді є слово "Менеджер" 
$employees = mysqli_fetch_all(mysqli_query($link, "SELECT * FROM Employees WHERE position LIKE '%Менеджер%' ORDER BY full_name"), MYSQLI_ASSOC);
$types = mysqli_fetch_all(mysqli_query($link, "SELECT * FROM Project_Types ORDER BY type_name"), MYSQLI_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $project_name = trim($_POST['project_name']);
    $employee_id = $_POST['employee_id'];
    $type_id = $_POST['type_id'];
    $area = $_POST['area'];
    $status = $_POST['status'];
    $start_date = $_POST['start_date'];
    $end_date = !empty($_POST['end_date']) ? $_POST['end_date'] : NULL;

    $sql_photo_part = "";
    $params = [$project_name, $employee_id, $type_id, $area, $start_date, $end_date, $status];
    $types_str = "siidsss";

    if (isset($_FILES['project_photo']) && $_FILES['project_photo']['error'] === 0) {
        $allowed = ['jpg', 'jpeg', 'png'];
        $ext = strtolower(pathinfo($_FILES['project_photo']['name'], PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            $new_filename = uniqid('proj_') . '.' . $ext;
            $destination = 'uploads/' . $new_filename;
            
            if (move_uploaded_file($_FILES['project_photo']['tmp_name'], $destination)) {
                if (!empty($project['photo']) && $project['photo'] !== 'uploads/default.png' && file_exists($project['photo'])) {
                    unlink($project['photo']);
                }

                $sql_photo_part = ", photo = ?";
                $params[] = $destination;
                $types_str .= "s";
            }
        }
    }

    $params[] = $id; 
    $types_str .= "i";

    $sql_update = "UPDATE Projects SET 
                   project_name=?, employee_id=?, type_id=?, area=?, start_date=?, end_date=?, status=? $sql_photo_part 
                   WHERE project_id=?";
    
    $stmt_upd = mysqli_prepare($link, $sql_update);
    mysqli_stmt_bind_param($stmt_upd, $types_str, ...$params);

    if (mysqli_stmt_execute($stmt_upd)) {
        header("Location: index.php");
        exit;
    } else {
        $error = "Помилка оновлення: " . mysqli_error($link);
    }
}
?>

<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Редагувати проєкт</title>
    <link rel="stylesheet" href="style.css">
    <style>
        label { display: block; margin-top: 15px; color: #aaa; margin-bottom: 5px; font-size: 14px; }
        input, select { 
            width: 100%; 
            padding: 12px; 
            background-color: #252526; 
            border: 1px solid #444; 
            color: white; 
            border-radius: 4px;
            box-sizing: border-box;
        }
        input:focus, select:focus { border-color: #666699; outline: none; }
        .btn-save {
            width: 100%;
            margin-top: 30px;
            padding: 15px;
            font-size: 16px;
            background-color: #666699;
            color: white;
            border-radius: 4px;
        }
        .btn-save:hover { background-color: #555588; }
        .current-img { margin-top: 5px; border-radius: 4px; border: 1px solid #444; max-width: 150px; display: block; }
    </style>
</head>
<body>

<div class="header-bar">
    <div class="container header-content" style="margin: 0 auto; padding: 0; border: none; box-shadow: none;">
        <div class="logo">ARCHITECTURAL FIRM</div>
        <div><a href="index.php" class="btn btn-small"><-Назад</a></div>
    </div>
</div>

<div class="container" style="max-width: 600px;">
    
    <h2>Редагування проєкту</h2>

    <?php if (isset($error)): ?>
        <div style="background: #3e2020; color: #ffcccc; padding: 10px; border-radius: 4px; margin-bottom: 15px;">
            <?php echo $error; ?>
        </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        
        <label>Поточне фото</label>
        <?php if (!empty($project['photo'])): ?>
            <img src="<?php echo htmlspecialchars($project['photo']); ?>" class="current-img" alt="Project Photo">
        <?php else: ?>
            <p style="color: #666;">Фото немає</p>
        <?php endif; ?>

        <label>Замінити фото (не обов'язково)</label>
        <input type="file" name="project_photo" accept="image/*">

        <!-- required - не дозволяє нічого не ввести-->
        <label>Назва проєкту</label>
        <input type="text" name="project_name" pattern=".*\S+.*" required value="<?php echo htmlspecialchars($project['project_name']); ?>">

        <!-- Випадаючий список -->
        <label>Тип проєкту</label>
        <select name="type_id" required>
            <?php foreach ($types as $t): ?>
                <option value="<?php echo $t['type_id']; ?>" <?php if($t['type_id'] == $project['type_id']) echo 'selected'; ?>>
                    <?php echo htmlspecialchars($t['type_name']); ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label>Відповідальний менеджер</label>
        <select name="employee_id" required>
            <?php foreach ($employees as $e): ?>
                <option value="<?php echo $e['employee_id']; ?>" <?php if($e['employee_id'] == $project['employee_id']) echo 'selected'; ?>>
                    <?php echo htmlspecialchars($e['full_name']); ?> (<?php echo $e['position']; ?>)
                </option>
            <?php endforeach; ?>
        </select>

        <!-- pattern="^[0-9.]+$" - регулярний вираз, який дозволяє вводити тільки цифри та крапку-->
        <label>Площа (м²)</label>
        <input type="text" name="area" pattern="^[0-9.]+$" required value="<?php echo htmlspecialchars($project['area']); ?>">

        <label>Статус</label>
        <select name="status">
            <?php 
            $statuses = ['New', 'In Progress', 'On Hold', 'Completed'];
            foreach ($statuses as $st) {
                $sel = ($st == $project['status']) ? 'selected' : '';
                echo "<option value='$st' $sel>$st</option>";
            }
            ?>
        </select>

        <div style="display: flex; margin-top: 15px;">
            <div style="width: 50%;">
                <label style="margin-top: 0;">Дата початку</label>
                <input type="date" name="start_date" required value="<?php echo $project['start_date']; ?>">
            </div>
            <div style="width: 50%;">
                <label style="margin-top: 0;">Дата завершення</label>
                <input type="date" name="end_date" value="<?php echo $project['end_date']; ?>">
            </div>
        </div>

        <button type="submit" class="btn-save">Зберегти зміни</button>

    </form>
</div>

</body>
</html>