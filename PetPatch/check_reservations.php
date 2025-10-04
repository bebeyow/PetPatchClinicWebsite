<?php
session_start();
include "connect.php";

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$userId = intval($_SESSION['user_id']);
$email = '';

// Get user email
$userQuery = $connect->prepare("SELECT email FROM user WHERE user_id = ?");
$userQuery->bind_param("i", $userId);
$userQuery->execute();
$userResult = $userQuery->get_result();

if ($userResult && $userResult->num_rows > 0) {
    $user = $userResult->fetch_assoc();
    $email = $user['email'];
} else {
    echo json_encode(['success' => false, 'message' => 'User not found']);
    exit;
}

// Count completed reservations
$completedQuery = $connect->prepare("SELECT COUNT(*) as count FROM reservations 
                                    WHERE email = ? AND status = 'Completed'");
$completedQuery->bind_param("s", $email);
$completedQuery->execute();
$completedResult = $completedQuery->get_result();
$completedCount = 0;

if ($completedResult && $completedResult->num_rows > 0) {
    $row = $completedResult->fetch_assoc();
    $completedCount = intval($row['count']);
}

echo json_encode([
    'success' => true,
    'completedCount' => $completedCount
]);
