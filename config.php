<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'auto_class_separation');
define('DB_USER', 'root');
define('DB_PASS', '123456');

// Language configuration
define('DEFAULT_LANGUAGE', 'en');

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// -----------------------------
// Auth helpers (role-based)
// -----------------------------
function isLoggedIn(): bool {
    return isset($_SESSION['user_id']);
}

function currentUserId(): ?int {
    return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
}

function currentUsername(): ?string {
    return isset($_SESSION['username']) ? (string)$_SESSION['username'] : null;
}

function currentUserRole(): string {
    // Backward compatible if role not set yet
    return isset($_SESSION['role']) ? (string)$_SESSION['role'] : 'admin';
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit();
    }
}

/**
 * @param string|array $roles allowed roles, e.g. 'admin' or ['admin','staff']
 */
function requireRole($roles): void {
    requireLogin();
    $allowed = is_array($roles) ? $roles : [$roles];
    if (!in_array(currentUserRole(), $allowed, true)) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        echo "403 Forbidden";
        exit();
    }
}

// Database connection function
function getDBConnection() {
    try {
        $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        return $pdo;
    } catch(PDOException $e) {
        die("Connection failed: " . $e->getMessage());
    }
}

// Language function
function getLanguage() {
    return isset($_SESSION['language']) ? $_SESSION['language'] : DEFAULT_LANGUAGE;
}

