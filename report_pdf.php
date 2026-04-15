<?php
require_once 'config.php';

requireRole(['admin','staff']);

// Ensure Composer dependencies are installed
$autoload = __DIR__ . '/vendor/autoload.php';
if (!file_exists($autoload)) {
	header('Content-Type: text/plain; charset=utf-8');
	http_response_code(500);
	echo "Dependencies not installed. Please run: composer install (in '" . __DIR__ . "')";
	exit();
}
require_once $autoload;

try {
    $pdo = getDBConnection();

    $classFilter = trim($_GET['class'] ?? '');
    if (currentUserRole() === 'staff') {
        $stmt = $pdo->prepare("SELECT class_name FROM staff_class_assignments WHERE staff_user_id=?");
        $stmt->execute([currentUserId()]);
        $assigned = $stmt->fetchAll(PDO::FETCH_COLUMN);
        if ($classFilter === '' || !in_array($classFilter, $assigned, true)) {
            throw new Exception('Not allowed to generate this report.');
        }
    }

    // Get subjects
    $subjectsStmt = $pdo->query("SELECT id, subject_name, subject_code FROM subjects ORDER BY subject_name");
    $subjects = $subjectsStmt->fetchAll();

    // Build marks map (student_id -> subject_id -> mark)
    $marksStmt = $pdo->query("SELECT student_id, subject_id, mark FROM student_marks");
    $marksMap = [];
    foreach ($marksStmt as $row) {
        $sid = (int)$row['student_id'];
        $subId = (int)$row['subject_id'];
        $marksMap[$sid][$subId] = (float)$row['mark'];
    }

    // Get students with class group (optional class filter)
    if ($classFilter !== '') {
        $studentsStmt = $pdo->prepare("SELECT s.id, s.student_name, s.student_no, s.class, cg.group_name FROM students s LEFT JOIN class_groups cg ON s.class_group_id = cg.id WHERE s.class = ? ORDER BY s.student_name");
        $studentsStmt->execute([$classFilter]);
        $students = $studentsStmt->fetchAll();
    } else {
        $studentsStmt = $pdo->query("SELECT s.id, s.student_name, s.student_no, s.class, cg.group_name FROM students s LEFT JOIN class_groups cg ON s.class_group_id = cg.id ORDER BY s.student_name");
        $students = $studentsStmt->fetchAll();
    }

    // Initialize TCPDF (Landscape A4)
    $pdf = new TCPDF('L', 'mm', 'A4', true, 'UTF-8', false);
    $pdf->SetCreator('Auto Class Separation System');
    $pdf->SetAuthor('Auto Class Separation System');
    $pdf->SetTitle('Class Assignment Report');
    $pdf->SetSubject('Student Marks and Class Group Assignments');
    $pdf->SetMargins(10, 10, 10);
    $pdf->SetAutoPageBreak(true, 10);
    $pdf->AddPage();

    // Title
    $titleHtml = '<h2 style="text-align:center;margin:0;">Class Assignment Report</h2>';
    if ($classFilter !== '') {
        $titleHtml .= '<p style="text-align:center;margin:4px 0 0 0;">Class: <b>' . htmlspecialchars($classFilter) . '</b></p>';
    }
    $titleHtml .= '<p style="text-align:center;margin:4px 0 10px 0;">Generated on ' . date('Y-m-d H:i') . '</p>';
    $pdf->SetFont('helvetica', '', 10);
    $pdf->writeHTML($titleHtml, true, false, true, false, '');

    // Build table
    $pdf->SetFont('helvetica', '', 8);
    $html = '<table border="1" cellpadding="3" cellspacing="0">';
    $html .= '<thead>';
    $html .= '<tr style="background-color:#f2f2f2;">';
    $html .= '<th><b>Name</b></th>';
    $html .= '<th><b>Student No</b></th>';
    $html .= '<th><b>Class</b></th>';
    foreach ($subjects as $subject) {
        $html .= '<th><b>' . htmlspecialchars($subject['subject_code']) . '</b></th>';
    }
    $html .= '<th><b>Class Group</b></th>';
    $html .= '</tr>';
    $html .= '</thead>';
    $html .= '<tbody>';

    foreach ($students as $student) {
        $html .= '<tr>';
        $html .= '<td>' . htmlspecialchars($student['student_name']) . '</td>';
        $html .= '<td>' . htmlspecialchars($student['student_no']) . '</td>';
        $html .= '<td>' . htmlspecialchars($student['class']) . '</td>';
        $sid = (int)$student['id'];
        foreach ($subjects as $subject) {
            $subId = (int)$subject['id'];
            $mark = isset($marksMap[$sid][$subId]) ? $marksMap[$sid][$subId] : null;
            $cell = $mark === null ? 'N/A' : (strpos((string)$mark, '.') !== false ? number_format($mark, 2) : (string)(int)$mark);
            $html .= '<td style="text-align:center;">' . $cell . '</td>';
        }
        $html .= '<td>' . (!empty($student['group_name']) ? htmlspecialchars($student['group_name']) : '-') . '</td>';
        $html .= '</tr>';
    }

    $html .= '</tbody>';
    $html .= '</table>';

    $pdf->writeHTML($html, true, false, true, false, '');

    // Output PDF inline
    $pdf->Output('class_assignment_report.pdf', 'I');
    exit();

} catch (Exception $e) {
    header('Content-Type: text/plain; charset=utf-8');
    http_response_code(500);
    echo 'Error generating report: ' . $e->getMessage();
    exit();
}
