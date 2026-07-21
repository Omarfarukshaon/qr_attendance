<?php
// get_live_attendance.php
session_start();
require 'includes/db.php';
header('Content-Type: application/json');

if (!isset($_GET['course_id']) || empty($_GET['course_id'])) {
    echo json_encode([]);
    exit;
}

$course_id = $_GET['course_id'];

try {
    // Check if a QR session was generated today for this course
    $stmtSession = $pdo->prepare("SELECT COUNT(*) FROM qr_sessions WHERE course_id = ? AND DATE(expires_at) = CURDATE()");
    $stmtSession->execute([$course_id]);
    $session_started = ($stmtSession->fetchColumn() > 0);

    $query = "
        SELECT 
            u.username AS roll_number, 
            u.full_name, 
            a.status 
        FROM users u
        JOIN enrollments e ON u.id = e.student_id
        LEFT JOIN attendance a ON u.id = a.student_id 
            AND a.course_id = ? 
            AND a.attendance_date = CURDATE()
        WHERE e.course_id = ? AND u.role = 'student'
        ORDER BY u.username ASC
    ";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute([$course_id, $course_id]);
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $results = [];
    foreach ($students as $student) {
        if (!$session_started) {
            $current_status = 'Not Started';
        } else {
            $current_status = $student['status'] ? ucfirst($student['status']) : 'Pending';
        }
        
        $results[] = [
            'roll_number' => $student['roll_number'],
            'full_name'   => $student['full_name'],
            'status'      => $current_status
        ];
    }

    echo json_encode($results);

} catch (PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>