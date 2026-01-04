<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'manager') {
    header("Location: index.php");
    exit;
}

// Вибираємо тільки тих, у кого в посаді є слово "Менеджер" 
$employees = mysqli_fetch_all(mysqli_query($link, "SELECT * FROM Employees WHERE position LIKE '%Менеджер%' ORDER BY full_name"), MYSQLI_ASSOC);

$types = mysqli_fetch_all(mysqli_query($link, "SELECT * FROM Project_Types ORDER BY type_name"), MYSQLI_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Створення клієнта
    $client_name = trim($_POST['client_name']);
    $client_phone = trim($_POST['client_phone']);
    
    $sql_client = "INSERT INTO Clients (full_name, phone, email, address) VALUES (?, ?, '', '')";
    // Підготовка запиту
    $stmt_c = mysqli_prepare($link, $sql_client);
    // Прив'язка даних
    mysqli_stmt_bind_param($stmt_c, "ss", $client_name, $client_phone);
    
    if (mysqli_stmt_execute($stmt_c)) {
        $new_client_id = mysqli_insert_id($link);
        
        $photo_path = 'uploads/default.png';

        // Перевіряємо, чи прийшов файл і чи немає помилок
        if (isset($_FILES['project_photo']) && $_FILES['project_photo']['error'] === 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            $filename = $_FILES['project_photo']['name'];
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

            // Якщо розширення підходить
            if (in_array($ext, $allowed)) {
                $new_filename = uniqid('proj_') . '.' . $ext;
                $upload_dir = 'uploads/';
                
                if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

                $destination = $upload_dir . $new_filename;

                if (move_uploaded_file($_FILES['project_photo']['tmp_name'], $destination)) {
                    $photo_path = $destination;
                }
            }
        }
    
        $project_name = trim($_POST['project_name']);
        $employee_id = $_POST['employee_id'];
        $type_id = $_POST['type_id'];
        $area = $_POST['area'];
        $status = $_POST['status'];
        $start_date = $_POST['start_date'];
        $end_date = !empty($_POST['end_date']) ? $_POST['end_date'] : NULL;

        // Параметризований запит
        $sql_proj = "INSERT INTO Projects (project_name, client_id, employee_id, type_id, area, start_date, end_date, status, photo) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt_p = mysqli_prepare($link, $sql_proj);
        mysqli_stmt_bind_param($stmt_p, "siiidssss", $project_name, $new_client_id, $employee_id, $type_id, $area, $start_date, $end_date, $status, $photo_path);
        
        if (mysqli_stmt_execute($stmt_p)) {
            header("Location: index.php");
            exit;
        } else {
            $error = "Помилка створення проекту: " . mysqli_error($link);
        }
    } else {
        $error = "Помилка створення клієнта: " . mysqli_error($link);
    }
}
?>

<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Новий проєкт</title>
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
    
    <h2>Створення нового проєкту</h2>

    <?php if (isset($error)): ?>
        <div style="background: #3e2020; color: #ffcccc; padding: 10px; border-radius: 4px; margin-bottom: 15px;">
            <?php echo $error; ?>
        </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">

        <label>Фото проєкту</label>
        <input type="file" name="project_photo" accept="image/*">

        <!-- required - не дозволяє нічого не ввести-->
        <!-- pattern=".*\S+.*" - регулярний вираз, який не дозволяє користувачі ввести тільки пробіли(має бути хоча б один непробільний символ -->
        <label>Назва проєкту</label>
        <input type="text" name="project_name" pattern=".*\S+.*" required placeholder="Наприклад: ЖК 'Build'">

        <label>Ім'я Клієнта</label>
        <input type="text" name="client_name" pattern=".*\S+.*" required placeholder="ПІБ або Назва компанії">
        
        <!-- pattern="^[0-9\s]+$" - регулярний вираз, який дозволяє вводити тільки цифри та пробіли-->
        <label>Телефон Клієнта</label>
        <input type="text" name="client_phone" pattern="^[0-9\s]+$" required placeholder="0XX XXX XXXX">

        <!-- Випадаючий список -->
        <label>Тип проєкту</label>
        <select name="type_id" required>
            <?php foreach ($types as $t): ?>
                <option value="<?php echo $t['type_id']; ?>"><?php echo htmlspecialchars($t['type_name']); ?></option>
            <?php endforeach; ?>
        </select>

        <label>Відповідальний менеджер</label>
        <select name="employee_id" required>
            <?php foreach ($employees as $e): ?>
                <option value="<?php echo $e['employee_id']; ?>">
                    <?php echo htmlspecialchars($e['full_name']); ?> (<?php echo $e['position']; ?>)
                </option>
            <?php endforeach; ?>
        </select>

        <!-- pattern="^[0-9.]+$" - регулярний вираз, який дозволяє вводити тільки цифри та крапку-->
        <label>Площа (м²)</label>
        <input type="text" name="area" pattern="^[0-9.]+$" required placeholder="0.00">

        <label>Статус</label>
        <select name="status">
            <option value="New">New</option>
            <option value="In Progress">In Progress</option>
            <option value="On Hold">On Hold</option>
            <option value="Completed">Completed</option>
        </select>

        <div style="display: flex; margin-top: 15px;">
            <div style="width: 50%;">
                <label style="margin-top: 0;">Дата початку</label>
                <input type="date" name="start_date" required>
            </div>
            <div style="width: 50%;">
                <label style="margin-top: 0;">Дата завершення</label>
                <input type="date" name="end_date">
            </div>
        </div>

        <button type="submit" class="btn-save">Зберегти проєкт</button>

    </form>
</div>

</body>
</html>