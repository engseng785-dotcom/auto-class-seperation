<?php
require_once __DIR__ . '/config.php';
requireRole(['admin','staff']);

$message = '';
$messageType = 'info';

try {
    $pdo = getDBConnection();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $old = (string)($_POST['old_password'] ?? '');
        $new = (string)($_POST['new_password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');

        if ($new === '' || strlen($new) < 6) throw new Exception('New password must be at least 6 characters.');
        if ($new !== $confirm) throw new Exception('New password and confirm password do not match.');

        $stmt = $pdo->prepare("SELECT password FROM users WHERE id=?");
        $stmt->execute([currentUserId()]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row || !password_verify($old, $row['password'])) throw new Exception('Old password is incorrect.');

        $hash = password_hash($new, PASSWORD_DEFAULT);
        $pdo->prepare("UPDATE users SET password=? WHERE id=?")->execute([$hash, currentUserId()]);

        $message = 'Password updated successfully.';
        $messageType = 'success';
    }
} catch (Throwable $e) {
    $message = 'Error: ' . $e->getMessage();
    $messageType = 'danger';
}
?>

<?php include 'header.php'; ?>

<div class="row">
    <div class="col-12">
        <h2 class="mb-4"><i class="fas fa-key"></i> Change Password</h2>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
        <?php echo htmlspecialchars($message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header"><h5 class="mb-0">Change Password</h5></div>
            <div class="card-body">
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Old password</label>
                        <input type="password" class="form-control" name="old_password" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">New password</label>
                        <input type="password" class="form-control" name="new_password" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Confirm new password</label>
                        <input type="password" class="form-control" name="confirm_password" required>
                    </div>
                    <button class="btn btn-primary" type="submit"><i class="fas fa-save"></i> <?php echo t('save'); ?></button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>

