<?php
// get_date_attendance.php
session_start();
require 'includes/db.php';

header('Content-Type: application/json');

if (!isset($_GET['course_id']) || !isset($_GET['date'])) {
    echo json_encode([]);
    exit;
}

$course_id = $_GET['course_id'];
$selected_date = $_GET['date'];

$query = "
    SELECT 
        u.username AS roll_number, 
        u.full_name,
        a.id AS attendance_id
    FROM users u
    JOIN enrollments e ON u.id = e.student_id
    LEFT JOIN attendance a ON u.id = a.student_id AND a.course_id = ? AND DATE(a.attendance_date) = ?
    WHERE e.course_id = ? AND u.role = 'student'
    ORDER BY u.username ASC
";

$stmt = $pdo->prepare($query);
$stmt->execute([$course_id, $selected_date, $course_id]);
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);

$results = [];
foreach ($students as $row) {
    $results[] = [
        'roll_number' => $row['roll_number'],
        'full_name'   => $row['full_name'],
        'status'      => $row['attendance_id'] ? 'Present' : 'Absent'
    ];
}

echo json_encode($results);
?>