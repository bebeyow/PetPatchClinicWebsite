<?php 
include "connect.php";

if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mail = $_POST['email'];
    $mail = mysqli_real_escape_string($connct, $email);

    $query = "SELECT * FROM users WHERE email = '$mail'";
    $result = mysqli_query($connect, $query);

    if(mysqli_num_rows($result) > 0) {
        echo "<form action='updatePassword.php' method='POST'>
                <h2>Reset Password for $mail</h2>
                <input type='hidden' name='email' value='$email'>
                <label>New Password: </label><br>
                <input type='password' name='password' required><br><br>
                <input type='submit' value='Reset Password'>
            </form>";
    } else {
        echo "Email not found. <a href='forgotPassword.php'>Try Again</a>";
    }
}
?>