<?php
// Authentication Controller

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password.';
    } else {
        if (login($username, $password)) {
            header("Location: ?page=dashboard");
            exit;
        } else {
            $error = 'Invalid username or password.';
        }
    }
}
?>