<?php
session_start();
require_once 'databaseConnection.php';

if (!isset($_SESSION['userEmail']) && isset($_COOKIE['rememberme'])) {
    $token = $_COOKIE['rememberme'];
    $mysqli = db_connect();

    $stmt = $mysqli->prepare("SELECT userEmail FROM arthavidhiLoginData WHERE rememberToken=? LIMIT 1");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $stmt->store_result();
    $stmt->bind_result($email);
    if ($stmt->num_rows > 0) {
        $stmt->fetch();
        $_SESSION['userEmail'] = $email;
    } else {
        // Invalid token, delete cookie
        setcookie('rememberme', '', time() - 3600, "/");
    }
    $stmt->close();
    db_close($mysqli);
}

if (!isset($_SESSION['userEmail'])) {
    header("Location: login.php");
    exit();
}
?>
