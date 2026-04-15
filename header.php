<?php
require_once 'config.php';

requireLogin();

// Handle language change
if (isset($_GET['lang'])) {
    $_SESSION['language'] = $_GET['lang'];
    header('Location: ' . $_SERVER['HTTP_REFERER']);
    exit();
}
?>
<!DOCTYPE html>
<html lang="<?php echo getLanguage(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Auto Class Separation System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Language Switcher -->
    <div class="language-switcher">
        <div class="dropdown">
            <button class="btn btn-outline-secondary dropdown-toggle" type="button" id="languageDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="fas fa-globe"></i> 
                <?php 
                $currentLang = getLanguage();
                echo $currentLang === 'en' ? 'English' : ($currentLang === 'ms' ? 'Bahasa Melayu' : '中文');
                ?>
            </button>
            <ul class="dropdown-menu" aria-labelledby="languageDropdown">
                <li><a class="dropdown-item" href="?lang=en">English</a></li>
                <li><a class="dropdown-item" href="?lang=ms">Bahasa Melayu</a></li>
                <li><a class="dropdown-item" href="?lang=zh">中文</a></li>
            </ul>
        </div>
    </div>

    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php">
                <i class="fas fa-graduation-cap"></i> Auto Class Separation System
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <?php if (currentUserRole() === 'admin'): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="dashboard.php">
                                <i class="fas fa-tachometer-alt"></i> <?php echo t('dashboard'); ?>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="class_group_management.php">
                                <i class="fas fa-layer-group"></i> <?php echo t('class_group_management'); ?>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="subject_management.php">
                                <i class="fas fa-book"></i> <?php echo t('subject_management'); ?>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="student_management.php">
                                <i class="fas fa-users"></i> <?php echo t('student_management'); ?>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="marks_entry.php">
                                <i class="fas fa-edit"></i> <?php echo t('marks_entry'); ?>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="manage_staff.php">
                                <i class="fas fa-user-shield"></i> Manage Staff
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="manage_change_requests.php">
                                <i class="fas fa-exchange-alt"></i> Requests
                            </a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="staff_dashboard.php">
                                <i class="fas fa-tachometer-alt"></i> Staff Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="staff_profile.php">
                                <i class="fas fa-id-badge"></i> Profile
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="staff_students.php">
                                <i class="fas fa-users"></i> Students
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="staff_reports.php">
                                <i class="fas fa-file-alt"></i> Reports
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="staff_change_requests.php">
                                <i class="fas fa-exchange-alt"></i> Change Requests
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="staff_notifications.php">
                                <i class="fas fa-bell"></i> Notifications
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
                
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link" href="change_password.php">
                            <i class="fas fa-key"></i> Change Password
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php">
                            <i class="fas fa-sign-out-alt"></i> <?php echo t('logout'); ?>
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container-fluid mt-3">
        <!-- Flash Messages -->
        <?php if (isset($_SESSION['message'])): ?>
            <div class="alert alert-<?php echo $_SESSION['message_type']; ?> alert-dismissible fade show" role="alert">
                <?php echo $_SESSION['message']; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['message'], $_SESSION['message_type']); ?>
        <?php endif; ?>
