<?php
require_once __DIR__ . '/config.php';
requireRole('staff');

$message = '';
$messageType = 'info';

try {
    $pdo = getDBConnection();

    // Assigned classes
    $stmt = $pdo->prepare("SELECT class_name FROM staff_class_assignments WHERE staff_user_id=? ORDER BY class_name");
    $stmt->execute([currentUserId()]);
    $assignedClasses = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $selectedClass = $_GET['class'] ?? '';
    $q = trim($_GET['q'] ?? '');

    if (!empty($selectedClass) && !in_array($selectedClass, $assignedClasses, true)) {
        $selectedClass = '';
    }

    // Update allowed fields and submit change requests
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';
        
        // Direct update of basic info (name, gender, race, religion)
        if ($action === 'update_student') {
            $studentId = (int)($_POST['id'] ?? 0);
            $studentName = trim($_POST['student_name'] ?? '');
            $gender= $_POST['gender'] ?? '';
            $race = $_POST['race'] ?? '';
            $religion = $_POST['religion'] ?? '';

            $sstmt = $pdo->prepare("SELECT id, class FROM students WHERE id=?");
            $sstmt->execute([$studentId]);
            $student = $sstmt->fetch(PDO::FETCH_ASSOC);
            if (!$student) throw new Exception('Student not found');
            if (!in_array($student['class'], $assignedClasses, true)) {
                throw new Exception('Not allowed to edit this student (not in your assigned class).');
            }

            if ($studentName === '' || !in_array($gender, ['male', 'female'], true)) throw new Exception('Invalid data');
            if (!in_array($race, ['melayu','cina','indian','other'], true) || !in_array($religion, ['islam','buddhism','christianity','hinduism','other'], true)) {
                throw new Exception('Invalid data');
            }

            $ustmt = $pdo->prepare("UPDATE students SET student_name=?, gender=?, race=?, religion=? WHERE id=?");
            $ustmt->execute([$studentName, $gender, $race, $religion, $studentId]);
            $message = 'Student updated successfully.';
            $messageType = 'success';
        }
        
        // Submit mark change request (requires admin approval)
        if ($action === 'submit_mark_change') {
            $studentId = (int)($_POST['student_id'] ?? 0);
            $subjectId = (int)($_POST['subject_id'] ?? 0);
            $newMark = (float)($_POST['new_mark'] ?? 0);
            $reason = trim($_POST['reason'] ?? '');
            
            $sstmt = $pdo->prepare("SELECT id, class FROM students WHERE id=?");
            $sstmt->execute([$studentId]);
            $student = $sstmt->fetch(PDO::FETCH_ASSOC);
            if (!$student) throw new Exception('Student not found');
            if (!in_array($student['class'], $assignedClasses, true)) {
                throw new Exception('Not allowed (student not in your assigned class).');
            }
            
            // Get current mark
            $mstmt = $pdo->prepare("SELECT mark FROM student_marks WHERE student_id=? AND subject_id=?");
            $mstmt->execute([$studentId, $subjectId]);
            $currentMark = $mstmt->fetchColumn();
            $oldMark = $currentMark ?: null;
            
            // Insert change request
            $ins = $pdo->prepare("INSERT INTO mark_change_requests (staff_user_id, student_id, subject_id, old_mark, new_mark, reason) VALUES (?,?,?,?,?,?)");
            $ins->execute([currentUserId(), $studentId, $subjectId, $oldMark, $newMark, $reason]);
            
            $message = 'Mark change request submitted. Awaiting admin approval.';
            $messageType = 'info';
        }
        
        // Submit class change request (requires admin approval)
        if ($action === 'submit_class_change') {
            $studentId = (int)($_POST['student_id'] ?? 0);
            $toClass = trim($_POST['to_class'] ?? '');
            $reason = trim($_POST['reason'] ?? '');
            
            if ($studentId <= 0 || $toClass === '') throw new Exception('Please select student and target class.');
            
            $sstmt = $pdo->prepare("SELECT id, class FROM students WHERE id=?");
            $sstmt->execute([$studentId]);
            $student = $sstmt->fetch(PDO::FETCH_ASSOC);
            if (!$student) throw new Exception('Student not found.');
            if (!in_array($student['class'], $assignedClasses, true)) {
                throw new Exception('Not allowed (student not in your assigned class).');
            }
            
            $ins = $pdo->prepare("INSERT INTO class_change_requests (staff_user_id, student_id, from_class, to_class, reason) VALUES (?,?,?,?,?)");
            $ins->execute([currentUserId(), $studentId, $student['class'], $toClass, $reason]);
            
            $message = 'Class change request submitted. Awaiting admin approval.';
            $messageType = 'info';
        }
    }

    $students = [];
    if (!empty($assignedClasses)) {
        $params = [];
        $where = [];

        $in = implode(',', array_fill(0, count($assignedClasses), '?'));
        $where[] = "class IN ($in)";
        $params = array_merge($params, $assignedClasses);

        if ($selectedClass !== '') {
            $where[] = "class = ?";
            $params[] = $selectedClass;
        }
        if ($q !== '') {
            $where[] = "(student_name LIKE ? OR student_no LIKE ?)";
            $params[] = '%' . $q . '%';
            $params[] = '%' . $q . '%';
        }

        $sql = "SELECT id, student_name, student_no, class, gender, race, religion FROM students WHERE " . implode(' AND ', $where) . " ORDER BY class, student_name";
        $lstmt = $pdo->prepare($sql);
        $lstmt->execute($params);
        $students = $lstmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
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
        <h2 class="mb-4"><i class="fas fa-users"></i> Students</h2>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
        <?php echo htmlspecialchars($message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="card mb-3">
    <div class="card-header"><h5 class="mb-0">Search</h5></div>
    <div class="card-body">
        <form class="row g-2" method="GET">
            <div class="col-md-4">
                <label class="form-label">Class</label>
                <select name="class" class="form-select">
                    <option value="">All assigned classes</option>
                    <?php foreach (($assignedClasses ?? []) as $c): ?>
                        <option value="<?php echo htmlspecialchars($c); ?>" <?php echo $selectedClass === $c ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($c); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Student name / student no</label>
                <input type="text" class="form-control" name="q" value="<?php echo htmlspecialchars($q); ?>" placeholder="Search...">
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button class="btn btn-primary w-100" type="submit"><i class="fas fa-search"></i> Search</button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header"><h5 class="mb-0">Student List</h5></div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead class="table-dark">
                    <tr>
                        <th><?php echo t('name'); ?></th>
                        <th><?php echo t('student_no'); ?></th>
                        <th><?php echo t('class'); ?></th>
                        <th><?php echo t('gender'); ?></th>
                        <th><?php echo t('race'); ?></th>
                        <th><?php echo t('religion'); ?></th>
                        <th>Marks</th>
                        <th><?php echo t('action'); ?></th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!empty($students)): ?>
                    <?php foreach ($students as $s): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($s['student_name']); ?></td>
                            <td><?php echo htmlspecialchars($s['student_no']); ?></td>
                            <td><span class="badge bg-secondary"><?php echo htmlspecialchars($s['class']); ?></span></td>
                            <td><?php echo htmlspecialchars($s['gender']); ?></td>
                            <td><?php echo htmlspecialchars($s['race']); ?></td>
                            <td><?php echo htmlspecialchars($s['religion']); ?></td>
                            <td>
                                <button class="btn btn-sm btn-info" onclick="viewMarks(<?php echo (int)$s['id']; ?>,'<?php echo htmlspecialchars($s['student_name'], ENT_QUOTES); ?>')">
                                    <i class="fas fa-chart-bar"></i> View/Edit Marks
                                </button>
                            </td>
                            <td>
                                <button class="btn btn-sm btn-primary"
                                    onclick="editStudent(
                                        <?php echo (int)$s['id']; ?>,
                                        '<?php echo htmlspecialchars($s['student_name'], ENT_QUOTES); ?>',
                                        '<?php echo htmlspecialchars($s['gender'], ENT_QUOTES); ?>',
                                        '<?php echo htmlspecialchars($s['race'], ENT_QUOTES); ?>',
                                        '<?php echo htmlspecialchars($s['religion'], ENT_QUOTES); ?>'
                                    )">
                                    <i class="fas fa-edit"></i> <?php echo t('edit'); ?>
                                </button>
                                <button class="btn btn-sm btn-warning" onclick="changeClass(<?php echo (int)$s['id']; ?>,'<?php echo htmlspecialchars($s['student_name'], ENT_QUOTES); ?>','<?php echo htmlspecialchars($s['class'], ENT_QUOTES); ?>')">
                                    <i class="fas fa-exchange-alt"></i> Change Class
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="7" class="text-center text-muted"><?php echo t('no_data_found'); ?></td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="editStudentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Update Student (Allowed Fields)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="update_student">
                    <input type="hidden" name="id" id="edit_id">
                    <div class="mb-3">
                        <label class="form-label"><?php echo t('name'); ?></label>
                        <input type="text" class="form-control" name="student_name" id="edit_student_name"required>
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label"><?php echo t('gender'); ?></label>
                            <select class="form-select" name="gender" id="edit_gender"required>
                                <option value="male">male</option>
                                <option value="female">female</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label"><?php echo t('race'); ?></label>
                            <select class="form-select" name="race" id="edit_race"required>
                                <option value="melayu">melayu</option>
                                <option value="cina">cina</option>
                                <option value="indian">indian</option>
                                <option value="other">other</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label"><?php echo t('religion'); ?></label>
                            <select class="form-select" name="religion" id="edit_religion"required>
                                <option value="islam">islam</option>
                                <option value="buddhism">buddhism</option>
                                <option value="christianity">christianity</option>
                                <option value="hinduism">hinduism</option>
                                <option value="other">other</option>
                            </select>
                        </div>
                    </div>
                    <div class="text-muted small">
                        Note: class, student number, and class-group assignment are not editable by staff.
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

