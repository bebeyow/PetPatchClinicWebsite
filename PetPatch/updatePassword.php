<?php 
include "connect.php";

if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mail = $_POsT['email'];
    $password = $_POST['password'];
    $hashed = password_hash($password, PASSWORD_DEFAULT);

    $mail = mysqli_real_escape_string($connect, $email);
    $hashed = mysqli_real_escape_string($connect, $hashed);

    $query = "UPDATE users SET password = '$hashed' WHERE email = '$mail'";
    $result = mysqli_query($connect, $query);

    if($result) {
        echo "Password has been updated! <a href='form.php'>Go to Login</a>";
    } else {
        echo "Error updating password.";
    }
}
?>