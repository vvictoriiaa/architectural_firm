<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }
if (!isset($_GET['id'])) { die("ID не вказано"); }

$project_id = $_GET['id'];

$sql = "SELECT * FROM view_info WHERE project_id = ?";
$stmt = mysqli_prepare($link, $sql);
mysqli_stmt_bind_param($stmt, "i", $project_id);
mysqli_stmt_execute($stmt);
$project = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$project) { die("Проєкт не знайдено!"); }

$sql_photo = "SELECT photo FROM Projects WHERE project_id = ?";
$stmt_p = mysqli_prepare($link, $sql_photo);
mysqli_stmt_bind_param($stmt_p, "i", $project_id);
mysqli_stmt_execute($stmt_p);
$photo_res = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_p));

$img_url = 'uploads/default.png';

if (!empty($photo_res['photo']) && file_exists($photo_res['photo'])) {
    $img_url = $photo_res['photo'];
}

$sql_mat = "SELECT 
                m.material_name, 
                m.unit, 
                m.price, 
                pm.quantity 
            FROM Project_Materials pm
            JOIN Materials m ON pm.material_id = m.material_id
            WHERE pm.project_id = ?";

$stmt_m = mysqli_prepare($link, $sql_mat);
mysqli_stmt_bind_param($stmt_m, "i", $project_id);
mysqli_stmt_execute($stmt_m);
$materials = mysqli_fetch_all(mysqli_stmt_get_result($stmt_m), MYSQLI_ASSOC);

// Змінна для підрахунку загальної вартості матеріалів
$total_materials_cost = 0;
?>


<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Інфо: <?php echo htmlspecialchars($project['project_name']); ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>


<div class="header-bar">
    <div class="container header-content" style="border: none; box-shadow: none; padding: 0;">
        <div class="logo">ARCHITECTURAL FIRM</div>
        <a href="index.php" class="btn btn-small"><-Назад</a>
    </div>
</div>


