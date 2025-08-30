<?php
require_once 'php/databaseConnection.php';
session_start();

// Delete session
session_unset();
session_destroy();

// Delete remember token from DB if it exists
if (isset($_COOKIE['rememberme'])) {
    $token = $_COOKIE['rememberme'];
    $mysqli = db_connect();
    $stmt = $mysqli->prepare("UPDATE arthavidhiLoginData SET rememberToken=NULL WHERE rememberToken=?");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $stmt->close();
    db_close($mysqli);

    // Delete the cookie with same parameters as set
    setcookie('rememberme', '', time() - 3600, "/", "", true, true);
}

// Redirect to login
header("Location: login.php");
exit();
?>
