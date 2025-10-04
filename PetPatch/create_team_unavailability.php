<?php
include "connect.php";

// Create team_unavailability table
$createTable = "CREATE TABLE IF NOT EXISTS `team_unavailability` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `team_member_id` int(11) NOT NULL,
    `unavailable_date` date NOT NULL,
    `reason` varchar(255) DEFAULT NULL,
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `team_member_id` (`team_member_id`),
    KEY `unavailable_date` (`unavailable_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";

if (mysqli_query($connect, $createTable)) {
    echo "<p>Successfully created team_unavailability table.</p>";
} else {
    echo "<p>Error creating team_unavailability table: " . mysqli_error($connect) . "</p>";
}

// Add some sample unavailability data
$today = date('Y-m-d');
$tomorrow = date('Y-m-d', strtotime('+1 day'));
$dayAfterTomorrow = date('Y-m-d', strtotime('+2 day'));

// Get team members
$teamQuery = "SELECT id FROM team_members WHERE status = 'active'";
$teamResult = mysqli_query($connect, $teamQuery);

if ($teamResult && mysqli_num_rows($teamResult) > 0) {
    // Make the first team member unavailable today
    $row = mysqli_fetch_assoc($teamResult);
    $teamMemberId = $row['id'];
    
    // Check if already marked as unavailable
    $checkQuery = "SELECT id FROM team_unavailability 
                  WHERE team_member_id = $teamMemberId 
                  AND unavailable_date = '$today'";
    $checkResult = mysqli_query($connect, $checkQuery);
    
    if (mysqli_num_rows($checkResult) == 0) {
        $insertQuery = "INSERT INTO team_unavailability 
                       (team_member_id, unavailable_date, reason) 
                       VALUES 
                       ($teamMemberId, '$today', 'Personal leave')";
        
        if (mysqli_query($connect, $insertQuery)) {
            echo "<p>Marked team member #$teamMemberId as unavailable on $today.</p>";
        } else {
            echo "<p>Error marking team member as unavailable: " . mysqli_error($connect) . "</p>";
        }
    } else {
        echo "<p>Team member #$teamMemberId is already marked as unavailable on $today.</p>";
    }
    
    // If we have more team members, make another one unavailable tomorrow
    if (mysqli_num_rows($teamResult) > 1) {
        $row = mysqli_fetch_assoc($teamResult);
        $teamMemberId = $row['id'];
        
        // Check if already marked as unavailable
        $checkQuery = "SELECT id FROM team_unavailability 
                      WHERE team_member_id = $teamMemberId 
                      AND unavailable_date = '$tomorrow'";
        $checkResult = mysqli_query($connect, $checkQuery);
        
        if (mysqli_num_rows($checkResult) == 0) {
            $insertQuery = "INSERT INTO team_unavailability 
                           (team_member_id, unavailable_date, reason) 
                           VALUES 
                           ($teamMemberId, '$tomorrow', 'Training')";
            
            if (mysqli_query($connect, $insertQuery)) {
                echo "<p>Marked team member #$teamMemberId as unavailable on $tomorrow.</p>";
            } else {
                echo "<p>Error marking team member as unavailable: " . mysqli_error($connect) . "</p>";
            }
        } else {
            echo "<p>Team member #$teamMemberId is already marked as unavailable on $tomorrow.</p>";
        }
    }
}

echo "<p>Setup completed.</p>";
?>
