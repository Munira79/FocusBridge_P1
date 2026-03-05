<?php
session_start();
include 'db_config.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $student_id = isset($_POST['student_id']) ? $_POST['student_id'] : '';
    $teacher_id = isset($_POST['teacher_id']) ? $_POST['teacher_id'] : '';
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $role = $_POST['role']; // Get role from form

    // Teacher does not pick department/batch/section during registration
    $department = isset($_POST['department']) ? $_POST['department'] : '';
    $batch = isset($_POST['batch']) ? $_POST['batch'] : '';
    $section = isset($_POST['section']) ? $_POST['section'] : '';
    
    // Only allow these roles at registration time
    if (!in_array($role, ['student', 'teacher'], true)) {
        $_SESSION['reg_error'] = "Invalid role selected.";
        header("Location: register.php");
        exit();
    }

    // Use appropriate ID based on role (stored in users.student_id field)
    $user_id_field = ($role === 'teacher') ? $teacher_id : $student_id;

    if ($role === 'teacher') {
        $department = null;
        $batch = null;
        $section = null;
    }

    // Check if passwords match
    if ($password !== $confirm_password) {
        $_SESSION['reg_error'] = "Passwords do not match. Please try again.";
        header("Location: register.php");
        exit();
    }

    // Hash the password for security
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // Check if email already exists
    $sql_check = "SELECT id FROM users WHERE email = ?";
    $stmt_check = $conn->prepare($sql_check);
    $stmt_check->bind_param("s", $email);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();

    if ($result_check->num_rows > 0) {
        $_SESSION['reg_error'] = "This email is already registered. Please login.";
        header("Location: register.php");
        exit();
    }

    // Insert new user into database
    $sql_insert = "INSERT INTO users (name, email, student_id, password, role, department, batch, section) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt_insert = $conn->prepare($sql_insert);
    $stmt_insert->bind_param("ssssssss", $name, $email, $user_id_field, $hashed_password, $role, $department, $batch, $section);

    if ($stmt_insert->execute()) {
        $_SESSION['reg_success'] = "Registration successful! You can now log in.";
        header("Location: login.php?role=" . urlencode($role));
        exit();
    } else {
        $_SESSION['reg_error'] = "Registration failed. Please try again.";
        header("Location: register.php");
        exit();
    }
}
?>