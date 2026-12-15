<?php
require_once 'includes/header.php';

// Получение параметров фильтрации
$category_id = isset($_GET['category']) ? (int) $_GET['category'] : null;
$author = isset($_GET['author']) ? trim($_GET['author']) : null;
$year = isset($_GET['year']) ? (int) $_GET['year'] : null;
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'title';

// Базовый SQL запрос
$sql = "SELECT b.*, c.name as category_name 
        FROM books b 
        LEFT JOIN categories c ON b.category_id = c.id 
        WHERE 1=1";
$params = [];

// Добавление условий фильтрации
if ($category_id) {
    $sql .= " AND b.category_id = ?";
    $params[] = $category_id;
}
if ($author) {
    $sql .= " AND b.author LIKE ?";
    $params[] = "%$author%";
}
if ($year) {
    $sql .= " AND b.publication_year = ?";
    $params[] = $year;
}

// Сортировка
switch ($sort) {
    case 'year_desc':
        $sql .= " ORDER BY b.publication_year DESC";
        break;
    case 'year_asc':
        $sql .= " ORDER BY b.publication_year ASC";
        break;
    case 'author':
        $sql .= " ORDER BY b.author";
        break;
    default:
        $sql .= " ORDER BY b.title";
}

// Получение книг
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$books = $stmt->fetchAll();

// Получение категорий для фильтра
$stmt = $pdo->query("SELECT * FROM categories ORDER BY name");
$categories = $stmt->fetchAll();

// Получение уникальных авторов
$stmt = $pdo->query("SELECT DISTINCT author FROM books ORDER BY author");
$authors = $stmt->fetchAll();

// Получение уникальных годов
$stmt = $pdo->query("SELECT DISTINCT publication_year FROM books ORDER BY publication_year DESC");
$years = $stmt->fetchAll();
?>

<div class="row">
    <!-- Фильтры -->
    <div class="col-md-3">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Фильтры</h5>
            </div>
            <div class="card-body">
                <form method="GET" id="filterForm">
                    <div class="form-group">
                        <label>Категория</label>
                        <select name="category" class="form-control">
                            <option value="">Все категории</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>" <?= $category_id == $cat['id'] ? 'selected' : '' ?>>
                                    <?= h($cat['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Автор</label>
                        <select name="author" class="form-control">
                            <option value="">Все авторы</option>
                            <?php foreach ($authors as $auth): ?>
                                <option value="<?= $auth['author'] ?>" <?= $author == $auth['author'] ? 'selected' : '' ?>>
                                    <?= h($auth['author']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Год издания</label>
                        <select name="year" class="form-control">
                            <option value="">Все годы</option>
                            <?php foreach ($years as $y): ?>
                                <option value="<?= $y['publication_year'] ?>" <?= $year == $y['publication_year'] ? 'selected' : '' ?>>
                                    <?= $y['publication_year'] ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Сортировка</label>
                        <select name="sort" class="form-control">
                            <option value="title" <?= $sort == 'title' ? 'selected' : '' ?>>По названию</option>
                            <option value="author" <?= $sort == 'author' ? 'selected' : '' ?>>По автору</option>
                            <option value="year_desc" <?= $sort == 'year_desc' ? 'selected' : '' ?>>Сначала новые</option>
                            <option value="year_asc" <?= $sort == 'year_asc' ? 'selected' : '' ?>>Сначала старые</option>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">Применить</button>
                    <a href="index.php" class="btn btn-secondary btn-block">Сбросить</a>
                </form>
            </div>
        </div>
    </div>

    <!-- Список книг -->
    <div class="col-md-9">
        <div class="row">
            <?php foreach ($books as $book): ?>
                <div class="col-md-4 mb-4">
                    <div class="card book-card">
                        <div class="card-body">
                            <h5 class="card-title"><?= h($book['title']) ?></h5>
                            <p class="card-text">
                                <strong>Автор:</strong> <?= h($book['author']) ?><br>
                                <strong>Категория:</strong> <?= h($book['category_name']) ?><br>
                                <strong>Год:</strong> <?= $book['publication_year'] ?><br>
                                <strong>Цена:</strong> <?= number_format($book['price'], 2) ?> ₽
                            </p>
                            <?php if (isLoggedIn()): ?>
                                <a href="book_details.php?id=<?= $book['id'] ?>" class="btn btn-primary btn-block">Подробнее</a>
                            <?php else: ?>
                                <a href="login.php" class="btn btn-secondary btn-block">Войдите для покупки</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>

            <?php if (empty($books)): ?>
                <div class="col-12">
                    <div class="alert alert-info">
                        Книги не найдены
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
    $(document).ready(function () {
        // Автоматическое обновление при изменении фильтров
        $('#filterForm select').change(function () {
            $('#filterForm').submit();
        });
    });
</script>

<?php require_once 'includes/footer.php'; ?>
