<?php
require_once __DIR__ . '/config.php';
requireRole('staff');

$message = '';
$messageType = 'info';

try {
    $pdo = getDBConnection();

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'mark_read') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("UPDATE notifications SET is_read=1 WHERE id=? AND user_id=?");
        $stmt->execute([$id, currentUserId()]);
        $message = 'Notification marked as read.';
        $messageType = 'success';
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'mark_all_read') {
        $stmt = $pdo->prepare("UPDATE notifications SET is_read=1 WHERE user_id=?");
        $stmt->execute([currentUserId()]);
        $message = 'All notifications marked as read.';
        $messageType = 'success';
    }

    $stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 200");
    $stmt->execute([currentUserId()]);
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $message = 'Error: ' . $e->getMessage();
    $messageType = 'danger';
}
?>

<?php include 'header.php'; ?>

<div class="row">
    <div class="col-12">
        <h2 class="mb-4"><i class="fas fa-bell"></i> Notifications</h2>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
        <?php echo htmlspecialchars($message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Notifications</h5>
        <form method="POST" class="m-0">
            <input type="hidden" name="action" value="mark_all_read">
            <button class="btn btn-sm btn-outline-primary" type="submit">Mark all as read</button>
        </form>
    </div>
    <div class="card-body">
        <?php if (!empty($notifications)): ?>
            <div class="list-group">
                <?php foreach ($notifications as $n): ?>
                    <div class="list-group-item">
                        <div class="d-flex justify-content-between align-items-start">
                            <div class="me-3">
                                <div class="d-flex align-items-center gap-2">
                                    <strong><?php echo htmlspecialchars($n['title']); ?></strong>
                                    <?php if (!(int)$n['is_read']): ?>
                                        <span class="badge bg-warning text-dark">NEW</span>
                                    <?php endif; ?>
                                </div>
                                <div class="text-muted small"><?php echo htmlspecialchars($n['created_at']); ?></div>
                                <div class="mt-2"><?php echo nl2br(htmlspecialchars($n['message'])); ?></div>
                            </div>
                            <?php if (!(int)$n['is_read']): ?>
                                <form method="POST" class="m-0">
                                    <input type="hidden" name="action" value="mark_read">
                                    <input type="hidden" name="id" value="<?php echo (int)$n['id']; ?>">
                                    <button class="btn btn-sm btn-outline-success" type="submit">Mark read</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="text-center text-muted"><?php echo t('no_data_found'); ?></div>
        <?php endif; ?>
    </div>
</div>

<?php include 'footer.php'; ?>

