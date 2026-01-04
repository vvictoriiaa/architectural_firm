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
$sort_req  = isset($_GET['sort']) ? $_GET['sort'] : 'id';
$order_req = isset($_GET['order']) ? $_GET['order'] : 'ASC';

$columns_map = [
    'id'    => 'type_id',
    'name'  => 'type_name',
    'price' => 'design_price_sqm'
];

// Визначаємо колонку
$sql_col = $columns_map[$sort_req] ?? 'type_id';
$sql_order = ($order_req === 'DESC') ? 'DESC' : 'ASC';

// Функція для генерації посилань (з урахуванням пошуку)
function sortLink($key, $currentSort, $currentOrder, $searchStr) {
    $newOrder = ($currentSort === $key && $currentOrder === 'ASC') ? 'DESC' : 'ASC';
    return "?sort=$key&order=$newOrder" . $searchStr;
}

$search_url = $search ? "&search=" . urlencode($search) : "";

// Базовий запит
$sql = "SELECT * FROM Project_Types";

// Якщо є пошук
if ($search) {
    $sql .= " WHERE type_name LIKE ?";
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

$types = mysqli_fetch_all($result, MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Типи проєктів</title>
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
        <a href="types.php" class="btn-nav active">Типи проєктів</a>
        <a href="employees.php" class="btn-nav">Працівники</a>
    </div>

    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <h2>Типи проєктів та розцінки</h2>
        
        <!-- Кнопка СТВОРИТИ доступна ТІЛЬКИ Менеджеру -->
        <?php if ($_SESSION['role'] == 'manager'): ?>
            <a href="create_type.php" class="btn btn-primary">Додати тип</a>
        <?php endif; ?>
    </div>

    <!-- Форма пошуку -->
    <form method="GET" class="search-form">
        <input type="text" name="search" class="search-input" placeholder="Пошук типу..." value="<?php echo htmlspecialchars($search); ?>">
        <button type="submit" class="btn-search">Знайти</button>
        <?php if($search): ?>
            <a href="types.php" class="btn-search" style="text-decoration: none;">Скинути</a>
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
                <th style="width: 50%;">
                    <a href="<?php echo sortLink('name', $sort_req, $sql_order, $search_url); ?>" 
                       class="<?php if($sort_req == 'name') echo 'active ' . strtolower($sql_order); ?>">
                       Назва типу послуги
                    </a>
                </th>
                <th style="width: 20%;">
                    <a href="<?php echo sortLink('price', $sort_req, $sql_order, $search_url); ?>" 
                       class="<?php if($sort_req == 'price') echo 'active ' . strtolower($sql_order); ?>">
                       Вартість робіт (за м²)
                    </a>
                </th>

                <!-- Колонка дій тільки для менеджера -->
                <?php if ($_SESSION['role'] == 'manager'): ?>
                    <th style="text-align: right; width: 20%;">Управління</th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php if (count($types) > 0): ?>
                <?php foreach ($types as $row): ?>
                <tr>
                    <td style="color: #666;"><?php echo $row['type_id']; ?></td>
                    <td style="color: #fff; font-weight: 500;"><?php echo htmlspecialchars($row['type_name']); ?></td>
                    <td style="color: #666699; font-weight: bold;"><?php echo $row['design_price_sqm']; ?> грн</td>
                    
                    <?php if ($_SESSION['role'] == 'manager'): ?>
                        <td class="actions-cell">
                            <a href="edit_type.php?id=<?php echo $row['type_id']; ?>" 
                               class="btn btn-small">
                               Редагувати
                            </a>
                            
                            <a href="delete_type.php?id=<?php echo $row['type_id']; ?>" 
                               class="btn btn-small btn-danger"
                               onclick="return confirm('Видалити цей тип проєкту?');">
                               Видалити
                            </a>
                        </td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="4" style="text-align: center; padding: 20px; color: #888;">
                        Типів проєктів не знайдено.
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

</body>
</html>