<!-- Marks Modal -->
<div class="modal fade" id="marksModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Student Marks - <span id="mark_student_name"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="mark_student_id">
                <div class="table-responsive">
                    <table class="table table-sm table-striped">
                        <thead class="table-dark">
                            <tr>
                                <th>Subject</th>
                                <th>Current Mark</th>
                                <th>New Mark</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody id="marks_table_body">
                            <tr><td colspan="4" class="text-center text-muted">Loading...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Mark Change Request Modal -->
<div class="modal fade" id="markChangeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Request Mark Change</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="submit_mark_change">
                    <input type="hidden" name="student_id" id="mc_student_id">
                    <input type="hidden" name="subject_id" id="mc_subject_id">
                    <div class="mb-3">
                        <label class="form-label">Student</label>
                        <input type="text" class="form-control" id="mc_student_name"readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Subject</label>
                        <input type="text" class="form-control" id="mc_subject_name"readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Current Mark</label>
                        <input type="text" class="form-control" id="mc_current_mark"readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">New Mark</label>
                        <input type="number" step="0.01" class="form-control" name="new_mark"required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Reason</label>
                        <textarea class="form-control" name="reason" rows="3" placeholder="Explain why this mark should be changed"required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php echo t('cancel'); ?></button>
                    <button type="submit" class="btn btn-primary">Submit Request</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Class Change Modal -->
