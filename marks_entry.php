<?php
require_once 'config.php';

requireRole('admin');

$message = '';
$messageType = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        $pdo = getDBConnection();
        
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'add_mark':
                    $studentId = (int)$_POST['student_id'];
                    $subjectId = (int)$_POST['subject_id'];
                    $mark = (float)$_POST['mark'];
                    
                    if ($mark >= 0 && $mark <= 100) {
                        $stmt = $pdo->prepare("
                            INSERT INTO student_marks (student_id, subject_id, mark) 
                            VALUES (?, ?, ?) 
                            ON DUPLICATE KEY UPDATE mark = ?
                        ");
                        $stmt->execute([$studentId, $subjectId, $mark, $mark]);
                        $message = 'Mark added successfully!';
                        $messageType = 'success';
                    } else {
                        $message = 'Mark must be between 0 and 100!';
                        $messageType = 'danger';
                    }
                    break;
                    
                case 'run_auto_assignment':
                    // Auto assignment logic
                    $stmt = $pdo->query("SELECT id FROM students");
                    $students = $stmt->fetchAll();
                    
                    $stmt = $pdo->query("SELECT * FROM class_groups ORDER BY priority");
                    $classGroups = $stmt->fetchAll();
                    
                    $stmt = $pdo->query("SELECT * FROM score_lines");
                    $scoreLines = $stmt->fetchAll();
                    
                    $pdo->beginTransaction();
                    
                    // Reset all class group assignments
                    $stmt = $pdo->prepare("UPDATE students SET class_group_id = NULL");
                    $stmt->execute();
                    
                    $assigned = 0;
                    foreach ($students as $student) {
                        $studentId = $student['id'];
                        
                        // Get student marks
                        $stmt = $pdo->prepare("SELECT subject_id, mark FROM student_marks WHERE student_id = ?");
                        $stmt->execute([$studentId]);
                        $marks = $stmt->fetchAll();
                        
                        if (!empty($marks)) {
                            // Check each class group by priority
                            foreach ($classGroups as $classGroup) {
                                $classGroupId = $classGroup['id'];
                                $qualifies = true;
                                
                                // Check if student meets all score line requirements for this class group
                                foreach ($scoreLines as $scoreLine) {
                                    if ($scoreLine['class_group_id'] == $classGroupId) {
                                        $subjectId = $scoreLine['subject_id'];
                                        $minScore = $scoreLine['min_score'];
                                        
                                        // Find student's mark for this subject
                                        $studentMark = null;
                                        foreach ($marks as $mark) {
                                            if ($mark['subject_id'] == $subjectId) {
                                                $studentMark = $mark['mark'];
                                                break;
                                            }
                                        }
                                        
                                        // If student doesn't have a mark for this subject or doesn't meet requirement
                                        if ($studentMark === null || $studentMark < $minScore) {
                                            $qualifies = false;
                                            break;
                                        }
                                    }
                                }
                                
                                // If student qualifies for this class group, assign them
                                if ($qualifies) {
                                    $stmt = $pdo->prepare("UPDATE students SET class_group_id = ? WHERE id = ?");
                                    $stmt->execute([$classGroupId, $studentId]);
                                    $assigned++;
                                    break; // Move to next student
                                }
                            }
                        }
                    }
                    
                    $pdo->commit();
                    $message = "Auto assignment completed! $assigned students assigned to class groups.";
                    $messageType = 'success';
                    break;
                    
                case 'manual_assignment':
                    $studentId = (int)$_POST['student_id'];
                    $classGroupId = (int)$_POST['class_group_id'];
                    
                    $stmt = $pdo->prepare("UPDATE students SET class_group_id = ? WHERE id = ?");
                    $stmt->execute([$classGroupId, $studentId]);
                    $message = 'Manual assignment completed!';
                    $messageType = 'success';
                    break;
            }
        }
    } catch (Exception $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'danger';
    }
}

