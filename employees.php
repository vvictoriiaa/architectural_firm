<?php
session_start();
require 'db.php';

// Перевірка входу
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Пошук
$search = "";
if (isset($_GET['search'])) {
    $search = trim($_GET['search']);
}

// Сортування
$sort_req  = isset($_GET['sort']) ? $_GET['sort'] : 'name'; 
$order_req = isset($_GET['order']) ? $_GET['order'] : 'ASC';

$columns_map = [
    'id'   => 'employee_id',
    'name' => 'full_name',
    'pos'  => 'position',
    'date' => 'hire_date'
];

$sql_col = $columns_map[$sort_req] ?? 'full_name';
$sql_order = ($order_req === 'DESC') ? 'DESC' : 'ASC';

function sortLink($key, $currentSort, $currentOrder, $searchStr) {
    $newOrder = ($currentSort === $key && $currentOrder === 'ASC') ? 'DESC' : 'ASC';
    return "?sort=$key&order=$newOrder" . $searchStr;
}

$search_url = $search ? "&search=" . urlencode($search) : "";

// Запит
$sql = "SELECT * FROM Employees";

if ($search) {
    $sql .= " WHERE full_name LIKE ? OR position LIKE ? OR phone LIKE ?";
    $sql .= " ORDER BY $sql_col $sql_order";
    
    $stmt = mysqli_prepare($link, $sql);
    $search_param = "%" . $search . "%";
    mysqli_stmt_bind_param($stmt, "sss", $search_param, $search_param, $search_param);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
} else {
    $sql .= " ORDER BY $sql_col $sql_order";
    $result = mysqli_query($link, $sql);
}

$employees = mysqli_fetch_all($result, MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Працівники</title>
    <link rel="stylesheet" href="style.css">
    <style>
        /* Стилі для пошуку */
        .search-form { display: flex; gap: 10px; margin-bottom: 20px; }
        .search-input { padding: 8px; border-radius: 4px; border: 1px solid #444; background: #252526; color: white; width: 250px; }
        .btn-search { padding: 8px 15px; background: #444; color: white; border: none; border-radius: 4px; cursor: pointer; }
        .btn-search:hover { background: #666; }

        /* Стилі для стрілок */
        th a { color: #9999cc; text-decoration: none; display: block; position: relative; }
        th a:hover { color: white; }
        th a::after { content: ' ⇅'; font-size: 0.8em; opacity: 0.5; }
        th a.active { color: white; text-decoration: underline; }
        th a.active::after { content: ' ▲'; opacity: 1; } 
        th a.active.desc::after { content: ' ▼'; }
    </style>
</head>
<body>

<div class="header-bar">
    <div class="container header-content" style="margin: 0 auto; padding: 0 30px; border: none; box-shadow: none;">
        <div class="logo">ARCHITECTURAL FIRM</div>
        <div>
            <span style="margin-right: 15px; color: #888;">
                Користувач: <strong style="color: #fff;"><?php echo htmlspecialchars($_SESSION['username']); ?></strong>
            </span>
            <a href="logout.php" class="btn btn-small btn-danger">Вийти</a>
        </div>
    </div>
</div>

<div class="container">
    
    <div class="nav-bar">
        <a href="index.php" class="btn-nav">Проєкти</a>
        <a href="materials.php" class="btn-nav">Матеріали</a>
        <a href="types.php" class="btn-nav">Типи проєктів</a>
        <a href="employees.php" class="btn-nav active">Працівники</a>
    </div>

    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <h2>Співробітники компанії</h2>
        
        <!-- Кнопка ДОДАТИ - тільки для менеджера -->
        <?php if ($_SESSION['role'] == 'manager'): ?>
            <a href="create_employee.php" class="btn btn-primary">Додати працівника</a>
        <?php endif; ?>
    </div>

    <!-- Форма пошуку -->
    <form method="GET" class="search-form">
        <input type="text" name="search" class="search-input" placeholder="Пошук працівника..." value="<?php echo htmlspecialchars($search); ?>">
        <button type="submit" class="btn-search">Знайти</button>
        <?php if($search): ?>
            <a href="employees.php" class="btn-search" style="text-decoration: none;">Скинути</a>
        <?php endif; ?>
    </form>

    <table>
        <thead>
            <tr>
                <th style="width: 5%;">
                    <a href="<?php echo sortLink('id', $sort_req, $sql_order, $search_url); ?>" 
                       class="<?php if($sort_req == 'id') echo 'active ' . strtolower($sql_order); ?>">
                       ID
                    </a>
                </th>
                <th style="width: 25%;">
                    <a href="<?php echo sortLink('name', $sort_req, $sql_order, $search_url); ?>" 
                       class="<?php if($sort_req == 'name') echo 'active ' . strtolower($sql_order); ?>">
                       ПІБ
                    </a>
                </th>
                <th style="width: 20%;">
                    <a href="<?php echo sortLink('pos', $sort_req, $sql_order, $search_url); ?>" 
                       class="<?php if($sort_req == 'pos') echo 'active ' . strtolower($sql_order); ?>">
                       Посада
                    </a>
                </th>
                <th style="width: 15%; color: #9999cc;">Телефон</th>
                <th style="width: 15%;">
                    <a href="<?php echo sortLink('date', $sort_req, $sql_order, $search_url); ?>" 
                       class="<?php if($sort_req == 'date') echo 'active ' . strtolower($sql_order); ?>">
                       Дата найму
                    </a>
                </th>

                <!-- Колонка дій тільки для менеджера -->
                <?php if ($_SESSION['role'] == 'manager'): ?>
                    <th style="text-align: right; width: 20%;">Управління</th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php if (count($employees) > 0): ?>
                <?php foreach ($employees as $row): ?>
                <tr>
                    <td style="color: #666;"><?php echo $row['employee_id']; ?></td>
                    <td style="color: #fff; font-weight: 500;"><?php echo htmlspecialchars($row['full_name']); ?></td>
                    <td><?php echo htmlspecialchars($row['position']); ?></td>
                    <td style="color: #8fa0e0;"><?php echo htmlspecialchars($row['phone']); ?></td>
                    <td style="color: #888;"><?php echo $row['hire_date']; ?></td>
                    
                    <?php if ($_SESSION['role'] == 'manager'): ?>
                        <td class="actions-cell">
                            <!-- Кнопки керування -->
                            <a href="edit_employee.php?id=<?php echo $row['employee_id']; ?>" 
                               class="btn btn-small">Редагувати</a>
                            
                            <a href="delete_employee.php?id=<?php echo $row['employee_id']; ?>" 
                               class="btn btn-small btn-danger"
                               onclick="return confirm('Видалити цього працівника?');">
                               Видалити
                            </a>
                        </td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6" style="text-align: center; padding: 20px; color: #888;">
                        Працівників не знайдено.
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

</body>
</html>