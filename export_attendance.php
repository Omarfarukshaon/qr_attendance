<?php
// export_attendance.php
session_start();
require 'includes/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'faculty') {
    die("Unauthorized access.");
}

if (!isset($_GET['course_id'])) {
    die("Course ID is required.");
}

$course_id = $_GET['course_id'];
$today = date('Y-m-d');

$stmt = $pdo->prepare("SELECT course_code FROM courses WHERE id = ?");
$stmt->execute([$course_id]);
$course = $stmt->fetch();
$course_code = $course ? $course['course_code'] : 'Course';

$stmtTotal = $pdo->prepare("SELECT COUNT(DISTINCT attendance_date) as total_classes FROM attendance WHERE course_id = ?");
$stmtTotal->execute([$course_id]);
$totalRow = $stmtTotal->fetch();
$total_classes = $totalRow ? (int)$totalRow['total_classes'] : 0;

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=Attendance_' . $course_code . '_' . $today . '.csv');

$output = fopen('php://output', 'w');

fputs($output, "\xEF\xBB\xBF");

fputcsv($output, ['Roll Number', 'Student Name', 'Today\'s Status', 'Date', 'Total Classes', 'Attended Classes', 'Percentage']);

$query = "
    SELECT 
        u.username AS roll_number, 
        u.full_name,
        CASE WHEN a_today.id IS NOT NULL THEN 'Present' ELSE 'Absent/Pending' END as status,
        (SELECT COUNT(*) FROM attendance a_all WHERE a_all.student_id = u.id AND a_all.course_id = ?) as attended_classes
    FROM users u
    JOIN enrollments e ON u.id = e.student_id
    LEFT JOIN attendance a_today ON u.id = a_today.student_id AND a_today.course_id = ? AND a_today.attendance_date = ?
    WHERE e.course_id = ? AND u.role = 'student'
    ORDER BY u.username ASC
";

$stmt = $pdo->prepare($query);
$stmt->execute([$course_id, $course_id, $today, $course_id]);
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($students as $row) {
    $attended = (int)$row['attended_classes'];
    
    if ($total_classes > 0) {
        $percentage = round(($attended / $total_classes) * 100, 1) . '%';
    } else {
        $percentage = '0%';
    }

    fputcsv($output, [
        $row['roll_number'], 
        $row['full_name'], 
        $row['status'], 
        $today,
        $total_classes,
        $attended,
        $percentage
    ]);
}

fclose($output);
exit;
?>