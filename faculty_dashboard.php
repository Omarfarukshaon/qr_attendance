<?php
// faculty_dashboard.php
session_start();
require 'includes/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'faculty') {
    header("Location: index.php");
    exit;
}

$faculty_id = $_SESSION['user_id'];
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
        $userStmt->execute([$faculty_id]);
        $user = $userStmt->fetch();

        if ($user && password_verify($current_pass, $user['password'])) {
            $newHash = password_hash($new_pass, PASSWORD_DEFAULT);
            $updateStmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            if ($updateStmt->execute([$newHash, $faculty_id])) {
                $msg = '<div class="alert alert-success py-2 mb-3">Password changed successfully!</div>';
            } else {
                $msg = '<div class="alert alert-danger py-2 mb-3">Failed to update password. Try again.</div>';
            }
        } else {
            $msg = '<div class="alert alert-danger py-2 mb-3">Incorrect current password.</div>';
        }
    }
}

// Fetch Courses
$stmtCourses = $pdo->prepare("SELECT * FROM courses WHERE faculty_id = ? ORDER BY course_code ASC");
$stmtCourses->execute([$faculty_id]);
$my_courses = $stmtCourses->fetchAll(PDO::FETCH_ASSOC);

$selected_course_id = $_GET['course_id'] ?? ($my_courses[0]['id'] ?? null);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Faculty Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .nav-pills .nav-link {
            border-radius: 10px;
            color: var(--text-muted);
            font-weight: 600;
            padding: 0.6rem 1rem;
        }
        .nav-pills .nav-link.active {
            background-color: var(--primary-color);
            color: #ffffff;
        }
        .dropdown-toggle::after { display: none !important; }
    </style>
</head>
<body>

