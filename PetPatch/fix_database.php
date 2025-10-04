<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include "connect.php";

// Check if team_assignments table exists
$checkTable = mysqli_query($connect, "SHOW TABLES LIKE 'team_assignments'");
if (mysqli_num_rows($checkTable) == 0) {
    // Create team_assignments table
    $createTable = "CREATE TABLE `team_assignments` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `team_member_id` int(11) NOT NULL,
        `reservation_id` int(11) NOT NULL,
        `assignment_date` datetime NOT NULL,
        `status` enum('assigned','completed','cancelled') NOT NULL DEFAULT 'assigned',
        `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `team_member_id` (`team_member_id`),
        KEY `reservation_id` (`reservation_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
    
    if (mysqli_query($connect, $createTable)) {
        echo "<p>Successfully created team_assignments table.</p>";
    } else {
        echo "<p>Error creating team_assignments table: " . mysqli_error($connect) . "</p>";
    }
} else {
    echo "<p>team_assignments table already exists.</p>";
}

// Check if reservations table has the team_member_id column
$checkColumn = mysqli_query($connect, "SHOW COLUMNS FROM `reservations` LIKE 'team_member_id'");
if (mysqli_num_rows($checkColumn) == 0) {
    // Add team_member_id column to reservations table
    $addColumn = "ALTER TABLE `reservations` ADD COLUMN `team_member_id` int(11) NULL AFTER `status`";
    
    if (mysqli_query($connect, $addColumn)) {
        echo "<p>Successfully added team_member_id column to reservations table.</p>";
    } else {
        echo "<p>Error adding team_member_id column: " . mysqli_error($connect) . "</p>";
    }
} else {
    echo "<p>team_member_id column already exists in reservations table.</p>";
}

// Check if reservations table has the service column
$checkServiceColumn = mysqli_query($connect, "SHOW COLUMNS FROM `reservations` LIKE 'service'");
if (mysqli_num_rows($checkServiceColumn) == 0) {
    // Add service column to reservations table
    $addServiceColumn = "ALTER TABLE `reservations` ADD COLUMN `service` varchar(255) NOT NULL AFTER `pet_breed`";
    
    if (mysqli_query($connect, $addServiceColumn)) {
        echo "<p>Successfully added service column to reservations table.</p>";
    } else {
        echo "<p>Error adding service column: " . mysqli_error($connect) . "</p>";
    }
} else {
    echo "<p>service column already exists in reservations table.</p>";
}

// Check if team_members table exists
$checkTeamTable = mysqli_query($connect, "SHOW TABLES LIKE 'team_members'");
if (mysqli_num_rows($checkTeamTable) == 0) {
    // Create team_members table
    $createTeamTable = "CREATE TABLE `team_members` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `first_name` varchar(100) NOT NULL,
        `last_name` varchar(100) NOT NULL,
        `specialization` varchar(100) NOT NULL,
        `email` varchar(255) NOT NULL,
        `phone` varchar(20) NOT NULL,
        `bio` text,
        `image` varchar(255) DEFAULT NULL,
        `status` enum('active','inactive') NOT NULL DEFAULT 'active',
        `join_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
    
    if (mysqli_query($connect, $createTeamTable)) {
        echo "<p>Successfully created team_members table.</p>";
        
        // Insert a default team member
        $insertTeamMember = "INSERT INTO `team_members` 
            (`first_name`, `last_name`, `specialization`, `email`, `phone`, `bio`, `status`) 
            VALUES 
            ('John', 'Doe', 'general', 'john@example.com', '123-456-7890', 'General veterinarian', 'active')";
        
        if (mysqli_query($connect, $insertTeamMember)) {
            echo "<p>Added a default team member.</p>";
        } else {
            echo "<p>Error adding default team member: " . mysqli_error($connect) . "</p>";
        }
    } else {
        echo "<p>Error creating team_members table: " . mysqli_error($connect) . "</p>";
    }
} else {
    echo "<p>team_members table already exists.</p>";
    
    // Check if there are any team members
    $teamCount = mysqli_query($connect, "SELECT COUNT(*) as count FROM team_members");
    $count = mysqli_fetch_assoc($teamCount)['count'];
    
    if ($count == 0) {
        // Insert a default team member
        $insertTeamMember = "INSERT INTO `team_members` 
            (`first_name`, `last_name`, `specialization`, `email`, `phone`, `bio`, `status`) 
            VALUES 
            ('John', 'Doe', 'general', 'john@example.com', '123-456-7890', 'General veterinarian', 'active')";
        
        if (mysqli_query($connect, $insertTeamMember)) {
            echo "<p>Added a default team member.</p>";
        } else {
            echo "<p>Error adding default team member: " . mysqli_error($connect) . "</p>";
        }
    } else {
        echo "<p>There are already $count team members in the database.</p>";
    }
}

echo "<p>Database structure check and fixes completed.</p>";
?>