// Handle Excel import
if (isset($_FILES['marks_excel']) && $_FILES['marks_excel']['error'] == 0) {
    try {
        require_once 'vendor/autoload.php'; // For PhpSpreadsheet
        
        $inputFileName = $_FILES['marks_excel']['tmp_name'];
        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($inputFileName);
        $worksheet = $spreadsheet->getActiveSheet();
        $rows = $worksheet->toArray();
        
        // Remove header row
        array_shift($rows);
        
        $pdo = getDBConnection();
        $pdo->beginTransaction();
        
        $stmt = $pdo->prepare("
            INSERT INTO student_marks (student_id, subject_id, mark) 
            VALUES (?, ?, ?) 
            ON DUPLICATE KEY UPDATE mark = ?
        ");
        
        $imported = 0;
        foreach ($rows as $row) {
            if (!empty(array_filter($row))) { // Skip empty rows
                $studentName = trim($row[0]);
                
                // Find student ID by name
                $stmt2 = $pdo->prepare("SELECT id FROM students WHERE student_name = ?");
                $stmt2->execute([$studentName]);
                $student = $stmt2->fetch();
                
                if ($student) {
                    $studentId = $student['id'];
                    
                    // Process marks for each subject (columns 1-13)
                    for ($i = 1; $i <= 13; $i++) {
                        if (isset($row[$i]) && is_numeric($row[$i])) {
                            $mark = (float)$row[$i];
                            if ($mark >= 0 && $mark <= 100) {
                                $stmt->execute([$studentId, $i, $mark, $mark]);
                            }
                        }
                    }
                    $imported++;
                }
            }
        }
        
        $pdo->commit();
        $message = "Successfully imported marks for $imported students!";
        $messageType = 'success';
        
    } catch (Exception $e) {
        if (isset($pdo)) {
            $pdo->rollBack();
        }
        $message = 'Excel import error: ' . $e->getMessage();
        $messageType = 'danger';
    }
}

try {
    $pdo = getDBConnection();
    
    // Get students
    $stmt = $pdo->query("SELECT * FROM students ORDER BY student_name");
    $students = $stmt->fetchAll();
    
    // Get subjects
    $stmt = $pdo->query("SELECT * FROM subjects ORDER BY subject_name");
    $subjects = $stmt->fetchAll();
    
    // Get class groups
    $stmt = $pdo->query("SELECT * FROM class_groups ORDER BY priority");
    $classGroups = $stmt->fetchAll();
    
    // Get student marks with class group
    $stmt = $pdo->query("
        SELECT s.*, cg.group_name,
               GROUP_CONCAT(CONCAT(sub.subject_code, ':', COALESCE(sm.mark, 'N/A')) ORDER BY sub.subject_name SEPARATOR '|') as marks_data
        FROM students s 
        LEFT JOIN class_groups cg ON s.class_group_id = cg.id 
        LEFT JOIN student_marks sm ON s.id = sm.student_id
        LEFT JOIN subjects sub ON sm.subject_id = sub.id
        GROUP BY s.id
        ORDER BY s.student_name
    ");
    $studentMarks = $stmt->fetchAll();
    
} catch (Exception $e) {
    $error = 'Database error: ' . $e->getMessage();
}
?>

<?php include 'header.php'; ?>

<div class="row">
    <div class="col-12">
        <h2 class="mb-4">
            <i class="fas fa-edit"></i> <?php echo t('marks_entry'); ?>
        </h2>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
        <?php echo $message; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Excel Import Section -->
<div class="row mb-4">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Import Marks from Excel</h5>
            </div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label for="marks_excel" class="form-label"><?php echo t('select_marks_excel_file'); ?></label>
                        <input type="file" class="form-control" id="marks_excel" name="marks_excel" accept=".xlsx,.xls" required>
                        <small class="form-text text-muted">
                            Format: Student Name | Bahasa Melayu | English | Mathematics | Science | Sejarah | Geografi | Pendidikan Islam | Pendidikan Moral | Reka Bentuk dan Teknologi | Pendidikan Jasmani dan Kesihatan | Pendidikan Seni Visual
                        </small>
                    </div>
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-file-excel"></i> <?php echo t('import_marks'); ?>
                    </button>
                </form>
                
                <hr>
                
                <div class="d-grid gap-2">
                    <a href="downloads/marks_template.xlsx" class="btn btn-outline-primary" download>
                        <i class="fas fa-download"></i> <?php echo t('download_marks_template'); ?>
                    </a>
                    <a href="downloads/student_list_template.xlsx" class="btn btn-outline-secondary" download>
                        <i class="fas fa-download"></i> <?php echo t('download_student_list_template'); ?>
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><?php echo t('manually_add_mark'); ?></h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="add_mark">
                    <div class="mb-3">
                        <label for="student_id" class="form-label"><?php echo t('select_student'); ?></label>
                        <select class="form-select" id="student_id" name="student_id" required>
                            <option value="">Select Student</option>
                            <?php foreach ($students as $student): ?>
                                <option value="<?php echo $student['id']; ?>">
                                    <?php echo htmlspecialchars($student['student_name']); ?> (<?php echo htmlspecialchars($student['student_no']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="subject_id" class="form-label"><?php echo t('select_subject'); ?></label>
                        <select class="form-select" id="subject_id" name="subject_id" required>
                            <option value="">Select Subject</option>
                            <?php foreach ($subjects as $subject): ?>
                                <option value="<?php echo $subject['id']; ?>">
                                    <?php echo htmlspecialchars($subject['subject_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="mark" class="form-label"><?php echo t('mark'); ?></label>
                        <input type="number" class="form-control" id="mark" name="mark" min="0" max="100" step="0.01" required>
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-plus"></i> <?php echo t('add'); ?>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Auto Class Assignment -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><?php echo t('auto_class_assignment'); ?></h5>
            </div>
            <div class="card-body">
                <p class="text-muted">
                    Automatically assign class group based on marks and class group score lines.
                </p>
                <form method="POST" class="d-inline">
                    <input type="hidden" name="action" value="run_auto_assignment">
                    <button type="submit" class="btn btn-warning me-2">
                        <i class="fas fa-magic"></i> <?php echo t('run_auto_assignment'); ?>
                    </button>
                </form>
                <button type="button" class="btn btn-info" onclick="debugAssignment()">
                    <i class="fas fa-bug"></i> <?php echo t('debug_assignment'); ?>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Student Marks & Class Group -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Student Marks & Class Group</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th><?php echo t('name'); ?></th>
                                <?php foreach ($subjects as $subject): ?>
                                    <th><?php echo htmlspecialchars($subject['subject_name']); ?></th>
                                <?php endforeach; ?>
                                <th><?php echo t('class_group'); ?></th>
                                <th><?php echo t('action'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($studentMarks)): ?>
                                <?php foreach ($studentMarks as $student): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($student['student_name']); ?></strong>
                                            <br><small><?php echo htmlspecialchars($student['student_no']); ?></small>
                                        </td>
                                        <?php 
                                        $marksData = [];
                                        if ($student['marks_data']) {
                                            $marksArray = explode('|', $student['marks_data']);
                                            foreach ($marksArray as $markItem) {
                                                $parts = explode(':', $markItem);
                                                if (count($parts) == 2) {
                                                    $marksData[$parts[0]] = $parts[1];
                                                }
                                            }
                                        }
                                        
                                        foreach ($subjects as $subject): 
                                            $mark = isset($marksData[$subject['subject_code']]) ? $marksData[$subject['subject_code']] : 'N/A';
                                        ?>
                                            <td class="text-center">
                                                <?php if ($mark !== 'N/A'): ?>
                                                    <span class="badge bg-<?php echo $mark >= 80 ? 'success' : ($mark >= 60 ? 'warning' : 'danger'); ?>">
                                                        <?php echo $mark; ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="text-muted">N/A</span>
                                                <?php endif; ?>
                                            </td>
                                        <?php endforeach; ?>
                                        <td>
                                            <?php if ($student['group_name']): ?>
                                                <span class="badge bg-info"><?php echo htmlspecialchars($student['group_name']); ?></span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary"><?php echo t('not_assigned'); ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-primary" onclick="manualAssign(<?php echo $student['id']; ?>, '<?php echo htmlspecialchars($student['student_name']); ?>', <?php echo $student['class_group_id'] ?: 'null'; ?>)">
                                                <i class="fas fa-edit"></i> Manual Assignment
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="<?php echo count($subjects) + 3; ?>" class="text-center"><?php echo t('no_data_found'); ?></td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Generate Report -->
<div class="row mt-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><?php echo t('generate_report'); ?></h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2 d-md-flex">
                    <button type="button" class="btn btn-danger" onclick="generatePDF()">
                        <i class="fas fa-file-pdf"></i> <?php echo t('generate_pdf_report'); ?>
                    </button>
                    <button type="button" class="btn btn-success" onclick="generateExcel()">
                        <i class="fas fa-file-excel"></i> <?php echo t('generate_excel_export'); ?>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Manual Assignment Modal -->
<div class="modal fade" id="manualAssignmentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Manual Class Group Assignment</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="manual_assignment">
                    <input type="hidden" name="student_id" id="manual_student_id">
                    <div class="mb-3">
                        <label class="form-label">Student</label>
                        <p class="form-control-plaintext" id="manual_student_name"></p>
                    </div>
                    <div class="mb-3">
                        <label for="manual_class_group_id" class="form-label">Class Group</label>
                        <select class="form-select" id="manual_class_group_id" name="class_group_id" required>
                            <option value="">Select Class Group</option>
                            <?php foreach ($classGroups as $group): ?>
                                <option value="<?php echo $group['id']; ?>">
                                    <?php echo htmlspecialchars($group['group_name']); ?> (Priority: <?php echo $group['priority']; ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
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
function manualAssign(studentId, studentName, currentClassGroupId) {
    document.getElementById('manual_student_id').value = studentId;
    document.getElementById('manual_student_name').textContent = studentName;
    document.getElementById('manual_class_group_id').value = currentClassGroupId || '';
    
    const modal = new bootstrap.Modal(document.getElementById('manualAssignmentModal'));
    modal.show();
}

function debugAssignment() {
    // This function would show detailed assignment logic
    alert('Debug assignment functionality would show detailed assignment logic here.');
}

function generatePDF() {
    // This function would generate PDF report
    alert('PDF generation functionality would be implemented here.');
}

function generateExcel() {
    // This function would generate Excel export
    alert('Excel export functionality would be implemented here.');
}
</script>

<?php include 'footer.php'; ?>
