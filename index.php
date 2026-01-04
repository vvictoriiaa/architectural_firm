<?php
// Починаємо сесію, щоб знати, хто зайшов на сайт
session_start(); 

// Якщо користувач НЕ увійшов - викидаємо на Login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

require 'db.php';

// Пошук
$search = "";
if (isset($_GET['search'])) {
    $search = trim($_GET['search']);
}

// Сортування
$sort_req  = isset($_GET['sort']) ? $_GET['sort'] : 'id';
$order_req = isset($_GET['order']) ? $_GET['order'] : 'DESC';

// Асоціативний масив (параметр в URL => колонка в базі)
$columns_map = [
    'id'      => 'p.project_id',
    'name'    => 'p.project_name',
    'client'  => 'c.full_name',
    'type'    => 't.type_name',
    'manager' => 'e.full_name',
    'area'    => 'p.area',
    'status'  => 'CAST(p.status AS CHAR)',
    'cost'    => 'total_cost'
];

// Визначаємо колонку і порядок 
$sql_col = $columns_map[$sort_req] ?? 'p.project_id';

// Перевіряємо порядок: дозволяємо тільки ASC або DESC.
$sql_order = ($order_req === 'ASC') ? 'ASC' : 'DESC';


// Функція для генерації посилань у шапці таблиці
function sortLink($key, $currentSort, $currentOrder, $searchStr) {
    $newOrder = ($currentSort === $key && $currentOrder === 'DESC') ? 'ASC' : 'DESC';
    return "?sort=$key&order=$newOrder" . $searchStr;
}

$search_url = $search ? "&search=" . urlencode($search) : "";

$sql = "SELECT 
            p.project_id,
            p.project_name,
            p.area,
            p.status,
            c.full_name AS client_name,
            e.full_name AS manager_name,
            t.type_name,
            (p.area * t.design_price_sqm) + IFNULL(SUM(m.price * pm.quantity), 0) AS total_cost
        FROM Projects p
        JOIN Clients c ON p.client_id = c.client_id
        JOIN Employees e ON p.employee_id = e.employee_id
        JOIN Project_Types t ON p.type_id = t.type_id
        LEFT JOIN Project_Materials pm ON p.project_id = pm.project_id
        LEFT JOIN Materials m ON pm.material_id = m.material_id";

// Пошук за ім'ям проєкту, клієнта або матеріалу
if ($search) {
    $sql .= " WHERE p.project_name LIKE ? 
              OR c.full_name LIKE ? 
              OR t.type_name LIKE ? 
              OR e.full_name LIKE ? 
              OR p.status LIKE ?
              OR m.material_name LIKE ?";
              
    // Групуємо результати по ID проєкту, щоб сума матеріалів рахувалась коректно
    $sql .= " GROUP BY p.project_id";
    $sql .= " ORDER BY $sql_col $sql_order";
    
    // Підготовлений запит (захист від небезпечних скриптів через пошук)
    $stmt = mysqli_prepare($link, $sql);
    $search_param = "%" . $search . "%"; 
    mysqli_stmt_bind_param($stmt, "ssssss", $search_param, $search_param, $search_param, $search_param, $search_param, $search_param);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
} else {
    // Якщо пошуку немає, просто групуємо і сортуємо
    $sql .= " GROUP BY p.project_id";
    $sql .= " ORDER BY $sql_col $sql_order";
    $result = mysqli_query($link, $sql);
}

// Перетворюємо отримані дані в масив
$projects = mysqli_fetch_all($result, MYSQLI_ASSOC);

$total_projects = count($projects);
?>

