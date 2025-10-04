<?php 
include "connect.php";

$response = ['success' => false, 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'];
    $mail = $_POST['email'];
    $pass = password_hash($_POST['password'], PASSWORD_DEFAULT);

    $stmt = $connect->prepare("SELECT * FROM user WHERE username = ? OR email = ?");
    if(!$stmt) {
        $response['message'] = "Database error";
    } else {
        $stmt->bind_param("ss", $username, $mail);
        $stmt->execute();
        $result = $stmt->get_result();

        if($result->num_rows > 0) {
            $response['message'] = "Username or email already taken.";
        } else {
            $stmt = $connect->prepare("INSERT INTO user (username, email, password) VALUES (?, ?, ?)");
            if(!$stmt) {
                $response['message'] = "Database error";
            } else {
                $stmt->bind_param("sss", $username, $mail, $pass);
                if($stmt->execute()) {
                    $response['success'] = true;
                    $response['message'] = "Registration successful!";
                } else {
                    $response['message'] = "Signup failed: " . $stmt->error;
                }
            }
        }
    }
}

header('Content-Type: application/json');
echo json_encode($response);
?>