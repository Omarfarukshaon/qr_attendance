<?php
// generate_qr.php
session_start();
require 'includes/db.php';

header('Content-Type: application/json');

$course_id = $_GET['course_id'] ?? ($_POST['course_id'] ?? null);

if (!$course_id) {
    echo json_encode(['status' => 'error', 'message' => 'Missing course_id']);
    exit;
}

try {
    $token = bin2hex(random_bytes(16));
    
    $query = "INSERT INTO qr_sessions (course_id, token, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 5 MINUTE))";
    $stmt = $pdo->prepare($query);
    
    if ($stmt->execute([$course_id, $token])) {
        $server_ip = $_SERVER['HTTP_HOST'];
        $scan_url = "http://" . $server_ip . "/qr_attendance/mark_attendance.php?token=" . $token;
        
        $qr_image_url = "https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=" . urlencode($scan_url);
        
        echo json_encode([
            'status' => 'success', 
            'success' => true,
            'qr_url' => $qr_image_url, 
            'expires_in' => 300
        ]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Database error']);
    }
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>