<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Architectural Firm - Projects</title>
    <link rel="stylesheet" href="style.css">
    
    <!-- Для пошуку -->
    <style>
        .search-form {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }
        .search-input {
            padding: 8px;
            border-radius: 4px;
            border: 1px solid #444;
            background: #252526;
            color: white;
            width: 250px;
        }
        .btn-search {
            padding: 8px 15px;
            background: #444;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        .btn-search:hover { background: #666; }

         /* Стрілки сортування */
        th a { color: #9999cc; text-decoration: none; display: block; position: relative; }
        th a:hover { color: white; }
        th a::after { content: ' ⇅'; font-size: 0.8em; opacity: 0.5; }
        
        th a.active { color: white; text-decoration: underline; }
        th a.active::after { content: ' ▼'; opacity: 1; } 
        th a.active.asc::after { content: ' ▲'; }
    </style>
</head>
<body>

<!-- Шапка сайту -->
<div class="header-bar">
    <div class="container header-content" style="margin: 0 auto; padding: 0 30px; border: none; box-shadow: none;">
        <div class="logo">ARCHITECTURAL FIRM</div>
        <div>
            <!-- Логін і роль того, хто зайшов -->
            <span style="margin-right: 15px; color: #888;">
                Користувач: <strong style="color: #fff;"><?php echo htmlspecialchars($_SESSION['username']); ?></strong> <!-- Перетворення символів на текст -->
                <span style="font-size: 0.9em; color: #666699;">(<?php echo htmlspecialchars($_SESSION['role']); ?>)</span>
            </span>
            <a href="logout.php" class="btn btn-small btn-danger">Вийти</a>
        </div>
    </div>
</div>

<div class="container">
    
    <!-- Навігація -->
    <div class="nav-bar">
        <a href="index.php" class="btn-nav active">Проєкти</a>
        <a href="materials.php" class="btn-nav">Матеріали</a>
        <a href="types.php" class="btn-nav">Типи проєктів</a>
        <a href="employees.php" class="btn-nav">Працівники</a>
    </div>

    <!-- Заголовок -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
        <h2>Список проєктів</h2>
        
        <!-- Створити проєкт (тільки менеджери) -->
        <?php if ($_SESSION['role'] == 'manager'): ?>
            <a href="create.php" class="btn btn-primary">Створити новий проєкт</a>
        <?php endif; ?>
    </div>

    <!-- Для пошуку -->
    <form method="GET" class="search-form">
        <input type="text" name="search" class="search-input" placeholder="Пошук" value="<?php echo htmlspecialchars($search); ?>">
        <button type="submit" class="btn-search">Знайти</button>
        <?php if($search): ?>
            <a href="index.php" class="btn-search" style="text-decoration: none;">Скинути</a>
        <?php endif; ?>
    </form>

    <!-- Таблиця з даними -->
    <table>
        <thead>
            <tr>
                 <th style="width: 5%;">
                    <a href="<?php echo sortLink('id', $sort_req, $sql_order, $search_url); ?>" 
                       class="<?php if($sort_req == 'id') echo 'active ' . strtolower($sql_order); ?>">ID</a>
                </th>
                <th style="width: 20%;">
                    <a href="<?php echo sortLink('name', $sort_req, $sql_order, $search_url); ?>"
                       class="<?php if($sort_req == 'name') echo 'active ' . strtolower($sql_order); ?>">Назва проєкту</a>
                </th>
                <th style="width: 15%;">
                    <a href="<?php echo sortLink('client', $sort_req, $sql_order, $search_url); ?>"
                       class="<?php if($sort_req == 'client') echo 'active ' . strtolower($sql_order); ?>">Клієнт</a>
                </th>
                <th style="width: 10%;">
                    <a href="<?php echo sortLink('type', $sort_req, $sql_order, $search_url); ?>"
                       class="<?php if($sort_req == 'type') echo 'active ' . strtolower($sql_order); ?>">Тип</a>
                </th>
                <th style="width: 15%;">
                    <a href="<?php echo sortLink('manager', $sort_req, $sql_order, $search_url); ?>"
                       class="<?php if($sort_req == 'manager') echo 'active ' . strtolower($sql_order); ?>">Менеджер</a>
                </th>
                
                <!-- Нова колонка Бюджет -->
                <th style="width: 10%;">
                    <a href="<?php echo sortLink('cost', $sort_req, $sql_order, $search_url); ?>"
                       class="<?php if($sort_req == 'cost') echo 'active ' . strtolower($sql_order); ?>">Бюджет</a>
                </th>

                <th style="width: 10%;">
                    <a href="<?php echo sortLink('status', $sort_req, $sql_order, $search_url); ?>"
                       class="<?php if($sort_req == 'status') echo 'active ' . strtolower($sql_order); ?>">Статус</a>
                </th>
                <th style="text-align: right;">Управління</th>
            </tr>
        </thead>
        <tbody>
            <!-- Якщо є проєкти - виводимо їх -->
            <?php if (count($projects) > 0): ?>
                <?php foreach ($projects as $row): ?>
                <tr>
                    <td style="color: #666;"><?php echo $row['project_id']; ?></td>
                    <td style="color: #fff; font-weight: 500; font-size: 16px;"><?php echo htmlspecialchars($row['project_name']); ?></td>
                    <td><?php echo htmlspecialchars($row['client_name']); ?></td>
                    <td><?php echo htmlspecialchars($row['type_name']); ?></td>
                    <td><?php echo htmlspecialchars($row['manager_name']); ?></td>
                    
                    <!-- Виводимо розрахований бюджет -->
                    <td style="color: #666699; font-weight: bold;">
                        <?php echo number_format($row['total_cost'], 2, '.', ' '); ?> грн
                    </td>
                    
                    <td>
                        <?php 
                            $st = $row['status'];
                            $color = '#888'; 
                            if ($st == 'New') $color = '#8585ad';
                            if ($st == 'In Progress') $color = '#5151a4ff';
                            if ($st == 'Completed') $color = '#339966';
                            if ($st == 'On Hold') $color = '#d65a5a';
                        ?>
                        <span class="status-badge" style="color: <?php echo $color; ?>; border: 1px solid <?php echo $color; ?>;">
                            <?php echo $st; ?>
                        </span>
                    </td>

                    <td class="actions-cell">
                        <!-- Кнопка ІНФО доступна всім -->
                        <a href="view.php?id=<?php echo $row['project_id']; ?>" class="btn btn-small">Інфо</a>

                        <!-- Кнопки РЕДАГУВАТИ/ВИДАЛИТИ доступні тільки Менеджеру -->
                        <?php if ($_SESSION['role'] == 'manager'): ?>
                            <a href="edit.php?id=<?php echo $row['project_id']; ?>" class="btn btn-small">Редагувати</a>
                            <a href="delete.php?id=<?php echo $row['project_id']; ?>" 
                               class="btn btn-small btn-danger"
                               onclick="return confirm('Ви впевнені, що хочете видалити цей проєкт?');">
                               Видалити
                            </a>
                            
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            
            <!-- Якщо нічого не знайдено -->
            <?php else: ?>
                <tr>
                    <td colspan="8" style="text-align: center; padding: 20px; color: #888;">
                        За вашим запитом нічого не знайдено.
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

</body>
</html>