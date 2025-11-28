<?php
// login_process.php
session_start();
require 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php'); 
    exit;
}

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if ($email === '' || $password === '') {
    header('Location: login.php?m=' . urlencode('Please fill all fields.'));
    exit;
}

// Fetch user info
$stmt = $conn->prepare('SELECT id, password, username, email FROM users WHERE email = ? LIMIT 1');
$stmt->bind_param('s', $email);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows === 0) {
    header('Location: login.php?m=' . urlencode('Invalid email or password.'));
    exit;
}

$user = $res->fetch_assoc();
$stmt->close();

// Verify password
if (password_verify($password, $user['password'])) {
    session_regenerate_id(true);
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['email'] = $user['email'];

    // Redirect based on admin or regular user
    if ($user['email'] === 'admin@gmail.com') {
        header('Location: admin.php');
    } else {
        header('Location: dashboard.php');
    }
    exit;
} else {
    header('Location: login.php?m=' . urlencode('Invalid email or password.'));
    exit;
}
