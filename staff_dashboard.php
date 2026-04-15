<?php
require_once __DIR__ . '/config.php';
requireRole('staff');

try {
    $pdo = getDBConnection();

    $stmt = $pdo->prepare("SELECT class_name FROM staff_class_assignments WHERE staff_user_id=? ORDER BY class_name");
    $stmt->execute([currentUserId()]);
    $classes = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $classCount = count($classes);
    $studentCount = 0;
    if ($classCount > 0) {
        $in = implode(',', array_fill(0, $classCount, '?'));
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM students WHERE class IN ($in)");
        $stmt->execute($classes);
        $studentCount = (int)$stmt->fetchColumn();
    }

    $notifStmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0");
    $notifStmt->execute([currentUserId()]);
    $unread = (int)$notifStmt->fetchColumn();
} catch (Throwable $e) {
    $error = $e->getMessage();
}
?>

<?php include 'header.php'; ?>

<div class="row">
    <div class="col-12">
        <h2 class="mb-4"><i class="fas fa-tachometer-alt"></i> Staff Dashboard</h2>
    </div>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-md-4">
        <div class="card bg-primary text-white">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-uppercase small">Assigned Classes</div>
                    <div class="h3 mb-0"><?php echo (int)$classCount; ?></div>
                </div>
                <i class="fas fa-chalkboard-teacher fa-2x"></i>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card bg-success text-white">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-uppercase small">Students</div>
                    <div class="h3 mb-0"><?php echo (int)$studentCount; ?></div>
                </div>
                <i class="fas fa-users fa-2x"></i>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card bg-warning">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-uppercase small">Unread Notifications</div>
                    <div class="h3 mb-0"><?php echo (int)$unread; ?></div>
                </div>
                <i class="fas fa-bell fa-2x"></i>
            </div>
        </div>
    </div>
</div>

<div class="row mt-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header"><h5 class="mb-0">Quick Links</h5></div>
            <div class="card-body d-flex flex-wrap gap-2">
                <a class="btn btn-outline-primary" href="staff_profile.php"><i class="fas fa-id-badge"></i> Profile</a>
                <a class="btn btn-outline-primary" href="staff_students.php"><i class="fas fa-users"></i> Students</a>
                <a class="btn btn-outline-primary" href="staff_reports.php"><i class="fas fa-file-alt"></i> Reports</a>
                <a class="btn btn-outline-primary" href="staff_change_requests.php"><i class="fas fa-exchange-alt"></i> Change Requests</a>
                <a class="btn btn-outline-primary" href="staff_notifications.php"><i class="fas fa-bell"></i> Notifications</a>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>

