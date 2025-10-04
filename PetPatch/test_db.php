<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Create a log file for debugging
$logFile = __DIR__ . '/db_test.log';
file_put_contents($logFile, "--- Database Test: " . date('Y-m-d H:i:s') . " ---\n", FILE_APPEND);

// Include database connection
include "connect.php";

// Log connection status
file_put_contents($logFile, "Database connection: " . ($connect ? "Success" : "Failed") . "\n", FILE_APPEND);

// Check if the reservations table exists and its structure
$tableQuery = "SHOW TABLES LIKE 'reservations'";
$tableResult = mysqli_query($connect, $tableQuery);

if (!$tableResult) {
    file_put_contents($logFile, "Error checking tables: " . mysqli_error($connect) . "\n", FILE_APPEND);
    die("Error checking tables: " . mysqli_error($connect));
}

if (mysqli_num_rows($tableResult) == 0) {
    file_put_contents($logFile, "The 'reservations' table does not exist!\n", FILE_APPEND);
    die("The 'reservations' table does not exist!");
}

file_put_contents($logFile, "The 'reservations' table exists.\n", FILE_APPEND);

// Check the structure of the reservations table
$columnsQuery = "SHOW COLUMNS FROM reservations";
$columnsResult = mysqli_query($connect, $columnsQuery);

if (!$columnsResult) {
    file_put_contents($logFile, "Error checking columns: " . mysqli_error($connect) . "\n", FILE_APPEND);
    die("Error checking columns: " . mysqli_error($connect));
}

echo "<h2>Reservations Table Structure</h2>";
echo "<table border='1'>";
echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";

$columns = [];
while ($column = mysqli_fetch_assoc($columnsResult)) {
    echo "<tr>";
    echo "<td>" . $column['Field'] . "</td>";
    echo "<td>" . $column['Type'] . "</td>";
    echo "<td>" . $column['Null'] . "</td>";
    echo "<td>" . $column['Key'] . "</td>";
    echo "<td>" . $column['Default'] . "</td>";
    echo "<td>" . $column['Extra'] . "</td>";
    echo "</tr>";
    
    $columns[] = $column['Field'];
    file_put_contents($logFile, "Column: {$column['Field']} - Type: {$column['Type']}\n", FILE_APPEND);
}
echo "</table>";

// Check if the team_members table exists
$teamTableQuery = "SHOW TABLES LIKE 'team_members'";
$teamTableResult = mysqli_query($connect, $teamTableQuery);

if (!$teamTableResult) {
    file_put_contents($logFile, "Error checking team_members table: " . mysqli_error($connect) . "\n", FILE_APPEND);
    die("Error checking team_members table: " . mysqli_error($connect));
}

if (mysqli_num_rows($teamTableResult) == 0) {
    file_put_contents($logFile, "The 'team_members' table does not exist!\n", FILE_APPEND);
    echo "<p>The 'team_members' table does not exist!</p>";
} else {
    file_put_contents($logFile, "The 'team_members' table exists.\n", FILE_APPEND);
    echo "<p>The 'team_members' table exists.</p>";
    
    // Check if there are any team members
    $teamCountQuery = "SELECT COUNT(*) as count FROM team_members";
    $teamCountResult = mysqli_query($connect, $teamCountQuery);
    
    if ($teamCountResult) {
        $teamCount = mysqli_fetch_assoc($teamCountResult)['count'];
        file_put_contents($logFile, "Number of team members: $teamCount\n", FILE_APPEND);
        echo "<p>Number of team members: $teamCount</p>";
    }
}

// Check if the team_assignments table exists
$assignmentsTableQuery = "SHOW TABLES LIKE 'team_assignments'";
$assignmentsTableResult = mysqli_query($connect, $assignmentsTableQuery);

if (!$assignmentsTableResult) {
    file_put_contents($logFile, "Error checking team_assignments table: " . mysqli_error($connect) . "\n", FILE_APPEND);
    die("Error checking team_assignments table: " . mysqli_error($connect));
}

if (mysqli_num_rows($assignmentsTableResult) == 0) {
    file_put_contents($logFile, "The 'team_assignments' table does not exist!\n", FILE_APPEND);
    echo "<p>The 'team_assignments' table does not exist!</p>";
} else {
    file_put_contents($logFile, "The 'team_assignments' table exists.\n", FILE_APPEND);
    echo "<p>The 'team_assignments' table exists.</p>";
    
    // Check the structure of the team_assignments table
    $assignmentsColumnsQuery = "SHOW COLUMNS FROM team_assignments";
    $assignmentsColumnsResult = mysqli_query($connect, $assignmentsColumnsQuery);
    
    if ($assignmentsColumnsResult) {
        echo "<h2>Team Assignments Table Structure</h2>";
        echo "<table border='1'>";
        echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
        
        while ($column = mysqli_fetch_assoc($assignmentsColumnsResult)) {
            echo "<tr>";
            echo "<td>" . $column['Field'] . "</td>";
            echo "<td>" . $column['Type'] . "</td>";
            echo "<td>" . $column['Null'] . "</td>";
            echo "<td>" . $column['Key'] . "</td>";
            echo "<td>" . $column['Default'] . "</td>";
            echo "<td>" . $column['Extra'] . "</td>";
            echo "</tr>";
            
            file_put_contents($logFile, "Assignment Column: {$column['Field']} - Type: {$column['Type']}\n", FILE_APPEND);
        }
        echo "</table>";
    }
}

file_put_contents($logFile, "--- End of Database Test ---\n\n", FILE_APPEND);
echo "<p>Test completed. Check the db_test.log file for details.</p>";
?>
