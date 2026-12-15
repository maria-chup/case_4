<?php
session_start();

// Функция проверки авторизации пользователя
function isLoggedIn()
{
    return isset($_SESSION['user_id']);
}

// Функция проверки прав администратора
function isAdmin()
{
    return isset($_SESSION['is_admin']) && $_SESSION['is_admin'] == true;
}

// Функция для безопасного вывода данных
function h($str)
{
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

// Функция для редиректа
function redirect($path)
{
    header("Location: $path");
    exit();
}
