<?php
require_once 'includes/header.php';

if (!isAdmin()) {
    redirect('../login.php');
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'edit') {
        $id = (int) $_POST['id'];
        $name = trim($_POST['name']);

        if (!empty($name)) {
            try {
                $stmt = $pdo->prepare("UPDATE categories SET name = ? WHERE id = ?");
                $stmt->execute([$name, $id]);
                $_SESSION['success'] = "Категория успешно обновлена";
            } catch (PDOException $e) {
                $_SESSION['error'] = "Ошибка: Такая категория уже существует";
            }
        }
    }
}

redirect('categories.php');
