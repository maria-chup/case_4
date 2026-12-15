<?php
require_once 'includes/header.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$book_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// Получение информации о книге
$stmt = $pdo->prepare("
    SELECT b.*, c.name as category_name 
    FROM books b 
    LEFT JOIN categories c ON b.category_id = c.id 
    WHERE b.id = ?
");
$stmt->execute([$book_id]);
$book = $stmt->fetch();

if (!$book) {
    die("Книга не найдена");
}

// Обработка покупки или аренды
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    $rental_period = $_POST['rental_period'] ?? '';

    try {
        $pdo->beginTransaction();

        if ($action === 'buy') {
            // Проверка наличия книги
            if ($book['available_copies'] < 1) {
                throw new Exception("Книга временно недоступна");
            }

            // Создание записи о покупке
            $stmt = $pdo->prepare("
                INSERT INTO purchases (user_id, book_id, price) 
                VALUES (?, ?, ?)
            ");
            $stmt->execute([$_SESSION['user_id'], $book_id, $book['price']]);

            // Уменьшение количества доступных копий
            $stmt = $pdo->prepare("
                UPDATE books 
                SET available_copies = available_copies - 1 
                WHERE id = ? AND available_copies > 0
            ");
            $stmt->execute([$book_id]);

            $_SESSION['success'] = "Книга успешно куплена!";

        } elseif ($action === 'rent') {
            // Проверка наличия книги
            if ($book['available_copies'] < 1) {
                throw new Exception("Книга временно недоступна");
            }

            // Определение цены аренды
            $rental_price = $book["rental_price_" . $rental_period];

            // Определение даты окончания аренды
            $rental_end = date('Y-m-d', strtotime('+' . str_replace(['2weeks', '1month', '3months'], ['14 days', '1 month', '3 months'], $rental_period)));

            // Создание записи об аренде
            $stmt = $pdo->prepare("
                INSERT INTO rentals (user_id, book_id, rental_start, rental_end, rental_type) 
                VALUES (?, ?, CURDATE(), ?, ?)
            ");
            $stmt->execute([$_SESSION['user_id'], $book_id, $rental_end, $rental_period]);

            // Уменьшение количества доступных копий
            $stmt = $pdo->prepare("
                UPDATE books 
                SET available_copies = available_copies - 1 
                WHERE id = ? AND available_copies > 0
            ");
            $stmt->execute([$book_id]);

            $_SESSION['success'] = "Книга успешно арендована!";
        }

        $pdo->commit();
        redirect("book_details.php?id=" . $book_id);

    } catch (Exception $e) {
        $pdo->rollBack();
        $error = $e->getMessage();
    }
}
?>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-body">
                <h2 class="card-title"><?= h($book['title']) ?></h2>

                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success">
                        <?= h($_SESSION['success']) ?>
                        <?php unset($_SESSION['success']); ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($error)): ?>
                    <div class="alert alert-danger">
                        <?= h($error) ?>
                    </div>
                <?php endif; ?>

                <div class="book-details">
                    <p><strong>Автор:</strong> <?= h($book['author']) ?></p>
                    <p><strong>Категория:</strong> <?= h($book['category_name']) ?></p>
                    <p><strong>Год издания:</strong> <?= $book['publication_year'] ?></p>
                    <p><strong>Доступно копий:</strong> <?= $book['available_copies'] ?></p>
                    <p><strong>Описание:</strong><br><?= nl2br(h($book['description'])) ?></p>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card">
            <div class="card-body">
                <h4 class="card-title">Варианты покупки</h4>

                <?php if ($book['available_copies'] > 0): ?>
                    <!-- Покупка -->
                    <div class="mb-4">
                        <h5>Купить</h5>
                        <p class="price">Цена: <?= number_format($book['price'], 2) ?> ₽</p>
                        <form method="POST">
                            <input type="hidden" name="action" value="buy">
                            <button type="submit" class="btn btn-primary btn-block">Купить</button>
                        </form>
                    </div>

                    <!-- Аренда -->
                    <div>
                        <h5>Арендовать</h5>
                        <form method="POST">
                            <input type="hidden" name="action" value="rent">
                            <div class="form-group">
                                <select name="rental_period" class="form-control mb-2">
                                    <option value="2weeks">2 недели - <?= number_format($book['rental_price_2weeks'], 2) ?>
                                        ₽</option>
                                    <option value="1month">1 месяц - <?= number_format($book['rental_price_1month'], 2) ?> ₽
                                    </option>
                                    <option value="3months">3 месяца -
                                        <?= number_format($book['rental_price_3months'], 2) ?> ₽</option>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-success btn-block">Арендовать</button>
                        </form>
                    </div>
                <?php else: ?>
                    <div class="alert alert-warning">
                        К сожалению, книга временно недоступна
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
