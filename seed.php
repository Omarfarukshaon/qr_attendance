<?php

require 'includes/db.php';

$faculty_pass = password_hash('faculty123', PASSWORD_DEFAULT);
$stmt = $pdo->prepare("INSERT IGNORE INTO users (username, password, full_name, role) VALUES ('faculty01', ?, 'Dr. John Smith', 'faculty')");
$stmt->execute([$faculty_pass]);

$student_pass = password_hash('student123', PASSWORD_DEFAULT);
$stmt = $pdo->prepare("INSERT IGNORE INTO users (username, password, full_name, role) VALUES ('student01', ?, 'Alice Johnson', 'student')");
$stmt->execute([$student_pass]);

echo "Test users created successfully! <br>";
echo "Faculty Login -> Username: <b>faculty01</b> | Password: <b>faculty123</b> <br>";
echo "Student Login -> Username: <b>student01</b> | Password: <b>student123</b> <br>";
?>