<!-- Glass Navbar -->
<nav class="navbar navbar-dark navbar-custom shadow-sm">
    <div class="container d-flex justify-content-between align-items-center">
        <a class="navbar-brand text-white fs-5 m-0" href="#">Faculty Portal</a>
        
        <div class="dropdown">
            <button class="btn btn-link text-white p-1 border-0" type="button" id="facultyMenu" data-bs-toggle="dropdown" aria-expanded="false">
                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="currentColor" class="bi bi-three-dots-vertical" viewBox="0 0 16 16">
                    <path d="M9.5 13a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0m0-5a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0m0-5a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0"/>
                </svg>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2" aria-labelledby="facultyMenu">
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
        <h4 class="fw-bold mb-1">Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?>! 👋</h4>
        <p class="mb-0 opacity-75 small">Faculty Dashboard</p>
    </div>

    <!-- Active Course Selection -->
    <div class="card card-custom p-3 mb-4">
        <form method="GET" class="row g-3 align-items-center">
            <div class="col-md-8">
                <label class="form-label fw-semibold text-secondary small mb-1">Select Active Course</label>
                <select name="course_id" class="form-select" onchange="this.form.submit()">
                    <?php foreach ($my_courses as $c): ?>
                        <option value="<?php echo $c['id']; ?>" <?php echo ($c['id'] == $selected_course_id) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($c['course_code'] . ' - ' . $c['course_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4 text-md-end mt-md-4">
                <a href="export_attendance.php?course_id=<?php echo $selected_course_id; ?>" class="btn btn-outline-success w-100 fw-semibold" style="border-radius: 10px; padding: 0.625rem;">
                    Export CSV
                </a>
            </div>
        </form>
    </div>

    <?php if ($selected_course_id): ?>
    <ul class="nav nav-pills mb-4 nav-justified bg-white p-1 rounded-3 shadow-sm border" id="pills-tab" role="tablist">
        <li class="nav-item">
            <button class="nav-link active" id="live-tab" data-bs-toggle="pill" data-bs-target="#live" type="button">Live Attendance Session</button>
        </li>
        <li class="nav-item">
            <button class="nav-link" id="overview-tab" data-bs-toggle="pill" data-bs-target="#overview" type="button" onclick="loadOverview()">Semester Overview</button>
        </li>
    </ul>

    <div class="tab-content" id="pills-tabContent">
        <div class="tab-pane fade show active" id="live">
            <div class="row g-4">
                <div class="col-md-5">
                    <div class="card card-custom p-4 text-center">
                        <h6 class="fw-bold mb-3 text-dark">Live Class QR Code</h6>
                        <div id="qr-container" class="qr-display-box mb-3 d-flex align-items-center justify-content-center" style="min-height: 220px;">
                            <p class="text-muted small mb-0">Click below to generate a new QR session for this class.</p>
                        </div>
                        <button id="start-btn" onclick="startQRSession()" class="btn btn-primary-custom w-100">
                            Start Live Attendance (5 Mins)
                        </button>
                        <div id="timer" class="mt-3 fw-bold fs-6 text-danger"></div>
                    </div>
                </div>

                <div class="col-md-7">
                    <div class="card card-custom p-3">
                        <h6 class="fw-bold mb-3 px-2 text-dark">Live Attendance Roster</h6>
                        <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light sticky-top">
                                    <tr>
                                        <th>Roll Number</th>
                                        <th>Student Name</th>
                                        <th class="text-end">Status</th>
                                    </tr>
                                </thead>
                                <tbody id="roster-body">
                                    <tr><td colspan="3" class="text-center text-muted py-4">Loading student roster...</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="tab-pane fade" id="overview">
            <div class="card card-custom p-4">
                <h6 class="fw-bold mb-3 text-dark">Student Percentage Summary</h6>
                <div id="overview-container" class="table-responsive">
                    <p class="text-muted">Loading overview data...</p>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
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
<script>
let courseId = <?php echo json_encode($selected_course_id); ?>;
let pollInterval = null;

function startQRSession() {
    const btn = document.getElementById('start-btn');
    btn.disabled = true;
    btn.innerHTML = `<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Generating...`;

    fetch(`generate_qr.php?course_id=${courseId}`)
        .then(res => res.json())
        .then(data => {
            btn.disabled = false;
            btn.innerHTML = `Start Live Attendance (5 Mins)`;

            if (data.status === 'success' || data.success) {
                document.getElementById('qr-container').innerHTML = `<img src="${data.qr_url}" class="img-fluid rounded border p-2 shadow-sm" style="max-width:200px;">`;
                startTimer(data.expires_in);
                startPolling();
            } else {
                alert("Error generating QR: " + (data.message || "Unknown error"));
            }
        })
        .catch(() => {
            btn.disabled = false;
            btn.innerHTML = `Start Live Attendance (5 Mins)`;
        });
}

function startPolling() {
    if (pollInterval) clearInterval(pollInterval);
    fetchRoster();
    pollInterval = setInterval(fetchRoster, 2000);
}

function fetchRoster() {
    fetch(`get_live_attendance.php?course_id=${courseId}`)
        .then(res => res.json())
        .then(data => {
            let html = '';
            if (data.length === 0) {
                html = '<tr><td colspan="3" class="text-center text-muted py-3">No students enrolled.</td></tr>';
            } else {
                data.forEach(s => {
                    let badge = '';
                    if (s.status === 'Present') {
                        badge = '<span class="badge-status badge-present">Present</span>';
                    } else if (s.status === 'Pending') {
                        badge = '<span class="badge-status badge-pending">Pending</span>';
                    } else {
                        badge = '<span class="badge-status badge-absent">Not Started</span>';
                    }
                    html += `<tr><td class="fw-bold text-primary">${s.roll_number}</td><td class="fw-medium">${s.full_name}</td><td class="text-end">${badge}</td></tr>`;
                });
            }
            document.getElementById('roster-body').innerHTML = html;
        });
}

function loadOverview() {
    fetch(`get_semester_report.php?course_id=${courseId}`)
        .then(res => res.text())
        .then(html => {
            document.getElementById('overview-container').innerHTML = html;
        });
}

function startTimer(seconds) {
    let timerEl = document.getElementById('timer');
    let interval = setInterval(() => {
        let m = Math.floor(seconds / 60);
        let s = seconds % 60;
        timerEl.innerText = `Time Remaining: ${m}:${s < 10 ? '0' : ''}${s}`;
        if (--seconds < 0) {
            clearInterval(interval);
            timerEl.innerText = "QR Code Expired";
        }
    }, 1000);
}

if (courseId) {
    fetchRoster();
}
</script>
</body>
</html>