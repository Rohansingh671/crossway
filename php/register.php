<?php
require_once 'databaseConnection.php';

// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Collect form inputs
    $name = $_POST['name'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $confirmPassword = $_POST['confirm_password'];

    // Input validation
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        die("Invalid email format.");
    }
    if (strlen($password) < 8 || strlen($password) > 20) {
        die("Password must be between 8 and 20 characters.");
    }
    if ($password !== $confirmPassword) {
        die("Passwords do not match.");
    }

    // Connect to the database
    $mysqli = db_connect();
    if (!$mysqli) {
        die("Database connection failed.");
    }

    // Check if email already exists
    $stmt = $mysqli->prepare("SELECT userEmail FROM arthavidhiLoginData WHERE userEmail = ?");
    if ($stmt) {
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            die("Email already exists.");
        }

        $stmt->close();
    } else {
        die("Error preparing statement: " . $mysqli->error);
    }

    // Insert new user
    $stmt = $mysqli->prepare("INSERT INTO arthavidhiLoginData (name, userEmail, userPassword, userLastLogin) VALUES (?, ?, ?, CURRENT_TIMESTAMP)");
    if ($stmt) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt->bind_param("sss", $name, $email, $hashed_password);

        if ($stmt->execute()) {
            $stmt->close();
            db_close($mysqli);
            header("Location: ../login.php");
            exit;
        } else {
            die("Error inserting data: " . $stmt->error);
        }
    } else {
        die("Error preparing statement: " . $mysqli->error);
    }

    // Close database connection
    db_close($mysqli);
}
