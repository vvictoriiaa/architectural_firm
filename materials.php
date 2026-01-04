<?php
session_start();
require 'db.php';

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

// Асоціативний масив
$columns_map = [
    'id'    => 'material_id',
    'name'  => 'material_name',
    'price' => 'price'
];

$sql_col = $columns_map[$sort_req] ?? 'material_name';
$sql_order = ($order_req === 'DESC') ? 'DESC' : 'ASC';

// Функція для генерації посилань
function sortLink($key, $currentSort, $currentOrder, $searchStr) {
    $newOrder = ($currentSort === $key && $currentOrder === 'ASC') ? 'DESC' : 'ASC';
    return "?sort=$key&order=$newOrder" . $searchStr;
}

$search_url = $search ? "&search=" . urlencode($search) : "";

// Базовий запит
$sql = "SELECT * FROM Materials";

// Якщо є пошук
if ($search) {
    $sql .= " WHERE material_name LIKE ?";
    $sql .= " ORDER BY $sql_col $sql_order";
    
    $stmt = mysqli_prepare($link, $sql);
    $search_param = "%" . $search . "%";
    mysqli_stmt_bind_param($stmt, "s", $search_param);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
} else {
    // Звичайний запит
    $sql .= " ORDER BY $sql_col $sql_order";
    $result = mysqli_query($link, $sql);
}

$materials = mysqli_fetch_all($result, MYSQLI_ASSOC);
?>


<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Довідник матеріалів</title>
    <link rel="stylesheet" href="style.css">
    <style>
        /* Стилі для стрілок сортування */
        th a { color: #9999cc; text-decoration: none; display: block; position: relative; }
        th a:hover { color: white; }
        th a::after { content: ' ⇅'; font-size: 0.8em; opacity: 0.5; }
        
        /* Активна колонка */
        th a.active { color: white; text-decoration: underline; }
        th a.active::after { content: ' ▲'; opacity: 1; } 
        th a.active.desc::after { content: ' ▼'; }
        
        /* Стилі для пошуку */
        .search-form { display: flex; gap: 10px; margin-bottom: 20px; }
        .search-input { padding: 8px; border-radius: 4px; border: 1px solid #444; background: #252526; color: white; width: 250px; }
        .btn-search { padding: 8px 15px; background: #444; color: white; border: none; border-radius: 4px; cursor: pointer; }
        .btn-search:hover { background: #666; }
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
        <a href="materials.php" class="btn-nav active">Матеріали</a>
        <a href="types.php" class="btn-nav">Типи проєктів</a>
        <a href="employees.php" class="btn-nav">Працівники</a>
    </div>

    <!-- Заголовок і кнопка додавання -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <h2>Матеріали</h2>
        
        <!-- Кнопка СТВОРИТИ доступна ТІЛЬКИ Менеджеру -->
        <?php if ($_SESSION['role'] == 'manager'): ?>
            <a href="create_material.php" class="btn btn-primary">Додати матеріал</a>
        <?php endif; ?>
    </div>

    <form method="GET" class="search-form">
        <input type="text" name="search" class="search-input" placeholder="Пошук матеріалу..." value="<?php echo htmlspecialchars($search); ?>">
        <button type="submit" class="btn-search">Знайти</button>
        <?php if($search): ?>
            <a href="materials.php" class="btn-search" style="text-decoration: none;">Скинути</a>
        <?php endif; ?>
    </form>

    <table>
        <thead>
            <tr>
                <th style="width: 10%;">
                    <a href="<?php echo sortLink('id', $sort_req, $sql_order, $search_url); ?>" 
                       class="<?php if($sort_req == 'id') echo 'active ' . strtolower($sql_order); ?>">
                       ID
                    </a>
                </th>
                
                <th style="width: 40%;">
                    <a href="<?php echo sortLink('name', $sort_req, $sql_order, $search_url); ?>" 
                       class="<?php if($sort_req == 'name') echo 'active ' . strtolower($sql_order); ?>">
                       Назва матеріалу
                    </a>
                </th>
                
                <th style="width: 15%;">Од. виміру</th>
                
                <th style="width: 15%;">
                    <a href="<?php echo sortLink('price', $sort_req, $sql_order, $search_url); ?>" 
                       class="<?php if($sort_req == 'price') echo 'active ' . strtolower($sql_order); ?>">
                       Ціна за одиницю
                    </a>
                </th>

                <!-- Колонка дій тільки для менеджера -->
                <?php if ($_SESSION['role'] == 'manager'): ?>
                    <th style="text-align: right; width: 20%;">Управління</th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php if (count($materials) > 0): ?>
                <?php foreach ($materials as $row): ?>
                <tr>
                    <td style="color: #666;"><?php echo $row['material_id']; ?></td>
                    <td style="color: #fff; font-weight: 500;"><?php echo htmlspecialchars($row['material_name']); ?></td>
                    <td><?php echo htmlspecialchars($row['unit']); ?></td>
                    <td style="color: #666699; font-weight: bold;"><?php echo $row['price']; ?> грн</td>
                    
                    <?php if ($_SESSION['role'] == 'manager'): ?>
                        <td class="actions-cell">
                            <a href="edit_material.php?id=<?php echo $row['material_id']; ?>" class="btn btn-small">Редагувати</a>
                            <a href="delete_material.php?id=<?php echo $row['material_id']; ?>" 
                               class="btn btn-small btn-danger"
                               onclick="return confirm('Видалити цей матеріал?');">
                               Видалити
                            </a>
                        </td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5" style="text-align: center; padding: 20px; color: #888;">
                        Матеріалів не знайдено.
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

</body>
</html>