// Translation function
function t($key) {
    $language = getLanguage();
    $translations = [
        'en' => [
            'dashboard' => 'Dashboard',
            'class_group_management' => 'Class Group Management',
            'subject_management' => 'Subject Management',
            'student_management' => 'Student Management',
            'marks_entry' => 'Marks Entry',
            'logout' => 'Logout',
            'total_students' => 'Total Students',
            'female' => 'Female',
            'male' => 'Male',
            'race_distribution' => 'Race Distribution',
            'cina' => 'Chinese',
            'melayu' => 'Malay',
            'indian' => 'Indian',
            'other' => 'Other',
            'student_list' => 'Student List',
            'name' => 'Name',
            'class' => 'Class',
            'student_no' => 'Student No',
            'gender' => 'Gender',
            'race' => 'Race',
            'religion' => 'Religion',
            'class_group' => 'Class Group',
            'add_class_group' => 'Add Class Group',
            'group_name' => 'Group Name',
            'priority' => 'Priority',
            'action' => 'Action',
            'edit' => 'Edit',
            'delete' => 'Delete',
            'score_line_settings' => 'Score Line Settings',
            'manual_class_reassignment' => 'Manual Class Reassignment',
            'reassign_all_students' => 'Reassign All Students',
            'view_student_assignments' => 'View Student Assignments',
            'add_subject' => 'Add Subject',
            'subject_name' => 'Subject Name',
            'subject_code' => 'Subject Code',
            'select_excel_file' => 'Select Excel File',
            'import_excel' => 'Import Excel',
            'download_student_list_template' => 'Download Student List Template',
            'manually_add_student' => 'Manually Add Student',
            'select_marks_excel_file' => 'Select Marks Excel File',
            'import_marks' => 'Import Marks',
            'download_marks_template' => 'Download Marks Template',
            'manually_add_mark' => 'Manually Add Mark',
            'select_student' => 'Select Student',
            'select_subject' => 'Select Subject',
            'mark' => 'Mark',
            'auto_class_assignment' => 'Auto Class Assignment',
            'run_auto_assignment' => 'Run Auto Assignment',
            'debug_assignment' => 'Debug Assignment',
            'generate_report' => 'Generate Report',
            'generate_pdf_report' => 'Generate PDF Report',
            'generate_excel_export' => 'Generate Excel Export',
            'login' => 'Login',
            'username' => 'Username',
            'password' => 'Password',
            'submit' => 'Submit',
            'save' => 'Save',
            'cancel' => 'Cancel',
            'update' => 'Update',
            'add' => 'Add',
            'search' => 'Search',
            'no_data_found' => 'No data found',
            'success' => 'Success',
            'error' => 'Error',
            'warning' => 'Warning',
            'info' => 'Information'
        ],
        'ms' => [
            'dashboard' => 'Papan Pemuka',
            'class_group_management' => 'Pengurusan Kumpulan Kelas',
            'subject_management' => 'Pengurusan Mata Pelajaran',
            'student_management' => 'Pengurusan Pelajar',
            'marks_entry' => 'Kemasukan Markah',
            'logout' => 'Log Keluar',
            'total_students' => 'Jumlah Pelajar',
            'female' => 'Perempuan',
            'male' => 'Lelaki',
            'race_distribution' => 'Taburan Bangsa',
            'cina' => 'Cina',
            'melayu' => 'Melayu',
            'indian' => 'India',
            'other' => 'Lain-lain',
            'student_list' => 'Senarai Pelajar',
            'name' => 'Nama',
            'class' => 'Kelas',
            'student_no' => 'No Pelajar',
            'gender' => 'Jantina',
            'race' => 'Bangsa',
            'religion' => 'Agama',
            'class_group' => 'Kumpulan Kelas',
            'add_class_group' => 'Tambah Kumpulan Kelas',
            'group_name' => 'Nama Kumpulan',
            'priority' => 'Keutamaan',
            'action' => 'Tindakan',
            'edit' => 'Sunting',
            'delete' => 'Padam',
            'score_line_settings' => 'Tetapan Garis Markah',
            'manual_class_reassignment' => 'Penetapan Semula Kelas Manual',
            'reassign_all_students' => 'Tetapkan Semula Semua Pelajar',
            'view_student_assignments' => 'Lihat Penetapan Pelajar',
            'add_subject' => 'Tambah Mata Pelajaran',
            'subject_name' => 'Nama Mata Pelajaran',
            'subject_code' => 'Kod Mata Pelajaran',
            'select_excel_file' => 'Pilih Fail Excel',
            'import_excel' => 'Import Excel',
            'download_student_list_template' => 'Muat Turun Templat Senarai Pelajar',
            'manually_add_student' => 'Tambah Pelajar Secara Manual',
            'select_marks_excel_file' => 'Pilih Fail Excel Markah',
            'import_marks' => 'Import Markah',
            'download_marks_template' => 'Muat Turun Templat Markah',
            'manually_add_mark' => 'Tambah Markah Secara Manual',
            'select_student' => 'Pilih Pelajar',
            'select_subject' => 'Pilih Mata Pelajaran',
            'mark' => 'Markah',
            'auto_class_assignment' => 'Penetapan Kelas Automatik',
            'run_auto_assignment' => 'Jalankan Penetapan Automatik',
            'debug_assignment' => 'Debug Penetapan',
            'generate_report' => 'Jana Laporan',
            'generate_pdf_report' => 'Jana Laporan PDF',
            'generate_excel_export' => 'Jana Eksport Excel',
            'login' => 'Log Masuk',
            'username' => 'Nama Pengguna',
            'password' => 'Kata Laluan',
            'submit' => 'Hantar',
            'save' => 'Simpan',
            'cancel' => 'Batal',
            'update' => 'Kemas Kini',
            'add' => 'Tambah',
            'search' => 'Cari',
            'no_data_found' => 'Tiada data dijumpai',
            'success' => 'Berjaya',
            'error' => 'Ralat',
            'warning' => 'Amaran',
            'info' => 'Maklumat'
        ],
        'zh' => [
            'dashboard' => '仪表板',
            'class_group_management' => '班级组管理',
            'subject_management' => '科目管理',
            'student_management' => '学生管理',
            'marks_entry' => '成绩录入',
            'logout' => '登出',
            'total_students' => '学生总数',
            'female' => '女性',
            'male' => '男性',
            'race_distribution' => '种族分布',
            'cina' => '华人',
            'melayu' => '马来人',
            'indian' => '印度人',
            'other' => '其他',
            'student_list' => '学生名单',
            'name' => '姓名',
            'class' => '班级',
            'student_no' => '学号',
            'gender' => '性别',
            'race' => '种族',
            'religion' => '宗教',
            'class_group' => '班级组',
            'add_class_group' => '添加班级组',
            'group_name' => '组名',
            'priority' => '优先级',
            'action' => '操作',
            'edit' => '编辑',
            'delete' => '删除',
            'score_line_settings' => '分数线设置',
            'manual_class_reassignment' => '手动班级重新分配',
            'reassign_all_students' => '重新分配所有学生',
            'view_student_assignments' => '查看学生分配',
            'add_subject' => '添加科目',
            'subject_name' => '科目名称',
            'subject_code' => '科目代码',
            'select_excel_file' => '选择Excel文件',
            'import_excel' => '导入Excel',
            'download_student_list_template' => '下载学生名单模板',
            'manually_add_student' => '手动添加学生',
            'select_marks_excel_file' => '选择成绩Excel文件',
            'import_marks' => '导入成绩',
            'download_marks_template' => '下载成绩模板',
            'manually_add_mark' => '手动添加成绩',
            'select_student' => '选择学生',
            'select_subject' => '选择科目',
            'mark' => '成绩',
            'auto_class_assignment' => '自动班级分配',
            'run_auto_assignment' => '运行自动分配',
            'debug_assignment' => '调试分配',
            'generate_report' => '生成报告',
            'generate_pdf_report' => '生成PDF报告',
            'generate_excel_export' => '生成Excel导出',
            'login' => '登录',
            'username' => '用户名',
            'password' => '密码',
            'submit' => '提交',
            'save' => '保存',
            'cancel' => '取消',
            'update' => '更新',
            'add' => '添加',
            'search' => '搜索',
            'no_data_found' => '未找到数据',
            'success' => '成功',
            'error' => '错误',
            'warning' => '警告',
            'info' => '信息'
        ]
    ];
    
    return isset($translations[$language][$key]) ? $translations[$language][$key] : $key;
}
?>
