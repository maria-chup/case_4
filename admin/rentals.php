<?php
require_once 'includes/header.php';

if (!isAdmin()) {
    redirect('../login.php');
}

// Обработка возврата книги
if (isset($_POST['return'])) {
    $rental_id = (int) $_POST['return'];
    try {
        $pdo->beginTransaction();

        // Получаем информацию об аренде
        $stmt = $pdo->prepare("SELECT book_id FROM rentals WHERE id = ?");
        $stmt->execute([$rental_id]);
        $rental = $stmt->fetch();

        if ($rental) {
            // Обновляем статус аренды
            $stmt = $pdo->prepare("UPDATE rentals SET status = 'returned' WHERE id = ?");
            $stmt->execute([$rental_id]);

            // Увеличиваем количество доступных копий
            $stmt = $pdo->prepare("UPDATE books SET available_copies = available_copies + 1 WHERE id = ?");
            $stmt->execute([$rental['book_id']]);

            $pdo->commit();
            $_SESSION['success'] = "Книга успешно возвращена";
        }
    } catch (PDOException $e) {
        $pdo->rollBack();
        $_SESSION['error'] = "Ошибка при возврате книги";
    }
    redirect('rentals.php');
}

// Получение списка активных аренд
$active_rentals = $pdo->query("
    SELECT r.*, b.title as book_title, u.username, u.email
    FROM rentals r 
    JOIN books b ON r.book_id = b.id 
    JOIN users u ON r.user_id = u.id 
    WHERE r.status = 'active'
    ORDER BY r.rental_end ASC
")->fetchAll();

// Получение истории аренд
$rental_history = $pdo->query("
    SELECT r.*, b.title as book_title, u.username
    FROM rentals r 
    JOIN books b ON r.book_id = b.id 
    JOIN users u ON r.user_id = u.id 
    WHERE r.status = 'returned'
    ORDER BY r.rental_end DESC
    LIMIT 50
")->fetchAll();
?>

<h2 class="mb-4">Управление арендой</h2>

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

<!-- Активные аренды -->
<div class="card mb-4">
    <div class="card-header">
        <h4 class="mb-0">Активные аренды</h4>
    </div>
    <div class="card-body">
        <?php if ($active_rentals): ?>
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Книга</th>
                            <th>Читатель</th>
                            <th>Email</th>
                            <th>Начало аренды</th>
                            <th>Окончание аренды</th>
                            <th>Тип аренды</th>
                            <th>Статус</th>
                            <th>Действия</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($active_rentals as $rental): ?>
                            <tr class="<?= strtotime($rental['rental_end']) < time() ? 'table-danger' : '' ?>">
                                <td><?= h($rental['book_title']) ?></td>
                                <td><?= h($rental['username']) ?></td>
                                <td><?= h($rental['email']) ?></td>
                                <td><?= date('d.m.Y', strtotime($rental['rental_start'])) ?></td>
                                <td><?= date('d.m.Y', strtotime($rental['rental_end'])) ?></td>
                                <td>
                                    <?php
                                    switch ($rental['rental_type']) {
                                        case '2weeks':
                                            echo '2 недели';
                                            break;
                                        case '1month':
                                            echo '1 месяц';
                                            break;
                                        case '3months':
                                            echo '3 месяца';
                                            break;
                                    }
                                    ?>
                                </td>
                                <td>
                                    <?php if (strtotime($rental['rental_end']) < time()): ?>
                                        <span class="badge badge-danger">Просрочено</span>
                                    <?php else: ?>
                                        <span class="badge badge-success">Активно</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <form method="POST" class="d-inline"
                                        onsubmit="return confirm('Подтвердить возврат книги?');">
                                        <input type="hidden" name="return" value="<?= $rental['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-success">Возврат</button>
                                    </form>
                                    <?php if (strtotime($rental['rental_end']) < time()): ?>
                                        <button class="btn btn-sm btn-warning send-reminder" data-email="<?= h($rental['email']) ?>"
                                            data-book="<?= h($rental['book_title']) ?>">
                                            Напомнить
                                        </button>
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

<!-- История аренд -->
<div class="card">
    <div class="card-header">
        <h4 class="mb-0">История аренд</h4>
    </div>
    <div class="card-body">
        <?php if ($rental_history): ?>
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Книга</th>
                            <th>Читатель</th>
                            <th>Период аренды</th>
                            <th>Тип аренды</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rental_history as $rental): ?>
                            <tr>
                                <td><?= h($rental['book_title']) ?></td>
                                <td><?= h($rental['username']) ?></td>
                                <td>
                                    <?= date('d.m.Y', strtotime($rental['rental_start'])) ?> -
                                    <?= date('d.m.Y', strtotime($rental['rental_end'])) ?>
                                </td>
                                <td>
                                    <?php
                                    switch ($rental['rental_type']) {
                                        case '2weeks':
                                            echo '2 недели';
                                            break;
                                        case '1month':
                                            echo '1 месяц';
                                            break;
                                        case '3months':
                                            echo '3 месяца';
                                            break;
                                    }
                                    ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="text-muted">История аренд пуста</p>
        <?php endif; ?>
    </div>
</div>

<!-- Скрипт для отправки напоминаний -->
<script>
    $(document).ready(function () {
        $('.send-reminder').click(function () {
            var email = $(this).data('email');
            var book = $(this).data('book');

            $.post('send_reminder.php', {
                email: email,
                book: book
            }, function (response) {
                alert('Напоминание отправлено');
            });
        });
    });
</script>

<?php require_once 'includes/footer.php'; ?>
