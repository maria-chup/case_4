<?php
require_once 'includes/header.php';

if (!isAdmin()) {
    redirect('../login.php');
}

// Получение статистики
$stats = [
    'books' => $pdo->query("SELECT COUNT(*) FROM books")->fetchColumn(),
    'users' => $pdo->query("SELECT COUNT(*) FROM users WHERE is_admin = 0")->fetchColumn(),
    'active_rentals' => $pdo->query("SELECT COUNT(*) FROM rentals WHERE status = 'active'")->fetchColumn(),
    'overdue_rentals' => $pdo->query("SELECT COUNT(*) FROM rentals WHERE status = 'active' AND rental_end < CURDATE()")->fetchColumn()
];

// Получение последних арендованных книг
$recent_rentals = $pdo->query("
    SELECT r.*, b.title, u.username 
    FROM rentals r 
    JOIN books b ON r.book_id = b.id 
    JOIN users u ON r.user_id = u.id 
    WHERE r.status = 'active' 
    ORDER BY r.rental_end ASC 
    LIMIT 5
")->fetchAll();
?>

<div class="admin-dashboard">
    <h2>Панель администратора</h2>

    <!-- Статистика -->
    <div class="row mt-4">
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <h5 class="card-title">Всего книг</h5>
                    <h2><?= $stats['books'] ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <h5 class="card-title">Пользователей</h5>
                    <h2><?= $stats['users'] ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-info text-white">
                <div class="card-body">
                    <h5 class="card-title">Активных аренд</h5>
                    <h2><?= $stats['active_rentals'] ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-white">
                <div class="card-body">
                    <h5 class="card-title">Просроченных</h5>
                    <h2><?= $stats['overdue_rentals'] ?></h2>
                </div>
            </div>
        </div>
    </div>

    <!-- Быстрые действия -->
    <div class="row mt-4">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="mb-0">Быстрые действия</h4>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <a href="books.php" class="btn btn-primary btn-block">Управление книгами</a>
                        </div>
                        <div class="col-md-3">
                            <a href="categories.php" class="btn btn-secondary btn-block">Управление категориями</a>
                        </div>
                        <div class="col-md-3">
                            <a href="rentals.php" class="btn btn-info btn-block">Управление арендой</a>
                        </div>
                        <div class="col-md-3">
                            <a href="users.php" class="btn btn-success btn-block">Управление пользователями</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Последние аренды -->
    <div class="card mt-4">
        <div class="card-header">
            <h4 class="mb-0">Последние активные аренды</h4>
        </div>
        <div class="card-body">
            <?php if ($recent_rentals): ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Книга</th>
                                <th>Пользователь</th>
                                <th>Дата начала</th>
                                <th>Дата окончания</th>
                                <th>Статус</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_rentals as $rental): ?>
                                <tr class="<?= strtotime($rental['rental_end']) < time() ? 'table-danger' : '' ?>">
                                    <td><?= h($rental['title']) ?></td>
                                    <td><?= h($rental['username']) ?></td>
                                    <td><?= date('d.m.Y', strtotime($rental['rental_start'])) ?></td>
                                    <td><?= date('d.m.Y', strtotime($rental['rental_end'])) ?></td>
                                    <td>
                                        <?php if (strtotime($rental['rental_end']) < time()): ?>
                                            <span class="badge badge-danger">Просрочено</span>
                                        <?php else: ?>
                                            <span class="badge badge-success">Активно</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="text-muted">Нет активных аренд</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
