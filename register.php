<?php
require_once 'includes/header.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $errors = [];

    // Валидация
    if (empty($username)) {
        $errors[] = "Введите имя пользователя";
    }
    if (empty($email)) {
        $errors[] = "Введите email";
    }
    if (empty($password)) {
        $errors[] = "Введите пароль";
    }
    if ($password !== $confirm_password) {
        $errors[] = "Пароли не совпадают";
    }

    if (empty($errors)) {
        // Проверка существующего пользователя
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        if ($stmt->rowCount() > 0) {
            $errors[] = "Пользователь с таким именем или email уже существует";
        } else {
            // Регистрация нового пользователя
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
            if ($stmt->execute([$username, $email, $hashed_password])) {
                $_SESSION['success'] = "Регистрация успешна! Теперь вы можете войти.";
                redirect('login.php');
            } else {
                $errors[] = "Ошибка при регистрации";
            }
        }
    }
}
?>

<div class="register-form">
    <h2 class="text-center mb-4">Регистрация</h2>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <?php foreach ($errors as $error): ?>
                <p class="mb-0"><?= h($error) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="POST">
        <div class="form-group">
            <label>Имя пользователя</label>
            <input type="text" name="username" class="form-control" value="<?= isset($username) ? h($username) : '' ?>">
        </div>
        <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" class="form-control" value="<?= isset($email) ? h($email) : '' ?>">
        </div>
        <div class="form-group">
            <label>Пароль</label>
            <input type="password" name="password" class="form-control">
        </div>
        <div class="form-group">
            <label>Подтверждение пароля</label>
            <input type="password" name="confirm_password" class="form-control">
        </div>
        <button type="submit" class="btn btn-primary btn-block">Зарегистрироваться</button>
    </form>
    <p class="text-center mt-3">
        Уже есть аккаунт? <a href="login.php">Войдите</a>
    </p>
</div>

<?php require_once 'includes/footer.php'; ?>
