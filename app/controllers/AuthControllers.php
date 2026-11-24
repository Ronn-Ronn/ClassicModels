<?php

session_start();
require_once __DIR__ . '/../models/UserModel.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../views/auth/login.php', true, 303);
    exit;
}

$username = trim((string) ($_POST['username'] ?? ''));
$password = (string) ($_POST['password'] ?? '');

if ($username === '' || $password === '') {
    $_SESSION['error'] = 'Please enter your username and password.';
    header('Location: ../views/auth/login.php', true, 303);
    exit;
}

try {
    $user = (new UserModel())->login($username, $password);
} catch (Throwable $e) {
    error_log('Login error: ' . $e->getMessage());
    $_SESSION['error'] = 'Login is temporarily unavailable.';
    header('Location: ../views/auth/login.php', true, 303);
    exit;
}

if (!$user) {
    $_SESSION['error'] = 'Invalid username or password.';
    header('Location: ../views/auth/login.php', true, 303);
    exit;
}

session_regenerate_id(true);
$_SESSION['user_id'] = (int) $user['id'];
$_SESSION['username'] = $user['username'];
$_SESSION['full_name'] = $user['full_name'];
$_SESSION['role_id'] = (int) $user['role_id'];
$_SESSION['role'] = strtolower((string) $user['role']);
unset($_SESSION['error']);

header('Location: ../views/dashboard.php', true, 303);
exit;
