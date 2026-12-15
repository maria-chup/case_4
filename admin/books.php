<?php
require_once 'includes/header.php';

if (!isAdmin()) {
    redirect('../login.php');
}

// Обработка удаления книги
if (isset($_POST['delete'])) {
    $id = (int) $_POST['delete'];
    $stmt = $pdo->prepare("DELETE FROM books WHERE id = ?");
    $stmt->execute([$id]);
    $_SESSION['success'] = "Книга успешно удалена";
    redirect('books.php');
}

// Получение списка книг
$stmt = $pdo->query("
    SELECT b.*, c.name as category_name 
    FROM books b 
    LEFT JOIN categories c ON b.category_id = c.id 
    ORDER BY b.title
");
$books = $stmt->fetchAll();

// Получение категорий для формы добавления
$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>Управление книгами</h2>
    <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#addBookModal">
        Добавить книгу
    </button>
</div>

<?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success">
        <?= h($_SESSION['success']) ?>
        <?php unset($_SESSION['success']); ?>
    </div>
<?php endif; ?>

<!-- Таблица книг -->
<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Название</th>
                        <th>Автор</th>
                        <th>Категория</th>
                        <th>Год</th>
                        <th>Цена</th>
                        <th>В наличии</th>
                        <th>Действия</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($books as $book): ?>
                        <tr>
                            <td><?= h($book['title']) ?></td>
                            <td><?= h($book['author']) ?></td>
                            <td><?= h($book['category_name']) ?></td>
                            <td><?= $book['publication_year'] ?></td>
                            <td><?= number_format($book['price'], 2) ?> ₽</td>
                            <td><?= $book['available_copies'] ?></td>
                            <td>
                                <button class="btn btn-sm btn-primary edit-book" data-id="<?= $book['id'] ?>"
                                    data-toggle="modal" data-target="#editBookModal">
                                    Изменить
                                </button>
                                <form method="POST" class="d-inline" onsubmit="return confirm('Вы уверены?');">
                                    <input type="hidden" name="delete" value="<?= $book['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-danger">Удалить</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Модальное окно добавления книги -->
<div class="modal fade" id="addBookModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Добавить книгу</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <form action="book_actions.php" method="POST">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Название</label>
                        <input type="text" name="title" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Автор</label>
                        <input type="text" name="author" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Категория</label>
                        <select name="category_id" class="form-control" required>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?= $category['id'] ?>"><?= h($category['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Год издания</label>
                        <input type="number" name="publication_year" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Цена</label>
                        <input type="number" step="0.01" name="price" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Цена аренды (2 недели)</label>
                        <input type="number" step="0.01" name="rental_price_2weeks" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Цена аренды (1 месяц)</label>
                        <input type="number" step="0.01" name="rental_price_1month" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Цена аренды (3 месяца)</label>
                        <input type="number" step="0.01" name="rental_price_3months" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Количество копий</label>
                        <input type="number" name="available_copies" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Описание</label>
                        <textarea name="description" class="form-control" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Отмена</button>
                    <button type="submit" name="action" value="add" class="btn btn-primary">Добавить</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
