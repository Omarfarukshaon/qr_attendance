<?php
// student_dashboard.php
session_start();
require 'includes/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: index.php");
    exit;
}

$student_id = $_SESSION['user_id'];
$full_name = $_SESSION['full_name'];
$roll_number = $_SESSION['username'];
$msg = '';

// Handle Password Change Request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_pass = trim($_POST['current_password'] ?? '');
    $new_pass = trim($_POST['new_password'] ?? '');
    $confirm_pass = trim($_POST['confirm_password'] ?? '');

    if (empty($current_pass) || empty($new_pass) || empty($confirm_pass)) {
        $msg = '<div class="alert alert-danger py-2 mb-3">Please fill in all password fields.</div>';
    } elseif ($new_pass !== $confirm_pass) {
        $msg = '<div class="alert alert-danger py-2 mb-3">New passwords do not match!</div>';
    } elseif (strlen($new_pass) < 6) {
        $msg = '<div class="alert alert-danger py-2 mb-3">New password must be at least 6 characters.</div>';
    } else {
        $userStmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
        $userStmt->execute([$student_id]);
        $user = $userStmt->fetch();

        if ($user && password_verify($current_pass, $user['password'])) {
            $newHash = password_hash($new_pass, PASSWORD_DEFAULT);
            $updateStmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            if ($updateStmt->execute([$newHash, $student_id])) {
                $msg = '<div class="alert alert-success py-2 mb-3">Password changed successfully!</div>';
            } else {
                $msg = '<div class="alert alert-danger py-2 mb-3">Failed to update password. Try again.</div>';
            }
        } else {
            $msg = '<div class="alert alert-danger py-2 mb-3">Incorrect current password.</div>';
        }
    }
}

// Fetch enrolled courses
$coursesStmt = $pdo->prepare("
    SELECT c.id, c.course_code, c.course_name 
    FROM courses c
    JOIN enrollments e ON c.id = e.course_id
    WHERE e.student_id = ?
");
$coursesStmt->execute([$student_id]);
$my_courses = $coursesStmt->fetchAll(PDO::FETCH_ASSOC);

$course_stats = [];

foreach ($my_courses as $c) {
    $c_id = $c['id'];
    
    // Total Classes Held
    try {
        $total_stmt = $pdo->prepare("SELECT COUNT(*) FROM qr_sessions WHERE course_id = ?");
        $total_stmt->execute([$c_id]);
        $total_held = $total_stmt->fetchColumn();
    } catch (PDOException $e) {
        $total_stmt = $pdo->prepare("SELECT COUNT(DISTINCT DATE(created_at)) FROM attendance WHERE course_id = ?");
        $total_stmt->execute([$c_id]);
        $total_held = $total_stmt->fetchColumn();
    }

    // Classes Attended
    $attended_stmt = $pdo->prepare("SELECT COUNT(*) FROM attendance WHERE student_id = ? AND course_id = ? AND status = 'present'");
    $attended_stmt->execute([$student_id, $c_id]);
    $attended = $attended_stmt->fetchColumn();

    // Percentage
    $pct = ($total_held > 0) ? round(($attended / $total_held) * 100) : 100;

    $course_stats[] = [
        'code' => $c['course_code'],
        'name' => $c['course_name'],
        'attended' => $attended,
        'total' => $total_held,
        'percentage' => $pct
    ];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .progress { height: 8px; border-radius: 4px; background-color: #e2e8f0; }
        .dropdown-toggle::after { display: none !important; }
    </style>
</head>
<body>

<!-- Glass Navbar -->
<nav class="navbar navbar-dark navbar-custom shadow-sm">
    <div class="container d-flex justify-content-between align-items-center">
        <a class="navbar-brand text-white fs-5 m-0" href="#">Student Portal</a>

        <div class="dropdown">
            <button class="btn btn-link text-white p-1 border-0" type="button" id="studentMenu" data-bs-toggle="dropdown" aria-expanded="false">
                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="currentColor" class="bi bi-three-dots-vertical" viewBox="0 0 16 16">
                    <path d="M9.5 13a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0m0-5a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0m0-5a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0"/>
                </svg>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2" aria-labelledby="studentMenu">
                <li>
                    <button type="button" class="dropdown-item py-2 fw-semibold" data-bs-toggle="modal" data-bs-target="#changePasswordModal">
                        Change Password
                    </button>
                </li>
                <li><hr class="dropdown-divider my-1"></li>
                <li>
                    <a class="dropdown-item py-2 text-danger fw-semibold" href="logout.php">Logout</a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<div class="container my-4">
    <?php echo $msg; ?>

    <!-- Banner Welcome Header -->
    <div class="banner-card p-4 mb-4">
        <h4 class="fw-bold mb-1">Welcome, <?php echo htmlspecialchars($full_name); ?>! 👋</h4>
        <p class="mb-0 opacity-75 small">Roll Number: <strong><?php echo htmlspecialchars($roll_number); ?></strong></p>
    </div>

    <h6 class="fw-bold mb-3 text-dark">Course Attendance Overview</h6>

    <div class="row g-3">
        <?php foreach ($course_stats as $stat): ?>
            <?php 
                $bar_color = 'bg-success';
                if ($stat['percentage'] < 75) $bar_color = 'bg-warning';
                if ($stat['percentage'] < 60) $bar_color = 'bg-danger';
            ?>
            <div class="col-md-6 col-lg-4">
                <div class="card card-custom p-3">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <span class="badge bg-light text-secondary border mb-1 fw-semibold"><?php echo htmlspecialchars($stat['code']); ?></span>
                            <h6 class="fw-bold text-dark mb-0"><?php echo htmlspecialchars($stat['name']); ?></h6>
                        </div>
                        <span class="fw-bold fs-5 text-primary"><?php echo $stat['percentage']; ?>%</span>
                    </div>
                    
                    <div class="progress my-3">
                        <div class="progress-bar <?php echo $bar_color; ?>" role="progressbar" style="width: <?php echo $stat['percentage']; ?>%"></div>
                    </div>
                    
                    <div class="d-flex justify-content-between text-muted small">
                        <span>Attended: <strong><?php echo $stat['attended']; ?></strong></span>
                        <span>Total Held: <strong><?php echo $stat['total']; ?></strong></span>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Modal -->
<div class="modal fade" id="changePasswordModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg" style="border-radius: var(--radius-lg);">
      <div class="modal-header bg-dark text-white border-0">
        <h6 class="modal-title fw-bold">Change Password</h6>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form method="POST" action="">
          <div class="modal-body p-4">
            <div class="mb-3">
                <label class="form-label fw-semibold small text-secondary">Current Password</label>
                <input type="password" name="current_password" class="form-control" required placeholder="Enter current password">
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold small text-secondary">New Password</label>
                <input type="password" name="new_password" class="form-control" minlength="6" required placeholder="Enter new password">
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold small text-secondary">Confirm New Password</label>
                <input type="password" name="confirm_password" class="form-control" minlength="6" required placeholder="Confirm new password">
            </div>
          </div>
          <div class="modal-footer border-0 bg-light">
            <button type="button" class="btn btn-light border fw-semibold" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" name="change_password" class="btn btn-primary-custom">Update Password</button>
          </div>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>