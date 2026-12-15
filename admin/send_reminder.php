<?php
require_once 'includes/header.php';

if (!isAdmin() || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    exit('Access denied');
}

$email = $_POST['email'] ?? '';
$book = $_POST['book'] ?? '';

if ($email && $book) {
    $to = $email;
    $subject = 'Напоминание о возврате книги';
    $message = "Здравствуйте!\n\n";
    $message .= "Напоминаем, что срок аренды книги '{$book}' истек.\n";
    $message .= "Пожалуйста, верните книгу в библиотеку.\n\n";
    $message .= "С уважением,\nАдминистрация книжного магазина";

    $headers = 'From: noreply@bookstore.com' . "\r\n" .
        'Reply-To: noreply@bookstore.com' . "\r\n" .
        'X-Mailer: PHP/' . phpversion();

    mail($to, $subject, $message, $headers);

    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false]);
}