<div class="container" style="max-width: 1300px;">
   
    <div style="width: 100%; height: 400px; overflow: hidden; border-radius: 8px; margin-bottom: 25px; border: 1px solid #333; position: relative;">
        <img src="<?php echo htmlspecialchars($img_url); ?>" alt="Фото проєкту" style="width: 100%; height: 100%; object-fit: cover;">
        
        <div style="position: absolute; bottom: 0; left: 0; width: 100%; height: 100px; background: linear-gradient(to top, rgba(0,0,0,0.9), transparent);"></div>
        
        <h1 style="position: absolute; bottom: 20px; left: 30px; margin: 0; color: white; text-shadow: 2px 2px 4px black; font-size: 32px;">
            <?php echo htmlspecialchars($project['project_name']); ?>
        </h1>
    </div>

    <!-- Статус -->
    <div style="display: flex; justify-content: flex-end; align-items: center; margin-bottom: 30px; border-bottom: 1px solid #333; padding-bottom: 10px;">
        <span style="color: #888; margin-right: 15px;">Поточний стан:</span>
        <?php
            $st = $project['status'];
            $color = '#888';
            if ($st == 'New') $color = '#8585ad';
            if ($st == 'In Progress') $color = '#5151a4ff';
            if ($st == 'Completed') $color = '#339966';
            if ($st == 'On Hold') $color = '#d65a5a';
        ?>
        <span class="status-badge" style="background-color: <?php echo $color; ?>; color: white; font-size: 16px; padding: 8px 20px;">
            <?php echo $st; ?>
        </span>
    </div>


    <!-- Проєкт -->
    <h3 style="color: #666699; margin-top: 20px;">Дані про проєкт</h3>
    <table>
        <tr>
            <td style="width: 30%; color: #888;">ID:</td>
            <td><?php echo $project['project_id']; ?></td>
        </tr>
        <tr>
            <td style="color: #888;">Тип послуги:</td>
            <td><?php echo htmlspecialchars($project['type_name']); ?></td>
        </tr>
        <tr>
            <td style="color: #888;">Площа:</td>
            <td><?php echo $project['area']; ?> м²</td>
        </tr>
        <tr>
            <td style="color: #888;">Дати:</td>
            <td><?php echo $project['start_date']; ?> — <?php echo $project['end_date'] ? $project['end_date'] : '...'; ?></td>
        </tr>
        <tr>
            <td style="color: #888;">Ціна за м²:</td>
            <td><?php echo $project['design_price_sqm']; ?> грн</td>
        </tr>
    </table>


    <!-- Клієнт -->
    <h3 style="color: #666699; margin-top: 30px;">Інформація про Клієнта</h3>
    <table>
        <tr>
            <td style="width: 30%; color: #888;">ПІБ / Назва:</td>
            <td><?php echo htmlspecialchars($project['client_name']); ?></td>
        </tr>
        <tr>
            <td style="color: #888;">Телефон:</td>
            <td><?php echo htmlspecialchars($project['client_phone']); ?></td>
        </tr>
        <tr>
            <td style="color: #888;">Email:</td>
            <td><?php echo htmlspecialchars($project['client_email']); ?></td>
        </tr>
        <tr>
            <td style="color: #888;">Адреса:</td>
            <td><?php echo htmlspecialchars($project['client_address']); ?></td>
        </tr>
    </table>


    <!-- Менеджер -->
    <h3 style="color: #666699; margin-top: 30px;">Відповідальний співробітник</h3>
    <table>
        <tr>
            <td style="width: 30%; color: #888;">ПІБ:</td>
            <td><?php echo htmlspecialchars($project['emp_name']); ?></td>
        </tr>
        <tr>
            <td style="color: #888;">Посада:</td>
            <td><?php echo htmlspecialchars($project['emp_position']); ?></td>
        </tr>
        <tr>
            <td style="color: #888;">Телефон:</td>
            <td><?php echo htmlspecialchars($project['emp_phone']); ?></td>
        </tr>
    </table>

    <!-- Матеріали -->
    <h3 style="color: #666699; margin-top: 40px; border-top: 1px solid #444; padding-top: 20px;">Кошторис матеріалів</h3>
    
    <?php if (count($materials) > 0): ?>
        <table>
            <thead>
                <tr>
                    <th style="width: 40%;">Матеріал</th>
                    <th style="width: 20%;">Ціна за од.</th>
                    <th style="width: 20%;">Кількість</th>
                    <th style="width: 20%;">Сума</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($materials as $mat): 
                    // Рахуємо суму по рядку
                    $row_sum = $mat['price'] * $mat['quantity'];
                    // Додаємо до загальної суми
                    $total_materials_cost += $row_sum;
                ?>
                <tr>
                    <td><?php echo htmlspecialchars($mat['material_name']); ?></td>
                    <td><?php echo number_format($mat['price'], 2, '.', ' '); ?> грн</td>
                    <td><?php echo $mat['quantity']; ?> <?php echo $mat['unit']; ?></td>
                    <td style="color: #fff; font-weight: bold;">
                        <?php echo number_format($row_sum, 2, '.', ' '); ?> грн
                    </td>
                </tr>
                <?php endforeach; ?>
                
                <!-- Рядок Всього -->
                <tr style="background-color: #252526;">
                    <td colspan="3" style="text-align: right; color: #888;">ВСЬОГО ЗА МАТЕРІАЛИ:</td>
                    <td style="color: #666699; font-weight: bold; font-size: 18px;">
                        <?php echo number_format($total_materials_cost, 2, '.', ' '); ?> грн
                    </td>
                </tr>
            </tbody>
        </table>
    <?php else: ?>
        <p style="color: #888; padding: 10px;">Матеріали для цього проєкту ще не додані.</p>
    <?php endif; ?>


</div>


</body>
</html>