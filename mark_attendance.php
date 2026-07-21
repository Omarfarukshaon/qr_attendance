<?php
// mark_attendance.php
session_start();
require 'includes/db.php';

$message = '';
$status = 'error';

if (!isset($_GET['token'])) {
    $message = "Invalid or missing QR token.";
} else {
    $token = $_GET['token'];

    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
        $_SESSION['pending_qr_token'] = $token;
        header("Location: index.php");
        exit;
    }

    $student_id = $_SESSION['user_id'];

    $stmt = $pdo->prepare("SELECT * FROM qr_sessions WHERE token = ? AND expires_at > NOW()");
    $stmt->execute([$token]);
    $qr_session = $stmt->fetch();

    if (!$qr_session) {
        $message = "This QR code has expired or is invalid. Please ask the professor to generate a new one.";
    } else {
        $course_id = $qr_session['course_id'];

        $stmtEnroll = $pdo->prepare("SELECT * FROM enrollments WHERE student_id = ? AND course_id = ?");
        $stmtEnroll->execute([$student_id, $course_id]);
        
        if (!$stmtEnroll->fetch()) {
            $message = "You are not enrolled in this course.";
        } else {
            $stmtCheck = $pdo->prepare("SELECT * FROM attendance WHERE student_id = ? AND course_id = ? AND attendance_date = CURDATE()");
            $stmtCheck->execute([$student_id, $course_id]);

            if ($stmtCheck->fetch()) {
                $status = 'warning';
                $message = "Your attendance has already been marked for this class today!";
            } else {
                $stmtInsert = $pdo->prepare("INSERT INTO attendance (student_id, course_id, attendance_date, status) VALUES (?, ?, CURDATE(), 'present')");
                if ($stmtInsert->execute([$student_id, $course_id])) {
                    $status = 'success';
                    $message = "Attendance marked successfully! You are present.";
                } else {
                    $message = "A database error occurred. Please try scanning again.";
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Scan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f4f7f6; height: 100vh; display: flex; align-items: center; justify-content: center; }
        .result-card { max-width: 400px; width: 90%; border: none; border-radius: 16px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); text-align: center; padding: 40px 20px; }
        .icon-circle { width: 80px; height: 80px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 40px; margin: 0 auto 20px; }
        .success-bg { background-color: #d1e7dd; color: #0f5132; }
        .error-bg { background-color: #f8d7da; color: #842029; }
        .warning-bg { background-color: #fff3cd; color: #664d03; }
    </style>
</head>
<body>

    <div class="card result-card bg-white">
        <?php if ($status === 'success'): ?>
            <div class="icon-circle success-bg">✅</div>
            <h3 class="fw-bold text-success mb-3">Success!</h3>
        <?php elseif ($status === 'warning'): ?>
            <div class="icon-circle warning-bg">⚠️</div>
            <h3 class="fw-bold text-warning mb-3">Already Marked</h3>
        <?php else: ?>
            <div class="icon-circle error-bg">❌</div>
            <h3 class="fw-bold text-danger mb-3">Scan Failed</h3>
        <?php endif; ?>

        <p class="text-secondary mb-4 fs-5"><?php echo htmlspecialchars($message); ?></p>

        <a href="student_dashboard.php" class="btn <?php echo $status === 'success' ? 'btn-success' : 'btn-secondary'; ?> btn-lg w-100 rounded-pill fw-bold">
            Go to Dashboard
        </a>
    </div>

</body>
</html>