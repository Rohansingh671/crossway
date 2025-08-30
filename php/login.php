<?php
require_once 'databaseConnection.php';
session_start();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];
    $password = $_POST['password'];
    $remember = isset($_POST['remember_me']); // true if checkbox is checked

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo "Invalid email format.";
        exit;
    }

    $mysqli = db_connect();
    if ($mysqli) {
        $stmt = $mysqli->prepare("SELECT userPassword FROM arthavidhiLoginData WHERE userEmail = ?");
        if ($stmt) {
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $stmt->store_result();

            if ($stmt->num_rows > 0) {
                $stmt->bind_result($hashed_password);
                $stmt->fetch();

                if (password_verify($password, $hashed_password)) {

                    // Session login
                    $_SESSION['userEmail'] = $email;

                    // Remember Me feature
                    if ($remember) {
                        $token = bin2hex(random_bytes(16)); // random token
                        setcookie('rememberme', $token, time() + (30*24*60*60), "/", "", true, true); // 30 days, secure & httponly

                        // Store token in DB (create a new column 'remember_token')
                        $stmt2 = $mysqli->prepare("UPDATE arthavidhiLoginData SET rememberToken=? WHERE userEmail=?");
                        $stmt2->bind_param("ss", $token, $email);
                        $stmt2->execute();
                        $stmt2->close();
                    }

                    header("Location: ../adminDash.php");
                    exit();

                } else {
                    echo "Invalid password.";
                }
            } else {
                echo "No user found with that email address.";
            }
            $stmt->close();
        } else {
            echo "Error preparing statement: " . $mysqli->error;
        }
        db_close($mysqli);
    } else {
        echo "Database connection failed.";
    }
}
?>
