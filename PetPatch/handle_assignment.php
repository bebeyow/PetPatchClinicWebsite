<?php
include "connect.php";
session_start();

if (!isset($_SESSION['session_username'])) {
    die(json_encode(['success' => false, 'message' => 'Unauthorized']));
}

$reservationId = intval($_POST['reservation_id']);
$teamMemberId = intval($_POST['team_member_id']);
$action = $_POST['action'] ?? 'assign';

// Verify reservation exists
$reservation = mysqli_query($connect, "SELECT appointment_date, appointment_time FROM reservations WHERE id = $reservationId");
if (!$reservation || mysqli_num_rows($reservation) === 0) {
    die(json_encode(['success' => false, 'message' => 'Reservation not found']));
}

$reservationData = mysqli_fetch_assoc($reservation);
$assignmentDate = $reservationData['appointment_date'] . ' ' . 
                ($reservationData['appointment_time'] === 'morning' ? '09:00:00' : '13:00:00');

// Handle assignment
if ($action === 'assign') {
    // Check if already assigned
    $existing = mysqli_query($connect, "SELECT id FROM team_assignments WHERE reservation_id = $reservationId");
    if (mysqli_num_rows($existing) > 0) {
        die(json_encode(['success' => false, 'message' => 'Reservation already assigned']));
    }

    // Check team member availability
    $conflict = mysqli_query($connect, 
        "SELECT id FROM team_assignments 
         WHERE team_member_id = $teamMemberId 
         AND assignment_date = '$assignmentDate'
         AND status != 'cancelled'");
    
    if (mysqli_num_rows($conflict) > 0) {
        die(json_encode(['success' => false, 'message' => 'Team member already booked at this time']));
    }

    // Create assignment
    $query = "INSERT INTO team_assignments (reservation_id, team_member_id, assignment_date, status)
              VALUES ($reservationId, $teamMemberId, '$assignmentDate', 'assigned')";
} 
// Handle reassignment
else {
    // Remove existing assignment
    mysqli_query($connect, "DELETE FROM team_assignments WHERE reservation_id = $reservationId");

    // Check team member availability
    $conflict = mysqli_query($connect, 
        "SELECT id FROM team_assignments 
         WHERE team_member_id = $teamMemberId 
         AND assignment_date = '$assignmentDate'
         AND status != 'cancelled'");
    
    if (mysqli_num_rows($conflict) > 0) {
        die(json_encode(['success' => false, 'message' => 'Team member already booked at this time']));
    }

    // Create new assignment
    $query = "INSERT INTO team_assignments (reservation_id, team_member_id, assignment_date, status)
              VALUES ($reservationId, $teamMemberId, '$assignmentDate', 'assigned')";
}

if (mysqli_query($connect, $query)) {
    echo json_encode(['success' => true, 'message' => 'Assignment updated successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Database error: '.mysqli_error($connect)]);
}
?>