<?php
require_once 'includes/header.php';

if (!isAdmin()) {
    redirect('../login.php');
}

// Обработка добавления категории
if (isset($_POST['action']) && $_POST['action'] === 'add') {
    $name = trim($_POST['name']);
    if (!empty($name)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO categories (name) VALUES (?)");
            $stmt->execute([$name]);
            $_SESSION['success'] = "Категория успешно добавлена";
        } catch (PDOException $e) {
            $_SESSION['error'] = "Ошибка: Такая категория уже существует";
        }
    }
    redirect('categories.php');
}

// Обработка удаления категории
if (isset($_POST['delete'])) {
    $id = (int) $_POST['delete'];
    try {
        $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
        $stmt->execute([$id]);
        $_SESSION['success'] = "Категория успешно удалена";
    } catch (PDOException $e) {
        $_SESSION['error'] = "Ошибка: Нельзя удалить категорию, которая используется в книгах";
    }
    redirect('categories.php');
}

// Получение списка категорий с количеством книг
$categories = $pdo->query("
    SELECT c.*, COUNT(b.id) as book_count 
    FROM categories c 
    LEFT JOIN books b ON c.id = b.category_id 
    GROUP BY c.id 
    ORDER BY c.name
")->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>Управление категориями</h2>
    <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#addCategoryModal">
        Добавить категорию
    </button>
</div>

<?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success">
        <?= h($_SESSION['success']) ?>
        <?php unset($_SESSION['success']); ?>
    </div>
<?php endif; ?>

<?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-danger">
        <?= h($_SESSION['error']) ?>
        <?php unset($_SESSION['error']); ?>
    </div>
<?php endif; ?>

<!-- Таблица категорий -->
<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Название</th>
                        <th>Количество книг</th>
                        <th>Действия</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categories as $category): ?>
                        <tr>
                            <td><?= h($category['name']) ?></td>
                            <td><?= $category['book_count'] ?></td>
                            <td>
                                <button class="btn btn-sm btn-primary edit-category" data-id="<?= $category['id'] ?>"
                                    data-name="<?= h($category['name']) ?>" data-toggle="modal"
                                    data-target="#editCategoryModal">
                                    Изменить
                                </button>
                                <?php if ($category['book_count'] == 0): ?>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Вы уверены?');">
                                        <input type="hidden" name="delete" value="<?= $category['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">Удалить</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Модальное окно добавления категории -->
<div class="modal fade" id="addCategoryModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Добавить категорию</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Название категории</label>
                        <input type="text" name="name" class="form-control" required>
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

<!-- Модальное окно редактирования категории -->
<div class="modal fade" id="editCategoryModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Редактировать категорию</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <form action="category_actions.php" method="POST">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Название категории</label>
                        <input type="text" name="name" class="form-control" required>
                        <input type="hidden" name="id">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Отмена</button>
                    <button type="submit" name="action" value="edit" class="btn btn-primary">Сохранить</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    $(document).ready(function () {
        $('.edit-category').click(function () {
            var id = $(this).data('id');
            var name = $(this).data('name');
            $('#editCategoryModal input[name="id"]').val(id);
            $('#editCategoryModal input[name="name"]').val(name);
        });
    });
</script>

<?php require_once 'includes/footer.php'; ?>
