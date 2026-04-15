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
                case 'add_student':
                    $studentName = trim($_POST['student_name']);
                    $class = trim($_POST['class']);
                    $studentNo = trim($_POST['student_no']);
                    $gender = $_POST['gender'];
                    $race = $_POST['race'];
                    $religion = $_POST['religion'];
                    
                    if (!empty($studentName) && !empty($class) && !empty($studentNo)) {
                        // Check if student number already exists
                        $stmt = $pdo->prepare("SELECT id FROM students WHERE student_no = ?");
                        $stmt->execute([$studentNo]);
                        if ($stmt->fetch()) {
                            $message = 'Student number already exists!';
                            $messageType = 'danger';
                        } else {
                            $stmt = $pdo->prepare("INSERT INTO students (student_name, class, student_no, gender, race, religion) VALUES (?, ?, ?, ?, ?, ?)");
                            $stmt->execute([$studentName, $class, $studentNo, $gender, $race, $religion]);
                            $message = 'Student added successfully!';
                            $messageType = 'success';
                        }
                    } else {
                        $message = 'Please fill all fields correctly!';
                        $messageType = 'danger';
                    }
                    break;
                    
                case 'update_student':
                    $id = (int)$_POST['id'];
                    $studentName = trim($_POST['student_name']);
                    $class = trim($_POST['class']);
                    $studentNo = trim($_POST['student_no']);
                    $gender = $_POST['gender'];
                    $race = $_POST['race'];
                    $religion = $_POST['religion'];
                    
                    if (!empty($studentName) && !empty($class) && !empty($studentNo)) {
                        // Check if student number already exists for other students
                        $stmt = $pdo->prepare("SELECT id FROM students WHERE student_no = ? AND id != ?");
                        $stmt->execute([$studentNo, $id]);
                        if ($stmt->fetch()) {
                            $message = 'Student number already exists!';
                            $messageType = 'danger';
                        } else {
                            $stmt = $pdo->prepare("UPDATE students SET student_name = ?, class = ?, student_no = ?, gender = ?, race = ?, religion = ? WHERE id = ?");
                            $stmt->execute([$studentName, $class, $studentNo, $gender, $race, $religion, $id]);
                            $message = 'Student updated successfully!';
                            $messageType = 'success';
                        }
                    } else {
                        $message = 'Please fill all fields correctly!';
                        $messageType = 'danger';
                    }
                    break;
                    
                case 'delete_student':
                    $id = (int)$_POST['id'];
                    $stmt = $pdo->prepare("DELETE FROM students WHERE id = ?");
                    $stmt->execute([$id]);
                    $message = 'Student deleted successfully!';
                    $messageType = 'success';
                    break;
            }
        }
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'danger';
    }
}

