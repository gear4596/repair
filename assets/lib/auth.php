<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Check if the user is an admin. If not, redirect to login page.
 */
function checkAdmin()
{
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
        header("Location: /repair/login.php");
        exit;
    }
}

/**
 * Attempt to login a user
 * @param PDO $pdo
 * @param string $username
 * @param string $password
 * @return bool
 */
function login($pdo, $username, $password)
{
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        return true;
    }
    return false;
}

/**
 * Logout the user
 */
function logout()
{
    session_destroy();
    header("Location: /repair/login.php");
    exit;
}
?>