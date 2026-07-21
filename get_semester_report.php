<?php
// get_semester_report.php
session_start();
require 'includes/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'faculty') {
    echo "<p class='text-danger'>Unauthorized access.</p>";
    exit;
}

if (!isset($_GET['course_id']) || empty($_GET['course_id'])) {
    echo "<p class='text-muted'>No course selected.</p>";
    exit;
}

$course_id = $_GET['course_id'];

try {
    $stmtTotal = $pdo->prepare("SELECT COUNT(DISTINCT attendance_date) FROM attendance WHERE course_id = ?");
    $stmtTotal->execute([$course_id]);
    $total_classes = $stmtTotal->fetchColumn() ?: 0;

    $query = "
        SELECT 
            u.username AS roll_number, 
            u.full_name,
            COUNT(a.id) as classes_attended
        FROM users u
        JOIN enrollments e ON u.id = e.student_id
        LEFT JOIN attendance a ON u.id = a.student_id AND a.course_id = ? AND a.status = 'present'
        WHERE e.course_id = ? AND u.role = 'student'
        GROUP BY u.id
        ORDER BY u.username ASC
    ";

    $stmt = $pdo->prepare($query);
    $stmt->execute([$course_id, $course_id]);
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($students)) {
        echo "<p class='text-muted p-3'>No students enrolled in this course.</p>";
        exit;
    }

    echo "
    <table class='table table-bordered table-striped align-middle mb-0'>
        <thead class='table-dark'>
            <tr>
                <th>Roll Number</th>
                <th>Student Name</th>
                <th class='text-center'>Attended / Total</th>
                <th class='text-center'>Percentage</th>
            </tr>
        </thead>
        <tbody>";

    foreach ($students as $student) {
        $attended = $student['classes_attended'];
        $percentage = ($total_classes > 0) ? round(($attended / $total_classes) * 100, 1) : 100;
        
        $badgeClass = 'bg-success';
        if ($percentage < 75) $badgeClass = 'bg-warning text-dark';
        if ($percentage < 60) $badgeClass = 'bg-danger';

        echo "<tr>
            <td class='fw-bold text-primary'>{$student['roll_number']}</td>
            <td>{$student['full_name']}</td>
            <td class='text-center'>{$attended} / {$total_classes}</td>
            <td class='text-center'><span class='badge {$badgeClass} fs-6'>{$percentage}%</span></td>
        </tr>";
    }

    echo "</tbody></table>";

} catch (PDOException $e) {
    echo "<p class='text-danger'>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}
?>