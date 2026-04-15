<?php
require_once __DIR__ . '/config.php';
requireRole('admin');

$message = '';
$messageType = 'info';

function normalizeClassList(string $raw): array {
    $parts = preg_split('/[,\r\n]+/', $raw);
    $classes = [];
    foreach ($parts as $p) {
        $c = trim($p);
        if ($c !== '') $classes[] = $c;
    }
    $classes = array_values(array_unique($classes));
    sort($classes);
    return $classes;
}

try {
    $pdo = getDBConnection();

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
        $action = $_POST['action'];

        if ($action === 'create_staff') {
            $username = trim($_POST['username'] ?? '');
            $fullName = trim($_POST['full_name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $password = (string)($_POST['password'] ?? '');
            $classes = normalizeClassList($_POST['classes'] ?? '');

            if ($username === '' || $password === '') throw new Exception('Username and password are required.');

            $check = $pdo->prepare("SELECT id FROM users WHERE username=?");
            $check->execute([$username]);
            if ($check->fetch()) throw new Exception('Username already exists.');

            $hash = password_hash($password, PASSWORD_DEFAULT);
            $ins = $pdo->prepare("INSERT INTO users (username, password, email, role, full_name) VALUES (?,?,?,?,?)");
            $ins->execute([$username, $hash, $email ?: null, 'staff', $fullName ?: null]);
            $staffId = (int)$pdo->lastInsertId();

            if (!empty($classes)) {
                $astmt = $pdo->prepare("INSERT INTO staff_class_assignments (staff_user_id, class_name) VALUES (?,?)");
                foreach ($classes as $c) $astmt->execute([$staffId, $c]);
            }

            $message = 'Staff account created.';
            $messageType = 'success';
        }

        if ($action === 'update_assignments') {
            $staffId = (int)($_POST['staff_user_id'] ?? 0);
            $classes = normalizeClassList($_POST['classes'] ?? '');

            $u = $pdo->prepare("SELECT id FROM users WHERE id=? AND role='staff'");
            $u->execute([$staffId]);
            if (!$u->fetch()) throw new Exception('Staff not found.');

            $pdo->prepare("DELETE FROM staff_class_assignments WHERE staff_user_id=?")->execute([$staffId]);
            if (!empty($classes)) {
                $astmt = $pdo->prepare("INSERT INTO staff_class_assignments (staff_user_id, class_name) VALUES (?,?)");
                foreach ($classes as $c) $astmt->execute([$staffId, $c]);
            }
            $message = 'Assignments updated.';
            $messageType = 'success';
        }

        if ($action === 'delete_staff') {
            $staffId = (int)($_POST['staff_user_id'] ?? 0);
            $pdo->prepare("DELETE FROM users WHERE id=? AND role='staff'")->execute([$staffId]);
            $message = 'Staff deleted.';
            $messageType = 'warning';
        }
    }

    $staff = $pdo->query("SELECT id, username, full_name, email, created_at FROM users WHERE role='staff' ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
    $assignments = [];
    if (!empty($staff)) {
        $ids = array_map(fn($s) => (int)$s['id'], $staff);
        $in = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare("SELECT staff_user_id, class_name FROM staff_class_assignments WHERE staff_user_id IN ($in) ORDER BY class_name");
        $stmt->execute($ids);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $assignments[(int)$row['staff_user_id']][] = $row['class_name'];
        }
    }
} catch (Throwable $e) {
    $message = 'Error: ' . $e->getMessage();
    $messageType = 'danger';
}
?>

<?php include 'header.php'; ?>

<div class="row">
    <div class="col-12">
        <h2 class="mb-4"><i class="fas fa-user-shield"></i> Manage Staff</h2>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
        <?php echo htmlspecialchars($message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header"><h5 class="mb-0">Create Staff Account</h5></div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="create_staff">
                    <div class="mb-3">
                        <label class="form-label">Username</label>
                        <input class="form-control" name="username" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Full name</label>
                        <input class="form-control" name="full_name">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input class="form-control" type="email" name="email">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input class="form-control" type="password" name="password" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Assign classes (comma or new line)</label>
                        <textarea class="form-control" name="classes" rows="3" placeholder="e.g. 3A, 3B"></textarea>
                    </div>
                    <button class="btn btn-primary" type="submit"><i class="fas fa-user-plus"></i> Create</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card">
            <div class="card-header"><h5 class="mb-0">Staff List</h5></div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>Username</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Assigned classes</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (!empty($staff)): ?>
                            <?php foreach ($staff as $s): ?>
                                <?php $cls = $assignments[(int)$s['id']] ?? []; ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($s['username']); ?></td>
                                    <td><?php echo htmlspecialchars($s['full_name'] ?? '-'); ?></td>
                                    <td><?php echo htmlspecialchars($s['email'] ?? '-'); ?></td>
                                    <td>
                                        <?php if (!empty($cls)): ?>
                                            <?php foreach ($cls as $c): ?>
                                                <span class="badge bg-secondary"><?php echo htmlspecialchars($c); ?></span>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <span class="text-muted">None</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="d-flex flex-wrap gap-1">
                                        <button class="btn btn-sm btn-primary"
                                            onclick="openAssign(<?php echo (int)$s['id']; ?>,'<?php echo htmlspecialchars($s['username'], ENT_QUOTES); ?>','<?php echo htmlspecialchars(implode(', ', $cls), ENT_QUOTES); ?>')">
                                            Assign
                                        </button>
                                        <form method="POST" class="d-inline" onsubmit="return confirm('Delete this staff account?')">
                                            <input type="hidden" name="action" value="delete_staff">
                                            <input type="hidden" name="staff_user_id" value="<?php echo (int)$s['id']; ?>">
                                            <button class="btn btn-sm btn-danger" type="submit">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="5" class="text-center text-muted"><?php echo t('no_data_found'); ?></td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="assignModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Update Assignments</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="update_assignments">
                    <input type="hidden" name="staff_user_id" id="as_staff_id">
                    <div class="mb-2 text-muted small" id="as_staff_label"></div>
                    <div class="mb-3">
                        <label class="form-label">Classes (comma or new line)</label>
                        <textarea class="form-control" name="classes" id="as_classes" rows="4"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php echo t('cancel'); ?></button>
                    <button type="submit" class="btn btn-primary"><?php echo t('save'); ?></button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openAssign(id, username, classes) {
    document.getElementById('as_staff_id').value = id;
    document.getElementById('as_staff_label').textContent = 'Staff: ' + username;
    document.getElementById('as_classes').value = classes;
    const modal = new bootstrap.Modal(document.getElementById('assignModal'));
    modal.show();
}
</script>

<?php include 'footer.php'; ?>

