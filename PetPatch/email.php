<?php
function sendApprovalEmail($email, $clientName, $reservationDetails) {
    $to = $email;
    $subject = "Your Reservation Has Been Approved - Pet Patch Clinic";
    
    $message = "
    <html>
    <head>
        <title>Reservation Approved</title>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background-color: #6f325d; color: white; padding: 20px; text-align: center; }
            .content { padding: 20px; }
            .button { 
                background-color: #6f325d; 
                color: white; 
                padding: 10px 20px; 
                text-decoration: none; 
                border-radius: 5px; 
                display: inline-block;
                margin: 20px 0;
            }
            .footer { margin-top: 20px; font-size: 12px; color: #777; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h2>Reservation Approved</h2>
            </div>
            <div class='content'>
                <p>Dear $clientName,</p>
                <p>We're pleased to inform you that your reservation at Pet Patch Clinic has been approved!</p>
                
                <h3>Reservation Details:</h3>
                <p><strong>Service:</strong> {$reservationDetails['service']}</p>
                <p><strong>Date:</strong> {$reservationDetails['date']}</p>
                <p><strong>Time:</strong> {$reservationDetails['time']}</p>
                <p><strong>Pet Name:</strong> {$reservationDetails['pet_name']}</p>
                
                <p>Please log in to your account to view the complete details of your reservation:</p>
                <a href='http://yourwebsite.com/login.php' class='button'>Login to View Reservation</a>
                
                <p>If you have any questions or need to make changes, please contact us at support@petpatchclinic.com or call (123) 456-7890.</p>
                
                <p>Thank you for choosing Pet Patch Clinic!</p>
            </div>
            <div class='footer'>
                <p>This is an automated message. Please do not reply directly to this email.</p>
            </div>
        </div>
    </body>
    </html>
    ";
    
    // Always set content-type when sending HTML email
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: Pet Patch Clinic <no-reply@petpatchclinic.com>" . "\r\n";
    
    // Send the email
    return mail($to, $subject, $message, $headers);
}
?>