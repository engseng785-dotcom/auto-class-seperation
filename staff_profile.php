<?php
require_once __DIR__ . '/config.php';
requireRole('staff');

try {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT id, username, full_name, email, role, created_at FROM users WHERE id=?");
    $stmt->execute([currentUserId()]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    $cstmt = $pdo->prepare("SELECT class_name FROM staff_class_assignments WHERE staff_user_id=? ORDER BY class_name");
    $cstmt->execute([currentUserId()]);
    $classes = $cstmt->fetchAll(PDO::FETCH_COLUMN);
} catch (Throwable $e) {
    $error = $e->getMessage();
}
?>

<?php include 'header.php'; ?>

<div class="row">
    <div class="col-12">
        <h2 class="mb-4"><i class="fas fa-id-badge"></i> Profile</h2>
    </div>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<div class="row">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header"><h5 class="mb-0">Personal Profile</h5></div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-4">Username</dt>
                    <dd class="col-sm-8"><?php echo htmlspecialchars($user['username'] ?? ''); ?></dd>
                    <dt class="col-sm-4">Full Name</dt>
                    <dd class="col-sm-8"><?php echo htmlspecialchars($user['full_name'] ?? '-'); ?></dd>
                    <dt class="col-sm-4">Email</dt>
                    <dd class="col-sm-8"><?php echo htmlspecialchars($user['email'] ?? '-'); ?></dd>
                    <dt class="col-sm-4">Role</dt>
                    <dd class="col-sm-8"><?php echo htmlspecialchars($user['role'] ?? 'staff'); ?></dd>
                    <dt class="col-sm-4">Created</dt>
                    <dd class="col-sm-8"><?php echo htmlspecialchars($user['created_at'] ?? '-'); ?></dd>
                </dl>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header"><h5 class="mb-0">Assigned Classes</h5></div>
            <div class="card-body">
                <?php if (!empty($classes)): ?>
                    <ul class="list-group">
                        <?php foreach ($classes as $c): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <?php echo htmlspecialchars($c); ?>
                                <span class="badge bg-primary">Assigned</span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <div class="text-muted">No classes assigned yet. Ask admin to assign your class.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>

