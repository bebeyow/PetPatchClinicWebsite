<?php
include 'connect.php'; // Your DB connection

function sendEmail($to, $newPassword) {
    $subject = "Your New Password";
    $message = "Your new password is: $newPassword";
    $headers = "From: no-reply@yourdomain.com\r\n";

    return mail($to, $subject, $message, $headers);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'];

    $stmt = $connect->prepare("SELECT * FROM user WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows === 0) {
        echo "Email not found.";
        exit;
    }

    $newPass = bin2hex(random_bytes(4)); // 8-char
    $hashed = password_hash($newPass, PASSWORD_DEFAULT);

    $update = $connect->prepare("UPDATE user SET password = ? WHERE email = ?");
    $update->bind_param("ss", $hashed, $email);
    $update->execute();

    if (sendEmail($email, $newPass)) {
        echo "A new password has been sent to your email.";
    } else {
        echo "Failed to send email.";
    }
}
?>