<?php
// index.php
session_start();
require 'includes/db.php';

$error = '';

if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'faculty') {
        header("Location: faculty_dashboard.php");
        exit;
    } elseif ($_SESSION['role'] === 'student') {
        header("Location: student_dashboard.php");
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (!empty($username) && !empty($password)) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];

            if ($user['role'] === 'faculty') {
                header("Location: faculty_dashboard.php");
                exit;
            } else {
                header("Location: student_dashboard.php");
                exit;
            }
        } else {
            $error = 'Invalid username or password.';
        }
    } else {
        $error = 'Please fill in all fields.';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Smart QR Attendance</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .login-card {
            max-width: 400px;
            border-radius: var(--radius-lg);
        }
        .qr-badge {
            width: 56px;
            height: 56px;
            background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 1.1rem;
            margin: 0 auto 1rem auto;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.25);
        }
    </style>
</head>
<body class="d-flex align-items-center min-vh-100">

<div class="container">
    <div class="row justify-content-center">
        <div class="col-12">
            <div class="card card-custom login-card p-4 p-sm-5 mx-auto">
                <div class="text-center mb-4">
                    <div class="qr-badge">QR</div>
                    <h4 class="fw-bold text-dark mb-1">Attendance Portal</h4>
                    <p class="text-muted small mb-0">Sign in to access your dashboard</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger py-2 text-center border-0 small mb-4" style="background-color: #fee2e2; color: #991b1b; border-radius: 10px;">
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <form id="loginForm" method="POST" action="" autocomplete="off">
                    <!-- Hidden inputs prevent browser autofill -->
                    <input type="text" style="display:none" name="fakeusernameremembered"/>
                    <input type="password" style="display:none" name="fakepasswordremembered"/>

                    <div class="mb-3">
                        <label for="username" class="form-label fw-semibold small text-secondary">Username / Roll No</label>
                        <input type="text" id="username" name="username" class="form-control" required placeholder="Enter username" autocomplete="one-time-code">
                    </div>

                    <div class="mb-4">
                        <label for="password" class="form-label fw-semibold small text-secondary">Password</label>
                        <input type="password" id="password" name="password" class="form-control" required placeholder="Enter password" autocomplete="new-password">
                    </div>

                    <button type="submit" class="btn btn-primary-custom w-100 py-2 fs-6">Sign In</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    // Force clear form fields on page load
    window.addEventListener('DOMContentLoaded', () => {
        document.getElementById('loginForm').reset();
        document.getElementById('username').value = '';
        document.getElementById('password').value = '';
    });
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>