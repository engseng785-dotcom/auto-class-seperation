<?php
require_once 'config.php';

requireRole('admin');

try {
    $pdo = getDBConnection();
    
    // Get total students count
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM students");
    $totalStudents = $stmt->fetch()['total'];
    
    // Get gender distribution
    $stmt = $pdo->query("SELECT gender, COUNT(*) as count FROM students GROUP BY gender");
    $genderStats = $stmt->fetchAll();
    
    $maleCount = 0;
    $femaleCount = 0;
    foreach ($genderStats as $stat) {
        if ($stat['gender'] == 'male') {
            $maleCount = $stat['count'];
        } else {
            $femaleCount = $stat['count'];
        }
    }
    
    // Get race distribution
    $stmt = $pdo->query("SELECT race, COUNT(*) as count FROM students GROUP BY race");
    $raceStats = $stmt->fetchAll();
    
    // Get student list with class group
    $stmt = $pdo->query("
        SELECT s.*, cg.group_name 
        FROM students s 
        LEFT JOIN class_groups cg ON s.class_group_id = cg.id 
        ORDER BY s.student_name
    ");
    $students = $stmt->fetchAll();
    
    // Get pending change requests count (both class and mark)
    $pendingClassCount = (int)$pdo->query("SELECT COUNT(*) FROM class_change_requests WHERE status='pending'")->fetchColumn();
    $pendingMarkCount = (int)$pdo->query("SELECT COUNT(*) FROM mark_change_requests WHERE status='pending'")->fetchColumn();
    $totalPendingRequests = $pendingClassCount + $pendingMarkCount;
    
} catch (Exception $e) {
    $error = 'Database error: ' . $e->getMessage();
}
?>

<?php include 'header.php'; ?>

<div class="row">
    <div class="col-12">
        <h2 class="mb-4">
            <i class="fas fa-tachometer-alt"></i> <?php echo t('dashboard'); ?>
        </h2>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-md-4">
        <div class="card bg-primary text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4 class="card-title"><?php echo t('total_students'); ?></h4>
                        <h2 class="mb-0"><?php echo $totalStudents; ?></h2>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-users fa-3x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card bg-success text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4 class="card-title">Male Students</h4>
                        <h2 class="mb-0"><?php echo $maleCount; ?></h2>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-male fa-3x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card bg-info text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h4 class="card-title">Female Students</h4>
                        <h2 class="mb-0"><?php echo $femaleCount; ?></h2>
                    </div>
                    <div class="align-self-center">
                        <i class="fas fa-female fa-3x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Pending Requests Card -->
<?php if ($totalPendingRequests > 0): ?>
<div class="row mb-4">
    <div class="col-12">
        <div class="card bg-warning text-dark">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h4 class="card-title mb-1">Pending Change Requests</h4>
                        <h2 class="mb-0"><?php echo $totalPendingRequests; ?> requests awaiting approval</h2>
                        <div class="mt-2">
                            <span class="badge bg-dark me-2">Class Changes: <?php echo $pendingClassCount; ?></span>
                            <span class="badge bg-info">Mark Changes: <?php echo $pendingMarkCount; ?></span>
                        </div>
                    </div>
                    <div class="align-self-center">
                        <a href="manage_change_requests.php" class="btn btn-dark btn-lg">
                            <i class="fas fa-exchange-alt"></i> Review Requests
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Charts Row -->
<div class="row mb-4">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><?php echo t('race_distribution'); ?></h5>
            </div>
            <div class="card-body">
                <canvas id="raceChart" width="400" height="200"></canvas>
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><?php echo t('gender_distribution'); ?></h5>
            </div>
            <div class="card-body">
                <canvas id="genderChart" width="400" height="200"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Student List -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><?php echo t('student_list'); ?></h5>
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
                                <th><?php echo t('class_group'); ?></th>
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
                                            <?php if ($student['group_name']): ?>
                                                <span class="badge bg-info"><?php echo htmlspecialchars($student['group_name']); ?></span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary"><?php echo t('not_assigned'); ?></span>
                                            <?php endif; ?>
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

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Race Distribution Chart
const raceCtx = document.getElementById('raceChart').getContext('2d');
const raceChart = new Chart(raceCtx, {
    type: 'doughnut',
    data: {
        labels: <?php echo json_encode(array_map(function($stat) { return ucfirst($stat['race']); }, $raceStats)); ?>,
        datasets: [{
            data: <?php echo json_encode(array_map(function($stat) { return $stat['count']; }, $raceStats)); ?>,
            backgroundColor: [
                '#FF6384',
                '#36A2EB',
                '#FFCE56',
                '#4BC0C0'
            ]
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false
    }
});

// Gender Distribution Chart
const genderCtx = document.getElementById('genderChart').getContext('2d');
const genderChart = new Chart(genderCtx, {
    type: 'bar',
    data: {
        labels: ['<?php echo t('male'); ?>', '<?php echo t('female'); ?>'],
        datasets: [{
            label: '<?php echo t('count'); ?>',
            data: [<?php echo $maleCount; ?>, <?php echo $femaleCount; ?>],
            backgroundColor: ['#36A2EB', '#FF6384']
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: {
                beginAtZero: true
            }
        }
    }
});
</script>

<?php include 'footer.php'; ?>
