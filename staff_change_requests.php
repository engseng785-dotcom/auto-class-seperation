<?php
require_once __DIR__ . '/config.php';
requireRole('staff');

$message = '';
$messageType = 'info';

try {
    $pdo = getDBConnection();

    $stmt = $pdo->prepare("SELECT class_name FROM staff_class_assignments WHERE staff_user_id=? ORDER BY class_name");
    $stmt->execute([currentUserId()]);
    $assignedClasses = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (empty($assignedClasses)) {
        $message = 'No assigned classes. Ask admin to assign your class first.';
        $messageType = 'warning';
    }

    // Handle mark change request submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'submit_mark_request') {
        $studentId = (int)($_POST['student_id'] ?? 0);
        $subjectId = (int)($_POST['subject_id'] ?? 0);
        $newMark = (float)($_POST['new_mark'] ?? 0);
        $reason = trim($_POST['reason'] ?? '');
        
        if ($studentId <= 0 || $subjectId <= 0) throw new Exception('Please select student and subject.');
        
        $sstmt = $pdo->prepare("SELECT id, class FROM students WHERE id=?");
        $sstmt->execute([$studentId]);
        $student = $sstmt->fetch(PDO::FETCH_ASSOC);
        if (!$student) throw new Exception('Student not found.');
        if (!in_array($student['class'], $assignedClasses, true)) {
            throw new Exception('Not allowed (student not in your assigned class).');
        }
        
        // Get current mark
        $mstmt = $pdo->prepare("SELECT mark FROM student_marks WHERE student_id=? AND subject_id=?");
        $mstmt->execute([$studentId, $subjectId]);
        $currentMark = $mstmt->fetchColumn();
        $oldMark = $currentMark ?: null;
        
        // Insert mark change request
        $ins = $pdo->prepare("INSERT INTO mark_change_requests (staff_user_id, student_id, subject_id, old_mark, new_mark, reason) VALUES (?,?,?,?,?,?)");
        $ins->execute([currentUserId(), $studentId, $subjectId, $oldMark, $newMark, $reason]);
        
        $message = 'Mark change request submitted. Awaiting admin approval.';
        $messageType = 'info';
    }
    
    // Existing class change request handling
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'submit_request') {
        $studentId = (int)($_POST['student_id'] ?? 0);
        $toClass = trim($_POST['to_class'] ?? '');
        $reason = trim($_POST['reason'] ?? '');

        if ($studentId <= 0 || $toClass === '') throw new Exception('Please select student and target class.');

        $sstmt = $pdo->prepare("SELECT id, class FROM students WHERE id=?");
        $sstmt->execute([$studentId]);
        $student = $sstmt->fetch(PDO::FETCH_ASSOC);
        if (!$student) throw new Exception('Student not found.');
        if (!in_array($student['class'], $assignedClasses, true)) throw new Exception('Not allowed (student not in your assigned class).');

        $ins = $pdo->prepare("INSERT INTO class_change_requests (staff_user_id, student_id, from_class, to_class, reason) VALUES (?,?,?,?,?)");
        $ins->execute([currentUserId(), $studentId, $student['class'], $toClass, $reason]);
        $message = 'Request submitted successfully.';
        $messageType = 'success';
    }

    $students = [];
    if (!empty($assignedClasses)) {
        $in = implode(',', array_fill(0, count($assignedClasses), '?'));
        $slist = $pdo->prepare("SELECT id, student_name, student_no, class FROM students WHERE class IN ($in) ORDER BY class, student_name");
        $slist->execute($assignedClasses);
        $students = $slist->fetchAll(PDO::FETCH_ASSOC);
    }

    $classRequests = [];
    if (!empty($assignedClasses)) {
        $in = implode(',', array_fill(0, count($assignedClasses), '?'));
        // Get class change requests
        $crstmt = $pdo->prepare("
            SELECT 'class' AS request_type, r.id, r.student_id, r.from_class, r.to_class, r.reason, r.status, r.created_at,
                   s.student_name, s.student_no
            FROM class_change_requests r
            JOIN students s ON r.student_id = s.id
            WHERE r.staff_user_id=? AND s.class IN ($in)
            ORDER BY r.created_at DESC
            LIMIT 200
        ");
        $params = array_merge([currentUserId()], $assignedClasses);
        $crstmt->execute($params);
        $classRequests = $crstmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Get mark change requests
    $markRequests = $pdo->prepare("
        SELECT 'mark' AS request_type, r.id, r.student_id, r.subject_id, r.old_mark, r.new_mark, r.reason, r.status, r.created_at,
               s.student_name, s.student_no, sub.subject_name, sub.subject_code
        FROM mark_change_requests r
        JOIN students s ON r.student_id = s.id
        JOIN subjects sub ON r.subject_id = sub.id
        WHERE r.staff_user_id=?
        ORDER BY r.created_at DESC
        LIMIT 200
    ");
    $markRequests->execute([currentUserId()]);
    $markRequests = $markRequests->fetchAll(PDO::FETCH_ASSOC);
    
    // Merge all requests
    $allRequests = array_merge($classRequests, $markRequests);
    usort($allRequests, function($a, $b) {
        return strtotime($b['created_at']) - strtotime($a['created_at']);
    });
} catch (Throwable $e) {
    $message = 'Error: ' . $e->getMessage();
    $messageType = 'danger';
}
?>

<?php include 'header.php'; ?>

<div class="row">
    <div class="col-12">
        <h2 class="mb-4"><i class="fas fa-exchange-alt"></i> Change Requests</h2>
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
            <div class="card-header"><h5 class="mb-0">Submit Request</h5></div>
            <div class="card-body">
                <ul class="nav nav-tabs mb-3" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#class-tab" type="button">Class Change</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#mark-tab" type="button">Mark Change</button>
                    </li>
                </ul>
                
                <div class="tab-content">
                    <!-- Class Change Tab -->
                    <div id="class-tab" class="tab-pane fade show active" role="tabpanel">
                        <form method="POST">
                            <input type="hidden" name="action" value="submit_request">
                            <input type="hidden" name="request_type" value="class">
                            <div class="mb-3">
                                <label class="form-label">Student</label>
                                <select class="form-select" name="student_id"required>
                                    <option value="">-- choose --</option>
                                    <?php foreach (($students ?? []) as $s): ?>
                                        <option value="<?php echo (int)$s['id']; ?>">
                                            <?php echo htmlspecialchars($s['class'] . ' - ' . $s['student_name'] . ' (' . $s['student_no'] . ')'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">To Class</label>
                                <input type="text" class="form-control" name="to_class" placeholder="e.g. 3A / 5S1"required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Reason</label>
                                <textarea class="form-control" name="reason" rows="3" placeholder="Optional"></textarea>
                            </div>
                            <button class="btn btn-primary" type="submit"><i class="fas fa-paper-plane"></i> Submit Class Change</button>
                        </form>
                    </div>
                    
                    <!-- Mark Change Tab -->
                    <div id="mark-tab" class="tab-pane fade" role="tabpanel">
                        <form method="POST">
                            <input type="hidden" name="action" value="submit_mark_request">
                            <input type="hidden" name="request_type" value="mark">
                            <div class="mb-3">
                                <label class="form-label">Student</label>
                                <select class="form-select" name="student_id" id="mark_student_select"required onchange="loadStudentSubjects()">
                                    <option value="">-- choose --</option>
                                    <?php foreach (($students ?? []) as $s): ?>
                                        <option value="<?php echo (int)$s['id']; ?>" data-student-name="<?php echo htmlspecialchars($s['student_name']); ?>">
                                            <?php echo htmlspecialchars($s['class'] . ' - ' . $s['student_name'] . ' (' . $s['student_no'] . ')'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Subject</label>
                                <select class="form-select" name="subject_id" id="mark_subject_select"required>
                                    <option value="">-- select student first --</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">New Mark</label>
                                <input type="number" step="0.01" class="form-control" name="new_mark"required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Reason</label>
                                <textarea class="form-control" name="reason" rows="3" placeholder="Explain why this mark should be changed"required></textarea>
                            </div>
                            <button class="btn btn-primary" type="submit"><i class="fas fa-paper-plane"></i> Submit Mark Change</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header"><h5 class="mb-0">My Requests</h5></div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>Type</th>
                                <th>Student</th>
                                <th>Details</th>
                                <th>Status</th>
                                <th>Created</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (!empty($allRequests)): ?>
                            <?php foreach ($allRequests as $r): ?>
                                <tr>
                                    <td>
                                        <span class="badge bg-<?php echo $r['request_type'] === 'mark' ? 'info' : 'secondary'; ?>">
                                            <?php echo ucfirst($r['request_type']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($r['student_name'] . ' (' . $r['student_no'] . ')'); ?></td>
                                    <td>
                                        <?php if ($r['request_type'] === 'mark'): ?>
                                            <div><strong>Subject:</strong> <?php echo htmlspecialchars($r['subject_name'] ?? '-'); ?></div>
                                            <div><strong>Old:</strong> <?php echo $r['old_mark'] !== null ? htmlspecialchars($r['old_mark']) : 'N/A'; ?></div>
                                            <div><strong>New:</strong> <?php echo htmlspecialchars($r['new_mark']); ?></div>
                                        <?php else: ?>
                                            <div><strong>From:</strong> <?php echo htmlspecialchars($r['from_class']); ?></div>
                                            <div><strong>To:</strong> <?php echo htmlspecialchars($r['to_class']); ?></div>
                                        <?php endif; ?>
                                        <?php if (!empty($r['reason'])): ?>
                                            <div class="small text-muted"><em>Reason:</em> <?php echo htmlspecialchars($r['reason']); ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?php echo $r['status'] === 'approved' ? 'success' : ($r['status'] === 'rejected' ? 'danger' : 'warning'); ?>">
                                            <?php echo htmlspecialchars($r['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($r['created_at']); ?></td>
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

<script>
function loadStudentSubjects() {
    const studentSelect = document.getElementById('mark_student_select');
    const subjectSelect = document.getElementById('mark_subject_select');
    const studentId = studentSelect.value;
    
    if (!studentId) {
        subjectSelect.innerHTML = '<option value="">-- select student first --</option>';
        return;
    }
    
    fetch('staff_reports.php?action=get_student_marks&student_id=' + studentId)
        .then(r => r.json())
        .then(data => {
            let options = '<option value="">-- select subject --</option>';
            if (data.marks && data.marks.length > 0) {
                data.marks.forEach(m => {
                    const currentMark = m.mark !== null ? m.mark : 'N/A';
                    options += `<option value="${m.subject_id}" data-current-mark="${m.mark}">` +
                        `${m.subject_name} (${m.subject_code}) - Current: ${currentMark}</option>`;
                });
            } else {
                options = '<option value="">No subjects found</option>';
            }
            subjectSelect.innerHTML = options;
        })
        .catch(err => {
            console.error(err);
            subjectSelect.innerHTML = '<option value="">Error loading subjects</option>';
        });
}
</script>

<?php include 'footer.php'; ?>

