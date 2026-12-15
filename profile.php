<?php
require_once 'includes/header.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

// Получение покупок пользователя
$stmt = $pdo->prepare("
    SELECT p.*, b.title, b.author 
    FROM purchases p 
    JOIN books b ON p.book_id = b.id 
    WHERE p.user_id = ? 
    ORDER BY p.purchase_date DESC
");
$stmt->execute([$_SESSION['user_id']]);
$purchases = $stmt->fetchAll();

// Получение активных аренд
$stmt = $pdo->prepare("
    SELECT r.*, b.title, b.author 
    FROM rentals r 
    JOIN books b ON r.book_id = b.id 
    WHERE r.user_id = ? AND r.status = 'active' 
    ORDER BY r.rental_end ASC
");
$stmt->execute([$_SESSION['user_id']]);
$active_rentals = $stmt->fetchAll();

// Получение истории аренд
$stmt = $pdo->prepare("
    SELECT r.*, b.title, b.author 
    FROM rentals r 
    JOIN books b ON r.book_id = b.id 
    WHERE r.user_id = ? AND r.status != 'active' 
    ORDER BY r.rental_end DESC
");
$stmt->execute([$_SESSION['user_id']]);
$rental_history = $stmt->fetchAll();
?>

<h2>Мой профиль</h2>

<div class="row mt-4">
    <!-- Активные аренды -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h4 class="mb-0">Активные аренды</h4>
            </div>
            <div class="card-body">
                <?php if ($active_rentals): ?>
                    <div class="list-group">
                        <?php foreach ($active_rentals as $rental): ?>
                            <div class="list-group-item">
                                <h5 class="mb-1"><?= h($rental['title']) ?></h5>
                                <p class="mb-1">Автор: <?= h($rental['author']) ?></p>
                                <small>
                                    Срок аренды: <?= date('d.m.Y', strtotime($rental['rental_start'])) ?> -
                                    <?= date('d.m.Y', strtotime($rental['rental_end'])) ?>
                                </small>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted">Нет активных аренд</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Купленные книги -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h4 class="mb-0">Мои покупки</h4>
            </div>
            <div class="card-body">
                <?php if ($purchases): ?>
                    <div class="list-group">
                        <?php foreach ($purchases as $purchase): ?>
                            <div class="list-group-item">
                                <h5 class="mb-1"><?= h($purchase['title']) ?></h5>
                                <p class="mb-1">Автор: <?= h($purchase['author']) ?></p>
                                <small>
                                    Дата покупки: <?= date('d.m.Y', strtotime($purchase['purchase_date'])) ?><br>
                                    Цена: <?= number_format($purchase['price'], 2) ?> ₽
                                </small>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted">Нет купленных книг</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- История аренд -->
<div class="card mt-4">
    <div class="card-header">
        <h4 class="mb-0">История аренд</h4>
    </div>
    <div class="card-body">
        <?php if ($rental_history): ?>
            <div class="list-group">
                <?php foreach ($rental_history as $rental): ?>
                    <div class="list-group-item">
                        <h5 class="mb-1"><?= h($rental['title']) ?></h5>
                        <p class="mb-1">Автор: <?= h($rental['author']) ?></p>
                        <small>
                            Период: <?= date('d.m.Y', strtotime($rental['rental_start'])) ?> -
                            <?= date('d.m.Y', strtotime($rental['rental_end'])) ?><br>
                            Статус: <?= $rental['status'] === 'returned' ? 'Возвращена' : 'Просрочена' ?>
                        </small>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="text-muted">История аренд пуста</p>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