<div class="modal fade" id="classChangeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Request Class Change</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="submit_class_change">
                    <input type="hidden" name="student_id" id="cc_student_id">
                    <div class="mb-3">
                        <label class="form-label">Student</label>
                        <input type="text" class="form-control" id="cc_student_name"readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Current Class</label>
                        <input type="text" class="form-control" id="cc_current_class"readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">New Class</label>
                        <input type="text" class="form-control" name="to_class" placeholder="e.g. 3A / 5S1"required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Reason</label>
                        <textarea class="form-control" name="reason" rows="3" placeholder="Explain why this class change is needed"required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php echo t('cancel'); ?></button>
                    <button type="submit" class="btn btn-primary">Submit Request</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editStudent(id, name, gender, race, religion) {
    document.getElementById('edit_id').value = id;
    document.getElementById('edit_student_name').value = name;
    document.getElementById('edit_gender').value = gender;
    document.getElementById('edit_race').value = race;
    document.getElementById('edit_religion').value = religion;
    const modal = new bootstrap.Modal(document.getElementById('editStudentModal'));
    modal.show();
}

function viewMarks(studentId, studentName) {
    document.getElementById('mark_student_id').value = studentId;
    document.getElementById('mark_student_name').textContent = studentName;
    
    // Load marks via AJAX
    fetch('staff_reports.php?action=get_student_marks&student_id=' + studentId)
        .then(r => r.json())
        .then(data => {
            const tbody = document.getElementById('marks_table_body');
            if (data.marks && data.marks.length > 0) {
                tbody.innerHTML = data.marks.map(m => `
                    <tr>
                        <td>${m.subject_name} (${m.subject_code})</td>
                        <td>${m.mark !== null ? m.mark : '-'}</td>
                        <td>
                            <button class="btn btn-sm btn-outline-primary" onclick="openMarkChange(${m.subject_id}, '${m.subject_name}', ${m.mark}, ${studentId}, '${studentName}')">
                                <i class="fas fa-edit"></i> Change
                            </button>
                        </td>
                    </tr>
                `).join('');
            } else {
                tbody.innerHTML = '<tr><td colspan="4" class="text-center text-muted">No marks recorded</td></tr>';
            }
        })
        .catch(err => {
            console.error(err);
            document.getElementById('marks_table_body').innerHTML = '<tr><td colspan="4" class="text-center text-danger">Error loading marks</td></tr>';
        });
    
    const modal = new bootstrap.Modal(document.getElementById('marksModal'));
    modal.show();
}

function openMarkChange(subjectId, subjectName, currentMark, studentId, studentName) {
    document.getElementById('mc_student_id').value = studentId;
    document.getElementById('mc_subject_id').value = subjectId;
    document.getElementById('mc_student_name').value = studentName;
    document.getElementById('mc_subject_name').value = subjectName;
    document.getElementById('mc_current_mark').value = currentMark !== null ? currentMark : 'N/A';
    
    // Close marks modal and open change request modal
    bootstrap.Modal.getInstance(document.getElementById('marksModal')).hide();
    const modal = new bootstrap.Modal(document.getElementById('markChangeModal'));
    modal.show();
}

function changeClass(studentId, studentName, currentClass) {
    document.getElementById('cc_student_id').value = studentId;
    document.getElementById('cc_student_name').value = studentName;
    document.getElementById('cc_current_class').value = currentClass;
    
    const modal = new bootstrap.Modal(document.getElementById('classChangeModal'));
    modal.show();
}
</script>

<?php include 'footer.php'; ?>

