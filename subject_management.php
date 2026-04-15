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
                case 'add_subject':
                    $subjectName = trim($_POST['subject_name']);
                    $subjectCode = trim($_POST['subject_code']);
                    
                    if (!empty($subjectName) && !empty($subjectCode)) {
                        $stmt = $pdo->prepare("INSERT INTO subjects (subject_name, subject_code) VALUES (?, ?)");
                        $stmt->execute([$subjectName, $subjectCode]);
                        $message = 'Subject added successfully!';
                        $messageType = 'success';
                    } else {
                        $message = 'Please fill all fields correctly!';
                        $messageType = 'danger';
                    }
                    break;
                    
                case 'update_subject':
                    $id = (int)$_POST['id'];
                    $subjectName = trim($_POST['subject_name']);
                    $subjectCode = trim($_POST['subject_code']);
                    
                    if (!empty($subjectName) && !empty($subjectCode)) {
                        $stmt = $pdo->prepare("UPDATE subjects SET subject_name = ?, subject_code = ? WHERE id = ?");
                        $stmt->execute([$subjectName, $subjectCode, $id]);
                        $message = 'Subject updated successfully!';
                        $messageType = 'success';
                    } else {
                        $message = 'Please fill all fields correctly!';
                        $messageType = 'danger';
                    }
                    break;
                    
                case 'delete_subject':
                    $id = (int)$_POST['id'];
                    $stmt = $pdo->prepare("DELETE FROM subjects WHERE id = ?");
                    $stmt->execute([$id]);
                    $message = 'Subject deleted successfully!';
                    $messageType = 'success';
                    break;
            }
        }
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'danger';
    }
}

try {
    $pdo = getDBConnection();
    
    // Get subjects
    $stmt = $pdo->query("SELECT * FROM subjects ORDER BY subject_name");
    $subjects = $stmt->fetchAll();
    
} catch (Exception $e) {
    $error = 'Database error: ' . $e->getMessage();
}
?>

<?php include 'header.php'; ?>

<div class="row">
    <div class="col-12">
        <h2 class="mb-4">
            <i class="fas fa-book"></i> <?php echo t('subject_management'); ?>
        </h2>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
        <?php echo $message; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Add Subject -->
<div class="row mb-4">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><?php echo t('add_subject'); ?></h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="add_subject">
                    <div class="mb-3">
                        <label for="subject_name" class="form-label"><?php echo t('subject_name'); ?></label>
                        <input type="text" class="form-control" id="subject_name" name="subject_name" required>
                    </div>
                    <div class="mb-3">
                        <label for="subject_code" class="form-label"><?php echo t('subject_code'); ?></label>
                        <input type="text" class="form-control" id="subject_code" name="subject_code" required>
                        <small class="form-text text-muted">Enter a unique code for the subject (e.g., MATH, ENG, SCI)</small>
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-plus"></i> <?php echo t('add'); ?>
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Default Subjects</h5>
            </div>
            <div class="card-body">
                <p class="text-muted">The following subjects are pre-loaded in the system:</p>
                <ul class="list-group list-group-flush">
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        Bahasa Chinese
                        <span class="badge bg-primary rounded-pill">BC</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        Bahasa Melayu
                        <span class="badge bg-primary rounded-pill">BM</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        Bahasa Tamil
                        <span class="badge bg-primary rounded-pill">BT</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        English
                        <span class="badge bg-primary rounded-pill">ENG</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        Mathematics
                        <span class="badge bg-primary rounded-pill">MATH</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        Science
                        <span class="badge bg-primary rounded-pill">SCI</span>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>

<!-- Subject List -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Subject List</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th><?php echo t('subject_name'); ?></th>
                                <th><?php echo t('subject_code'); ?></th>
                                <th><?php echo t('action'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($subjects)): ?>
                                <?php foreach ($subjects as $subject): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($subject['subject_name']); ?></td>
                                        <td>
                                            <span class="badge bg-secondary"><?php echo htmlspecialchars($subject['subject_code']); ?></span>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-primary" onclick="editSubject(<?php echo $subject['id']; ?>, '<?php echo htmlspecialchars($subject['subject_name']); ?>', '<?php echo htmlspecialchars($subject['subject_code']); ?>')">
                                                <i class="fas fa-edit"></i> <?php echo t('edit'); ?>
                                            </button>
                                            <form method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this subject? This will also remove all related score lines and marks.')">
                                                <input type="hidden" name="action" value="delete_subject">
                                                <input type="hidden" name="id" value="<?php echo $subject['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-danger">
                                                    <i class="fas fa-trash"></i> <?php echo t('delete'); ?>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="3" class="text-center"><?php echo t('no_data_found'); ?></td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Edit Subject Modal -->
<div class="modal fade" id="editSubjectModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><?php echo t('edit'); ?> Subject</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="update_subject">
                    <input type="hidden" name="id" id="edit_id">
                    <div class="mb-3">
                        <label for="edit_subject_name" class="form-label"><?php echo t('subject_name'); ?></label>
                        <input type="text" class="form-control" id="edit_subject_name" name="subject_name" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_subject_code" class="form-label"><?php echo t('subject_code'); ?></label>
                        <input type="text" class="form-control" id="edit_subject_code" name="subject_code" required>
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
function editSubject(id, subjectName, subjectCode) {
    document.getElementById('edit_id').value = id;
    document.getElementById('edit_subject_name').value = subjectName;
    document.getElementById('edit_subject_code').value = subjectCode;
    
    const modal = new bootstrap.Modal(document.getElementById('editSubjectModal'));
    modal.show();
}
</script>

<?php include 'footer.php'; ?>
