<?php
require_once __DIR__ . '/config.php';
requireRole('staff');

// Handle AJAX request for student marks
if (isset($_GET['action']) && $_GET['action'] === 'get_student_marks') {
    header('Content-Type: application/json');
    try {
        $pdo = getDBConnection();
        $studentId = (int)($_GET['student_id'] ?? 0);
        
        // Verify student belongs to staff's assigned class
        $stmt = $pdo->prepare("SELECT class FROM students WHERE id=?");
        $stmt->execute([$studentId]);
        $student = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$student) {
            echo json_encode(['error' => 'Student not found']);
            exit;
        }
        
        // Check if staff has access to this student
        $assignedClasses = $pdo->prepare("SELECT class_name FROM staff_class_assignments WHERE staff_user_id=?");
        $assignedClasses->execute([currentUserId()]);
        $classes = $assignedClasses->fetchAll(PDO::FETCH_COLUMN);
        
        if (!in_array($student['class'], $classes, true)) {
            echo json_encode(['error' => 'Access denied']);
            exit;
        }
        
        // Get student marks with subject info
        $marksStmt = $pdo->prepare("
            SELECT sm.mark, s.subject_name, s.subject_code, s.id AS subject_id
            FROM student_marks sm
            JOIN subjects s ON sm.subject_id = s.id
            WHERE sm.student_id = ?
            ORDER BY s.subject_name
        ");
        $marksStmt->execute([$studentId]);
        $marks = $marksStmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode(['marks' => $marks]);
    } catch(Throwable $e) {
        echo json_encode(['error' => $e->getMessage()]);
    }
    exit;
}

$message = '';
$messageType = 'info';

try {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT class_name FROM staff_class_assignments WHERE staff_user_id=? ORDER BY class_name");
    $stmt->execute([currentUserId()]);
    $classes = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $selectedClass = $_GET['class'] ?? '';
    if ($selectedClass !== '' && !in_array($selectedClass, $classes, true)) $selectedClass = '';

    if (empty($classes)) {
        $message = 'No assigned classes. Ask admin to assign your class first.';
        $messageType = 'warning';
    }
} catch (Throwable $e) {
    $message = 'Error: ' . $e->getMessage();
    $messageType = 'danger';
}
?>

<?php include 'header.php'; ?>

<div class="row">
    <div class="col-12">
        <h2 class="mb-4"><i class="fas fa-file-alt"></i> Reports</h2>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
        <?php echo htmlspecialchars($message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header"><h5 class="mb-0">Class Reports</h5></div>
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-6">
                <label class="form-label">Select Class</label>
                <select class="form-select" name="class" required>
                    <option value="">-- choose --</option>
                    <?php foreach (($classes ?? []) as $c): ?>
                        <option value="<?php echo htmlspecialchars($c); ?>" <?php echo $selectedClass === $c ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($c); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6 d-flex gap-2">
                <button class="btn btn-primary" type="submit"><i class="fas fa-filter"></i> Load</button>
                <?php if (!empty($selectedClass)): ?>
                    <a class="btn btn-danger" target="_blank" href="report_pdf.php?class=<?php echo urlencode($selectedClass); ?>">
                        <i class="fas fa-file-pdf"></i> Download/Print PDF
                    </a>
                    <a class="btn btn-success" href="report_excel.php?class=<?php echo urlencode($selectedClass); ?>">
                        <i class="fas fa-file-excel"></i> Download Excel
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<?php include 'footer.php'; ?>

