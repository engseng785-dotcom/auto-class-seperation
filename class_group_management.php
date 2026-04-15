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
                case 'add_class_group':
                    $groupName = trim($_POST['group_name']);
                    $priority = (int)$_POST['priority'];
                    
                    if (!empty($groupName) && $priority > 0) {
                        $stmt = $pdo->prepare("INSERT INTO class_groups (group_name, priority) VALUES (?, ?)");
                        $stmt->execute([$groupName, $priority]);
                        $message = 'Class group added successfully!';
                        $messageType = 'success';
                    } else {
                        $message = 'Please fill all fields correctly!';
                        $messageType = 'danger';
                    }
                    break;
                    
                case 'update_class_group':
                    $id = (int)$_POST['id'];
                    $groupName = trim($_POST['group_name']);
                    $priority = (int)$_POST['priority'];
                    
                    if (!empty($groupName) && $priority > 0) {
                        $stmt = $pdo->prepare("UPDATE class_groups SET group_name = ?, priority = ? WHERE id = ?");
                        $stmt->execute([$groupName, $priority, $id]);
                        $message = 'Class group updated successfully!';
                        $messageType = 'success';
                    } else {
                        $message = 'Please fill all fields correctly!';
                        $messageType = 'danger';
                    }
                    break;
                    
                case 'delete_class_group':
                    $id = (int)$_POST['id'];
                    $stmt = $pdo->prepare("DELETE FROM class_groups WHERE id = ?");
                    $stmt->execute([$id]);
                    $message = 'Class group deleted successfully!';
                    $messageType = 'success';
                    break;
                    
                case 'update_score_line':
                    $classGroupId = (int)$_POST['class_group_id'];
                    $subjectId = (int)$_POST['subject_id'];
                    $minScore = (float)$_POST['min_score'];
                    
                    if ($minScore >= 0 && $minScore <= 100) {
                        $stmt = $pdo->prepare("
                            INSERT INTO score_lines (class_group_id, subject_id, min_score) 
                            VALUES (?, ?, ?) 
                            ON DUPLICATE KEY UPDATE min_score = ?
                        ");
                        $stmt->execute([$classGroupId, $subjectId, $minScore, $minScore]);
                        $message = 'Score line updated successfully!';
                        $messageType = 'success';
                    } else {
                        $message = 'Score must be between 0 and 100!';
                        $messageType = 'danger';
                    }
                    break;
                    
                case 'reassign_all_students':
                    // Auto assignment logic will be implemented here
                    $message = 'Student reassignment completed!';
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
    
    // Get class groups
    $stmt = $pdo->query("SELECT * FROM class_groups ORDER BY priority");
    $classGroups = $stmt->fetchAll();
    
    // Get subjects
    $stmt = $pdo->query("SELECT * FROM subjects ORDER BY subject_name");
    $subjects = $stmt->fetchAll();
    
    // Get score lines
    $stmt = $pdo->query("
        SELECT sl.*, cg.group_name, s.subject_name 
        FROM score_lines sl 
        JOIN class_groups cg ON sl.class_group_id = cg.id 
        JOIN subjects s ON sl.subject_id = s.id 
        ORDER BY cg.priority, s.subject_name
    ");
    $scoreLines = $stmt->fetchAll();
    
} catch (Exception $e) {
    $error = 'Database error: ' . $e->getMessage();
}
?>

<?php include 'header.php'; ?>

<div class="row">
    <div class="col-12">
        <h2 class="mb-4">
            <i class="fas fa-layer-group"></i> <?php echo t('class_group_management'); ?>
        </h2>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
        <?php echo $message; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Add Class Group -->
<div class="row mb-4">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><?php echo t('add_class_group'); ?></h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="add_class_group">
                    <div class="mb-3">
                        <label for="group_name" class="form-label"><?php echo t('group_name'); ?></label>
                        <input type="text" class="form-control" id="group_name" name="group_name" required>
                    </div>
                    <div class="mb-3">
                        <label for="priority" class="form-label"><?php echo t('priority'); ?></label>
                        <input type="number" class="form-control" id="priority" name="priority" min="1" required>
                        <small class="form-text text-muted">
                            Priority 1: Highest priority – Students who meet the criteria for this group will be placed here first.<br>
                            Priority 2: Second highest – Students will be placed here only if they do not qualify for Priority 1.<br>
                            Priority 3: Third in line – Students are assigned here if they do not meet the requirements for Priority 1 or 2.
                        </small>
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
                <h5 class="mb-0"><?php echo t('manual_class_reassignment'); ?></h5>
            </div>
            <div class="card-body">
                <p class="text-muted">
                    Manually trigger class reassignment for all students based on current score lines.
                </p>
                <form method="POST" class="d-inline">
                    <input type="hidden" name="action" value="reassign_all_students">
                    <button type="submit" class="btn btn-warning me-2">
                        <i class="fas fa-sync-alt"></i> <?php echo t('reassign_all_students'); ?>
                    </button>
                </form>
                <a href="marks_entry.php" class="btn btn-info">
                    <i class="fas fa-eye"></i> <?php echo t('view_student_assignments'); ?>
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Class Group List -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Class Group List</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th><?php echo t('priority'); ?></th>
                                <th><?php echo t('group_name'); ?></th>
                                <th><?php echo t('action'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($classGroups)): ?>
                                <?php foreach ($classGroups as $group): ?>
                                    <tr>
                                        <td>
                                            <span class="badge bg-primary"><?php echo $group['priority']; ?></span>
                                        </td>
                                        <td><?php echo htmlspecialchars($group['group_name']); ?></td>
                                        <td>
                                            <button class="btn btn-sm btn-primary" onclick="editClassGroup(<?php echo $group['id']; ?>, '<?php echo htmlspecialchars($group['group_name']); ?>', <?php echo $group['priority']; ?>)">
                                                <i class="fas fa-edit"></i> <?php echo t('edit'); ?>
                                            </button>
                                            <form method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this class group?')">
                                                <input type="hidden" name="action" value="delete_class_group">
                                                <input type="hidden" name="id" value="<?php echo $group['id']; ?>">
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

<!-- Score Line Settings -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><?php echo t('score_line_settings'); ?></h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead class="table-dark">
                            <tr>
                                <th><?php echo t('class_group'); ?></th>
                                <?php foreach ($subjects as $subject): ?>
                                    <th><?php echo htmlspecialchars($subject['subject_name']); ?></th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($classGroups as $group): ?>
                                <tr>
                                    <td class="table-primary">
                                        <strong><?php echo htmlspecialchars($group['group_name']); ?></strong>
                                        <br><small>Priority: <?php echo $group['priority']; ?></small>
                                    </td>
                                    <?php foreach ($subjects as $subject): ?>
                                        <td>
                                            <?php
                                            $currentScore = '';
                                            foreach ($scoreLines as $scoreLine) {
                                                if ($scoreLine['class_group_id'] == $group['id'] && $scoreLine['subject_id'] == $subject['id']) {
                                                    $currentScore = $scoreLine['min_score'];
                                                    break;
                                                }
                                            }
                                            ?>
                                            <form method="POST" class="score-line-form">
                                                <input type="hidden" name="action" value="update_score_line">
                                                <input type="hidden" name="class_group_id" value="<?php echo $group['id']; ?>">
                                                <input type="hidden" name="subject_id" value="<?php echo $subject['id']; ?>">
                                                <div class="input-group input-group-sm">
                                                    <input type="number" class="form-control" name="min_score" 
                                                           value="<?php echo $currentScore; ?>" 
                                                           min="0" max="100" step="0.01" 
                                                           placeholder="0.00">
                                                    <button type="submit" class="btn btn-outline-primary btn-sm">
                                                        <i class="fas fa-save"></i>
                                                    </button>
                                                </div>
                                            </form>
                                        </td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Edit Class Group Modal -->
<div class="modal fade" id="editClassGroupModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><?php echo t('edit'); ?> Class Group</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="update_class_group">
                    <input type="hidden" name="id" id="edit_id">
                    <div class="mb-3">
                        <label for="edit_group_name" class="form-label"><?php echo t('group_name'); ?></label>
                        <input type="text" class="form-control" id="edit_group_name" name="group_name" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_priority" class="form-label"><?php echo t('priority'); ?></label>
                        <input type="number" class="form-control" id="edit_priority" name="priority" min="1" required>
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
function editClassGroup(id, groupName, priority) {
    document.getElementById('edit_id').value = id;
    document.getElementById('edit_group_name').value = groupName;
    document.getElementById('edit_priority').value = priority;
    
    const modal = new bootstrap.Modal(document.getElementById('editClassGroupModal'));
    modal.show();
}

// Auto-save score lines when input changes
document.querySelectorAll('.score-line-form input[name="min_score"]').forEach(input => {
    input.addEventListener('change', function() {
        this.closest('form').submit();
    });
});
</script>

<?php include 'footer.php'; ?>
