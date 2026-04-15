<?php
require_once __DIR__ . '/config.php';
requireRole('admin');

$message = '';
$messageType = 'info';

try {
    $pdo = getDBConnection();

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
        $action = $_POST['action'];
        $requestId = (int)($_POST['request_id'] ?? 0);
        $requestType = $_POST['request_type'] ?? 'class'; // 'class' or 'mark'
        $note = trim($_POST['admin_note'] ?? '');

        if ($requestType === 'mark') {
            // Handle mark change request
            $rstmt = $pdo->prepare("SELECT r.*, s.student_name, sub.subject_name 
                                    FROM mark_change_requests r 
                                    JOIN students s ON r.student_id = s.id 
                                    JOIN subjects sub ON r.subject_id = sub.id 
                                    WHERE r.id=?");
            $rstmt->execute([$requestId]);
            $req = $rstmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$req) throw new Exception('Request not found.');
            if ($req['status'] !== 'pending') throw new Exception('Request already processed.');

            if ($action === 'approve') {
                // Update the mark
                if ($req['old_mark'] !== null) {
                    $pdo->prepare("UPDATE student_marks SET mark=? WHERE student_id=? AND subject_id=?")
                        ->execute([$req['new_mark'], $req['student_id'], $req['subject_id']]);
                } else {
                    $pdo->prepare("INSERT INTO student_marks (student_id, subject_id, mark) VALUES (?,?,?)")
                        ->execute([$req['student_id'], $req['subject_id'], $req['new_mark']]);
                }
                
                // Update request status
                $pdo->prepare("UPDATE mark_change_requests SET status='approved', admin_user_id=?, admin_note=?, reviewed_at=NOW() WHERE id=?")
                    ->execute([currentUserId(), $note, $requestId]);
                
                // Send notification
                $pdo->prepare("INSERT INTO notifications (user_id, title, message) VALUES (?,?,?)")
                    ->execute([$req['staff_user_id'], 'Mark change approved', "Your request #$requestId was approved. Mark updated for {$req['subject_name']}."]);
                
                $message = 'Mark change request approved.';
                $messageType = 'success';
            } elseif ($action === 'reject') {
                $pdo->prepare("UPDATE mark_change_requests SET status='rejected', admin_user_id=?, admin_note=?, reviewed_at=NOW() WHERE id=?")
                    ->execute([currentUserId(), $note, $requestId]);
                
                $pdo->prepare("INSERT INTO notifications (user_id, title, message) VALUES (?,?,?)")
                    ->execute([$req['staff_user_id'], 'Mark change rejected', "Your request #$requestId was rejected." . ($note ? " Note: $note" : '')]);
                
                $message = 'Mark change request rejected.';
                $messageType = 'warning';
            }
        } else {
            // Handle class change request
            $rstmt = $pdo->prepare("SELECT * FROM class_change_requests WHERE id=?");
            $rstmt->execute([$requestId]);
            $req = $rstmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$req) throw new Exception('Request not found.');
            if ($req['status'] !== 'pending') throw new Exception('Request already processed.');

            if ($action === 'approve') {
                $pdo->prepare("UPDATE students SET class=? WHERE id=?")->execute([$req['to_class'], $req['student_id']]);
                $pdo->prepare("UPDATE class_change_requests SET status='approved', admin_user_id=?, admin_note=?, reviewed_at=NOW() WHERE id=?")
                    ->execute([currentUserId(), $note, $requestId]);
                $pdo->prepare("INSERT INTO notifications (user_id, title, message) VALUES (?,?,?)")
                    ->execute([$req['staff_user_id'], 'Class change approved', "Your request #$requestId was approved. Student moved to class: " . $req['to_class']]);
                $message = 'Request approved.';
                $messageType = 'success';
            } elseif ($action === 'reject') {
                $pdo->prepare("UPDATE class_change_requests SET status='rejected', admin_user_id=?, admin_note=?, reviewed_at=NOW() WHERE id=?")
                    ->execute([currentUserId(), $note, $requestId]);
                $pdo->prepare("INSERT INTO notifications (user_id, title, message) VALUES (?,?,?)")
                    ->execute([$req['staff_user_id'], 'Class change rejected', "Your request #$requestId was rejected." . ($note ? " Note: $note" : '')]);
                $message = 'Request rejected.';
                $messageType = 'warning';
            }
        }
    }

    // Fetch both class and mark change requests
    $classRequests = $pdo->query("
        SELECT 'class' AS request_type, r.id, r.staff_user_id, r.student_id, NULL AS subject_id,
               s.student_name, s.student_no, u.username AS staff_username,
               r.from_class, r.to_class, NULL AS old_mark, NULL AS new_mark,
               r.reason, r.status, r.admin_user_id, r.admin_note, r.created_at, r.reviewed_at
        FROM class_change_requests r
        JOIN students s ON r.student_id = s.id
        JOIN users u ON r.staff_user_id = u.id
        ORDER BY CASE r.status WHEN 'pending' THEN 0 WHEN 'approved' THEN 1 ELSE 2 END, r.created_at DESC
        LIMIT 200
    ")->fetchAll(PDO::FETCH_ASSOC);
    
    $markRequests = $pdo->query("
        SELECT 'mark' AS request_type, r.id, r.staff_user_id, r.student_id, r.subject_id,
               s.student_name, s.student_no, u.username AS staff_username,
               NULL AS from_class, NULL AS to_class, r.old_mark, r.new_mark,
               r.reason, r.status, r.admin_user_id, r.admin_note, r.created_at, r.reviewed_at,
               sub.subject_name, sub.subject_code
        FROM mark_change_requests r
        JOIN students s ON r.student_id = s.id
        JOIN users u ON r.staff_user_id = u.id
        JOIN subjects sub ON r.subject_id = sub.id
        ORDER BY CASE r.status WHEN 'pending' THEN 0 WHEN 'approved' THEN 1 ELSE 2 END, r.created_at DESC
        LIMIT 200
    ")->fetchAll(PDO::FETCH_ASSOC);
    
    // Merge and combine requests
    $allRequests = array_merge($classRequests, $markRequests);
    usort($allRequests, function($a, $b) {
        $statusOrder = ['pending' => 0, 'approved' => 1, 'rejected' => 2];
        $orderA = $statusOrder[$a['status']] ?? 3;
        $orderB = $statusOrder[$b['status']] ?? 3;
        if ($orderA !== $orderB) return $orderA - $orderB;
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

<div class="card">
    <div class="card-header"><h5 class="mb-0">Requests</h5></div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead class="table-dark">
                    <tr>
                        <th>Type</th>
                        <th>ID</th>
                        <th>Staff</th>
                        <th>Student</th>
                        <th>Details</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th>Action</th>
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
                            <td><?php echo (int)$r['id']; ?></td>
                            <td><?php echo htmlspecialchars($r['staff_username']); ?></td>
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
                                    <div class="small text-muted mt-1"><em>Reason:</em> <?php echo htmlspecialchars($r['reason']); ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge bg-<?php echo $r['status'] === 'approved' ? 'success' : ($r['status'] === 'rejected' ? 'danger' : 'warning'); ?>">
                                    <?php echo htmlspecialchars($r['status']); ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars($r['created_at']); ?></td>
                            <td>
                                <?php if ($r['status'] === 'pending'): ?>
                                    <button class="btn btn-sm btn-success" onclick="openDecision(<?php echo (int)$r['id']; ?>,'<?php echo $r['request_type']; ?>','approve')">Approve</button>
                                    <button class="btn btn-sm btn-danger" onclick="openDecision(<?php echo (int)$r['id']; ?>,'<?php echo $r['request_type']; ?>','reject')">Reject</button>
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="8" class="text-center text-muted"><?php echo t('no_data_found'); ?></td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="decisionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Process Request</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="request_id" id="dec_request_id">
                    <input type="hidden" name="request_type" id="dec_request_type">
                    <input type="hidden" name="action" id="dec_action">
                    <div class="mb-3">
                        <label class="form-label">Admin note (optional)</label>
                        <textarea class="form-control" name="admin_note" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php echo t('cancel'); ?></button>
                    <button type="submit" class="btn btn-primary">Confirm</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openDecision(id, requestType, action) {
    document.getElementById('dec_request_id').value = id;
    document.getElementById('dec_request_type').value = requestType;
    document.getElementById('dec_action').value = action;
    const modal = new bootstrap.Modal(document.getElementById('decisionModal'));
    modal.show();
}
</script>

<?php include 'footer.php'; ?>

