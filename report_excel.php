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

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;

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

    // Create spreadsheet
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Class Assignment');

    // Header row
    $col = 1; // Column index starts at 1 (A)
    $sheet->setCellValueByColumnAndRow($col++, 1, 'Name');
    $sheet->setCellValueByColumnAndRow($col++, 1, 'Student No');
    $sheet->setCellValueByColumnAndRow($col++, 1, 'Class');
    foreach ($subjects as $subject) {
        $sheet->setCellValueByColumnAndRow($col++, 1, $subject['subject_code']);
    }
    $sheet->setCellValueByColumnAndRow($col++, 1, 'Class Group');

    // Style header
    $headerRange = 'A1:' . $sheet->getCellByColumnAndRow($col - 1, 1)->getColumn() . '1';
    $sheet->getStyle($headerRange)->getFont()->setBold(true);
    $sheet->getStyle($headerRange)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $sheet->getStyle($headerRange)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F2F2F2');
    $sheet->getStyle($headerRange)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

    // Data rows
    $rowNum = 2;
    foreach ($students as $student) {
        $col = 1;
        $sheet->setCellValueByColumnAndRow($col++, $rowNum, $student['student_name']);
        $sheet->setCellValueByColumnAndRow($col++, $rowNum, $student['student_no']);
        $sheet->setCellValueByColumnAndRow($col++, $rowNum, $student['class']);

        $sid = (int)$student['id'];
        foreach ($subjects as $subject) {
            $subId = (int)$subject['id'];
            $mark = isset($marksMap[$sid][$subId]) ? $marksMap[$sid][$subId] : null;
            if ($mark === null) {
                $sheet->setCellValueByColumnAndRow($col++, $rowNum, 'N/A');
            } else {
                $sheet->setCellValueByColumnAndRow($col++, $rowNum, $mark);
            }
        }

        $sheet->setCellValueByColumnAndRow($col++, $rowNum, $student['group_name'] ?: '-');
        $rowNum++;
    }

    // Borders for data
    if ($rowNum > 2) {
        $dataRange = 'A2:' . $sheet->getCellByColumnAndRow($col - 1, $rowNum - 1)->getColumn() . ($rowNum - 1);
        $sheet->getStyle($dataRange)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_HAIR);
        $sheet->getStyle($dataRange)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle($dataRange)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
    }

    // Autosize columns
    $highestColumn = $sheet->getHighestColumn();
    foreach (range('A', $highestColumn) as $colLetter) {
        $sheet->getColumnDimension($colLetter)->setAutoSize(true);
    }

    // Freeze header row
    $sheet->freezePane('A2');

    // Output headers
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="class_assignment_report.xlsx"');
    header('Cache-Control: max-age=0');

    $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
    $writer->save('php://output');
    exit();

} catch (Exception $e) {
    header('Content-Type: text/plain; charset=utf-8');
    http_response_code(500);
    echo 'Error generating Excel: ' . $e->getMessage();
    exit();
}
