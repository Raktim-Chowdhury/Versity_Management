<?php
// register.php
session_start();
require 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php'); exit;
}

$username = trim($_POST['username'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$confirm = $_POST['confirm_password'] ?? '';

// basic server-side validation
if ($username === '' || $email === '' || $password === '' || $confirm === '') {
    header('Location: index.php?m=' . urlencode('Please fill all fields.')); exit;
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header('Location: index.php?m=' . urlencode('Invalid email address.')); exit;
}
if (strlen($password) < 6) {
    header('Location: index.php?m=' . urlencode('Password must be at least 6 characters.')); exit;
}
if ($password !== $confirm) {
    header('Location: index.php?m=' . urlencode('Passwords do not match.')); exit;
}

// check if email exists
$stmt = $conn->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
$stmt->bind_param('s', $email);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows > 0) {
    header('Location: index.php?m=' . urlencode('Email already registered. Please login.')); exit;
}
$stmt->close();

// insert user
$hash = password_hash($password, PASSWORD_DEFAULT);
$stmt = $conn->prepare('INSERT INTO users (username, email, password) VALUES (?, ?, ?)');
$stmt->bind_param('sss', $username, $email, $hash);
$ok = $stmt->execute();
$stmt->close();

if ($ok) {
    // redirect to login with message
    header('Location: login.php?m=' . urlencode('Registration successful. Please login.'));
    exit;
} else {
    header('Location: index.php?m=' . urlencode('Registration failed. Try again later.'));
    exit;
}
