<?php
session_start();
require 'db.php';

$error = '';

// Якщо натиснули кнопку "Увійти"
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    // Шукаємо користувача в таблиці Users
    $stmt = mysqli_prepare($link, "SELECT user_id, username, password, role FROM Users WHERE username = ?");
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);

    // Перевіряємо пароль(хеш)
    if ($user) {
        if (password_verify($password, $user['password'])) {
            // Якщо все правильно, записуємо дані в сесію
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            header("Location: index.php");
            exit;
        } else {
            $error = "Невірний пароль";
        }
    } else {
        $error = "Користувача не знайдено";
    }
}
?>

<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Вхід у систему</title>
    <link rel="stylesheet" href="style.css">
    
    <style>
        label { 
            display: block; 
            margin-top: 15px; 
            color: #aaa; 
            margin-bottom: 5px; 
            font-size: 14px; 
        }
        
        input { 
            width: 100%; 
            padding: 12px; 
            background-color: #252526; 
            border: 1px solid #444; 
            color: white; 
            border-radius: 4px;
            box-sizing: border-box;
        }
        
        input:focus { 
            border-color: #666699; 
            outline: none; 
        }
        
        .btn-save {
            width: 100%;
            margin-top: 30px;
            padding: 15px;
            font-size: 16px;
            background-color: #666699;
            color: white;
            border-radius: 4px;
        }
        
        .btn-save:hover { 
            background-color: #555588; 
        }

        .login-wrapper {
            display: flex;
            align-items: center; 
            justify-content: center;
            height: 80vh;
        }
    </style>
</head>
<body>

<div class="login-wrapper">
    <div class="container" style="max-width: 500px;">
        
        <h2 style="margin-top: 20px; margin-bottom: 20px; text-align: center;">ВХІД У СИСТЕМУ</h2>

        <!-- Вивід помилки -->
        <?php if ($error): ?>
            <div style="background: #3e2020; color: #ffcccc; padding: 10px; border-radius: 4px; margin-bottom: 15px;">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            
            <label>Логін</label>
            <input type="text" name="username" required placeholder="Введіть ваш логін">

            <label>Пароль</label>
            <input type="password" name="password" required placeholder="Введіть пароль">

            <button type="submit" class="btn-save">Увійти</button>

        </form>
    </div>
</div>

</body>
</html>