// Handle Excel import
if (isset($_FILES['excel_file']) && $_FILES['excel_file']['error'] == 0) {
    try {
        require_once 'vendor/autoload.php'; // For PhpSpreadsheet
        
        $inputFileName = $_FILES['excel_file']['tmp_name'];
        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($inputFileName);
        $worksheet = $spreadsheet->getActiveSheet();
        $rows = $worksheet->toArray();
        
        // Remove header row
        array_shift($rows);
        
        $pdo = getDBConnection();
        $pdo->beginTransaction();
        
        $stmt = $pdo->prepare("INSERT INTO students (student_name, class, student_no, gender, race, religion) VALUES (?, ?, ?, ?, ?, ?)");
        
        $imported = 0;
        foreach ($rows as $row) {
            if (!empty(array_filter($row))) { // Skip empty rows
                $stmt->execute([
                    trim($row[0]), // student_name
                    trim($row[1]), // class
                    trim($row[2]), // student_no
                    strtolower(trim($row[3])), // gender
                    strtolower(trim($row[4])), // race
                    strtolower(trim($row[5]))  // religion
                ]);
                $imported++;
            }
        }
        
        $pdo->commit();
        $message = "Successfully imported $imported students!";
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
    
} catch (Exception $e) {
    $error = 'Database error: ' . $e->getMessage();
}
?>

<?php include 'header.php'; ?>

<div class="row">
    <div class="col-12">
        <h2 class="mb-4">
            <i class="fas fa-users"></i> <?php echo t('student_management'); ?>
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
                <h5 class="mb-0">Import Students from Excel</h5>
            </div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label for="excel_file" class="form-label"><?php echo t('select_excel_file'); ?></label>
                        <input type="file" class="form-control" id="excel_file" name="excel_file" accept=".xlsx,.xls" required>
                        <small class="form-text text-muted">
                            Format: Student Name | Class | Student No | Gender | Race | Religion
                        </small>
                    </div>
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-file-excel"></i> <?php echo t('import_excel'); ?>
                    </button>
                </form>
                
                <hr>
                
                <div class="d-grid gap-2">
                    <a href="downloads/student_template.xlsx" class="btn btn-outline-primary" download>
                        <i class="fas fa-download"></i> <?php echo t('download_student_list_template'); ?>
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><?php echo t('manually_add_student'); ?></h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="add_student">
                    <div class="mb-3">
                        <label for="student_name" class="form-label"><?php echo t('name'); ?></label>
                        <input type="text" class="form-control" id="student_name" name="student_name" required>
                    </div>
                    <div class="mb-3">
                        <label for="class" class="form-label"><?php echo t('class'); ?></label>
                        <input type="text" class="form-control" id="class" name="class" required>
                    </div>
                    <div class="mb-3">
                        <label for="student_no" class="form-label"><?php echo t('student_no'); ?></label>
                        <input type="text" class="form-control" id="student_no" name="student_no" required>
                    </div>
                    <div class="mb-3">
                        <label for="gender" class="form-label"><?php echo t('gender'); ?></label>
                        <select class="form-select" id="gender" name="gender" required>
                            <option value="">Select Gender</option>
                            <option value="male">Male</option>
                            <option value="female">Female</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="race" class="form-label"><?php echo t('race'); ?></label>
                        <select class="form-select" id="race" name="race" required>
                            <option value="">Select Race</option>
                            <option value="melayu">Melayu</option>
                            <option value="cina">Cina</option>
                            <option value="indian">Indian</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="religion" class="form-label"><?php echo t('religion'); ?></label>
                        <select class="form-select" id="religion" name="religion" required>
                            <option value="">Select Religion</option>
                            <option value="islam">Islam</option>
                            <option value="buddhism">Buddhism</option>
                            <option value="christianity">Christianity</option>
                            <option value="hinduism">Hinduism</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-plus"></i> <?php echo t('add'); ?>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Student List -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Student List</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th><?php echo t('name'); ?></th>
                                <th><?php echo t('class'); ?></th>
                                <th><?php echo t('student_no'); ?></th>
                                <th><?php echo t('gender'); ?></th>
                                <th><?php echo t('race'); ?></th>
                                <th><?php echo t('religion'); ?></th>
                                <th><?php echo t('action'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($students)): ?>
                                <?php foreach ($students as $student): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($student['student_name']); ?></td>
                                        <td><?php echo htmlspecialchars($student['class']); ?></td>
                                        <td><?php echo htmlspecialchars($student['student_no']); ?></td>
                                        <td>
                                            <span class="badge bg-<?php echo $student['gender'] == 'male' ? 'primary' : 'success'; ?>">
                                                <?php echo ucfirst($student['gender']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo ucfirst($student['race']); ?></td>
                                        <td><?php echo ucfirst($student['religion']); ?></td>
                                        <td>
                                            <button class="btn btn-sm btn-primary" onclick="editStudent(<?php echo $student['id']; ?>, '<?php echo htmlspecialchars($student['student_name']); ?>', '<?php echo htmlspecialchars($student['class']); ?>', '<?php echo htmlspecialchars($student['student_no']); ?>', '<?php echo $student['gender']; ?>', '<?php echo $student['race']; ?>', '<?php echo $student['religion']; ?>')">
                                                <i class="fas fa-edit"></i> <?php echo t('edit'); ?>
                                            </button>
                                            <form method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this student? This will also remove all related marks.')">
                                                <input type="hidden" name="action" value="delete_student">
                                                <input type="hidden" name="id" value="<?php echo $student['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-danger">
                                                    <i class="fas fa-trash"></i> <?php echo t('delete'); ?>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center"><?php echo t('no_data_found'); ?></td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Edit Student Modal -->
<div class="modal fade" id="editStudentModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><?php echo t('edit'); ?> Student</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="update_student">
                    <input type="hidden" name="id" id="edit_id">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="edit_student_name" class="form-label"><?php echo t('name'); ?></label>
                                <input type="text" class="form-control" id="edit_student_name" name="student_name" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="edit_class" class="form-label"><?php echo t('class'); ?></label>
                                <input type="text" class="form-control" id="edit_class" name="class" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="edit_student_no" class="form-label"><?php echo t('student_no'); ?></label>
                                <input type="text" class="form-control" id="edit_student_no" name="student_no" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="edit_gender" class="form-label"><?php echo t('gender'); ?></label>
                                <select class="form-select" id="edit_gender" name="gender" required>
                                    <option value="male">Male</option>
                                    <option value="female">Female</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="edit_race" class="form-label"><?php echo t('race'); ?></label>
                                <select class="form-select" id="edit_race" name="race" required>
                                    <option value="melayu">Melayu</option>
                                    <option value="cina">Cina</option>
                                    <option value="indian">Indian</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="edit_religion" class="form-label"><?php echo t('religion'); ?></label>
                                <select class="form-select" id="edit_religion" name="religion" required>
                                    <option value="islam">Islam</option>
                                    <option value="buddhism">Buddhism</option>
                                    <option value="christianity">Christianity</option>
                                    <option value="hinduism">Hinduism</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php echo t('cancel'); ?></button>
                    <button type="submit" class="btn btn-primary"><?php echo t('update'); ?></button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editStudent(id, studentName, classVal, studentNo, gender, race, religion) {
    document.getElementById('edit_id').value = id;
    document.getElementById('edit_student_name').value = studentName;
    document.getElementById('edit_class').value = classVal;
    document.getElementById('edit_student_no').value = studentNo;
    document.getElementById('edit_gender').value = gender;
    document.getElementById('edit_race').value = race;
    document.getElementById('edit_religion').value = religion;
    
    const modal = new bootstrap.Modal(document.getElementById('editStudentModal'));
    modal.show();
}
</script>

<?php include 'footer.php'; ?>
