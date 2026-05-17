<?php
/**
 * TripWise - Authentication Functions
 */

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Require login - redirects to login page if not authenticated
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

// Register a new user
function registerUser($username, $email, $password) {
    global $pdo;
    try {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        // Our TripWise schema uses: user_id, name, email, password
        // Keep `username` input as `name`.
        $stmt = $pdo->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
        $stmt->execute([$username, $email, $hashed]);
        return true;
    } catch (PDOException $e) {
        return false;
    }
}

// Login user
function loginUser($username, $password) {
    global $pdo;
    // Our TripWise schema stores user name in `name` (not `username`).
    $stmt = $pdo->prepare("SELECT * FROM users WHERE name = ? OR email = ?");
    $stmt->execute([$username, $username]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['name'];
        return true;
    }
    return false;
}

// Logout user
function logout() {
    session_destroy();
    header('Location: login.php');
    exit;
}

