<?php
require_once 'includes/header.php';

if (!isAdmin()) {
    redirect('../login.php');
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'add') {
            $stmt = $pdo->prepare("
                INSERT INTO books (
                    title, author, category_id, publication_year, 
                    price, rental_price_2weeks, rental_price_1month, 
                    rental_price_3months, available_copies, description
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $_POST['title'],
                $_POST['author'],
                $_POST['category_id'],
                $_POST['publication_year'],
                $_POST['price'],
                $_POST['rental_price_2weeks'],
                $_POST['rental_price_1month'],
                $_POST['rental_price_3months'],
                $_POST['available_copies'],
                $_POST['description']
            ]);

            $_SESSION['success'] = "Книга успешно добавлена";

        } elseif ($action === 'edit') {
            $stmt = $pdo->prepare("
                UPDATE books SET 
                    title = ?, 
                    author = ?,
                    category_id = ?,
                    publication_year = ?,
                    price = ?,
                    rental_price_2weeks = ?,
                    rental_price_1month = ?,
                    rental_price_3months = ?,
                    available_copies = ?,
                    description = ?
                WHERE id = ?
            ");

            $stmt->execute([
                $_POST['title'],
                $_POST['author'],
                $_POST['category_id'],
                $_POST['publication_year'],
                $_POST['price'],
                $_POST['rental_price_2weeks'],
                $_POST['rental_price_1month'],
                $_POST['rental_price_3months'],
                $_POST['available_copies'],
                $_POST['description'],
                $_POST['id']
            ]);

            $_SESSION['success'] = "Книга успешно обновлена";
        }
    } catch (PDOException $e) {
        $_SESSION['error'] = "Ошибка: " . $e->getMessage();
    }
}

redirect('books.php');
