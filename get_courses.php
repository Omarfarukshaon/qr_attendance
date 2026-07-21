<?php
// get_courses.php
require 'includes/db.php';
session_start();

if (isset($_GET['session_id']) && isset($_SESSION['user_id'])) {
    $session_id = $_GET['session_id'];
    $faculty_id = $_SESSION['user_id'];
    
    $stmt = $pdo->prepare("
        SELECT id, course_code, course_name 
        FROM courses 
        WHERE faculty_id = ? AND session_id = ?
        ORDER BY course_code ASC
    ");
    $stmt->execute([$faculty_id, $session_id]);
    $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo '<option value="">-- Choose a Course --</option>';
    foreach ($courses as $course) {
        echo '<option value="' . $course['id'] . '">' . htmlspecialchars($course['course_code'] . ' - ' . $course['course_name']) . '</option>';
    }
}
?>