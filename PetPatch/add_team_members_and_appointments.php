<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include "connect.php";

// Create a log file for debugging
$logFile = __DIR__ . '/team_setup.log';
file_put_contents($logFile, "--- Team Setup: " . date('Y-m-d H:i:s') . " ---\n", FILE_APPEND);

// Function to log messages
function logMessage($message) {
    global $logFile;
    file_put_contents($logFile, $message . "\n", FILE_APPEND);
    echo $message . "<br>";
}

// Check if team_members table exists
$checkTeamTable = mysqli_query($connect, "SHOW TABLES LIKE 'team_members'");
if (mysqli_num_rows($checkTeamTable) == 0) {
    logMessage("Error: team_members table does not exist. Please run fix_database.php first.");
    exit;
}

// Add specialized team members
$teamMembers = [
    [
        'first_name' => 'Sarah',
        'last_name' => 'Johnson',
        'specialization' => 'grooming',
        'email' => 'sarah@petpatch.com',
        'phone' => '123-456-7891',
        'bio' => 'Expert in pet grooming with 5 years of experience.'
    ],
    [
        'first_name' => 'Michael',
        'last_name' => 'Chen',
        'specialization' => 'dental',
        'email' => 'michael@petpatch.com',
        'phone' => '123-456-7892',
        'bio' => 'Specialized in pet dental care with advanced training.'
    ],
    [
        'first_name' => 'Jessica',
        'last_name' => 'Martinez',
        'specialization' => 'vaccination',
        'email' => 'jessica@petpatch.com',
        'phone' => '123-456-7893',
        'bio' => 'Experienced in all types of pet vaccinations and preventive care.'
    ],
    [
        'first_name' => 'David',
        'last_name' => 'Wilson',
        'specialization' => 'surgery',
        'email' => 'david@petpatch.com',
        'phone' => '123-456-7894',
        'bio' => 'Specialized in pet surgery with over 10 years of experience.'
    ]
];

// Add team members if they don't already exist
foreach ($teamMembers as $member) {
    $checkMember = mysqli_query($connect, "SELECT id FROM team_members WHERE email = '{$member['email']}'");
    
    if (mysqli_num_rows($checkMember) == 0) {
        $insertMember = "INSERT INTO team_members 
            (first_name, last_name, specialization, email, phone, bio, status) 
            VALUES 
            ('{$member['first_name']}', '{$member['last_name']}', '{$member['specialization']}', 
             '{$member['email']}', '{$member['phone']}', '{$member['bio']}', 'active')";
        
        if (mysqli_query($connect, $insertMember)) {
            logMessage("Added team member: {$member['first_name']} {$member['last_name']} ({$member['specialization']})");
        } else {
            logMessage("Error adding team member: " . mysqli_error($connect));
        }
    } else {
        logMessage("Team member {$member['first_name']} {$member['last_name']} already exists.");
    }
}

// Get all team members
$teamQuery = mysqli_query($connect, "SELECT id, first_name, last_name, specialization FROM team_members");
$teamMembersData = [];

while ($row = mysqli_fetch_assoc($teamQuery)) {
    $teamMembersData[] = $row;
}

// Create some sample reservations and assignments for today and tomorrow
$today = date('Y-m-d');
$tomorrow = date('Y-m-d', strtotime('+1 day'));

// Sample pet data
$pets = [
    ['Rex', 'Dog', 'Mammals', 'German Shepherd'],
    ['Whiskers', 'Cat', 'Mammals', 'Siamese'],
    ['Tweety', 'Parakeet', 'Birds', 'Budgerigar'],
    ['Spike', 'Bearded Dragon', 'Reptiles', 'Pogona']
];

// Sample services
$services = [
    'Basic Grooming - Bath & Brush',
    'Dental Cleaning',
    'Vaccination Package',
    'Minor Surgery Consultation'
];

// Sample times
$times = [
    '09:00:00', // Morning
    '10:30:00', // Morning
    '13:00:00', // Afternoon
    '14:30:00'  // Afternoon
];

// Create sample reservations and assignments
$createdCount = 0;

foreach ($teamMembersData as $index => $member) {
    // Create 2 appointments for each team member (one for today, one for tomorrow)
    for ($day = 0; $day < 2; $day++) {
        $date = ($day == 0) ? $today : $tomorrow;
        $timeIndex = $index % count($times);
        $time = $times[$timeIndex];
        $petIndex = ($index + $day) % count($pets);
        $serviceIndex = $index % count($services);
        
        // Create a reservation
        $fname = "Client" . ($index + 1) . ($day + 1);
        $lname = "Sample";
        $email = strtolower($fname) . "@example.com";
        $phone = "555-123-45" . sprintf("%02d", $index * 10 + $day);
        $petName = $pets[$petIndex][0];
        $petType = $pets[$petIndex][1];
        $petGroup = $pets[$petIndex][2];
        $petBreed = $pets[$petIndex][3];
        $service = $services[$serviceIndex];
        $status = "Confirmed";
        
        // Check if this reservation already exists
        $checkReservation = mysqli_query($connect, 
            "SELECT id FROM reservations 
             WHERE email = '$email' AND appointment_date = '$date' AND appointment_time = '$time'");
        
        if (mysqli_num_rows($checkReservation) == 0) {
            $insertReservation = "INSERT INTO reservations 
                (fname, lname, email, phone, pet_group, pet_type, pet_name, pet_breed, 
                 service, appointment_date, appointment_time, status, team_member_id) 
                VALUES 
                ('$fname', '$lname', '$email', '$phone', '$petGroup', '$petType', '$petName', '$petBreed', 
                 '$service', '$date', '$time', '$status', {$member['id']})";
            
            if (mysqli_query($connect, $insertReservation)) {
                $reservationId = mysqli_insert_id($connect);
                logMessage("Created reservation #$reservationId for {$member['first_name']} {$member['last_name']} on $date at $time");
                
                // Create team assignment
                $assignmentDate = $date . ' ' . $time;
                $insertAssignment = "INSERT INTO team_assignments 
                    (team_member_id, reservation_id, assignment_date, status) 
                    VALUES 
                    ({$member['id']}, $reservationId, '$assignmentDate', 'assigned')";
                
                if (mysqli_query($connect, $insertAssignment)) {
                    logMessage("Created team assignment for reservation #$reservationId");
                    $createdCount++;
                } else {
                    logMessage("Error creating team assignment: " . mysqli_error($connect));
                }
            } else {
                logMessage("Error creating reservation: " . mysqli_error($connect));
            }
        } else {
            logMessage("Reservation already exists for {$member['first_name']} {$member['last_name']} on $date at $time");
        }
    }
}

logMessage("Created $createdCount new reservations with team assignments.");
logMessage("Team members and appointments setup completed.");

// Display current team schedule
echo "<h2>Current Team Schedule</h2>";
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>Team Member</th><th>Specialization</th><th>Date</th><th>Time</th><th>Service</th><th>Client</th></tr>";

$scheduleQuery = mysqli_query($connect, 
    "SELECT tm.first_name, tm.last_name, tm.specialization, 
            r.appointment_date, r.appointment_time, r.service, r.fname, r.lname
     FROM team_assignments ta
     JOIN team_members tm ON ta.team_member_id = tm.id
     JOIN reservations r ON ta.reservation_id = r.id
     ORDER BY r.appointment_date, r.appointment_time, tm.first_name");

if ($scheduleQuery) {
    while ($row = mysqli_fetch_assoc($scheduleQuery)) {
        echo "<tr>";
        echo "<td>{$row['first_name']} {$row['last_name']}</td>";
        echo "<td>{$row['specialization']}</td>";
        echo "<td>{$row['appointment_date']}</td>";
        echo "<td>" . date('h:i A', strtotime($row['appointment_time'])) . "</td>";
        echo "<td>{$row['service']}</td>";
        echo "<td>{$row['fname']} {$row['lname']}</td>";
        echo "</tr>";
    }
} else {
    echo "<tr><td colspan='6'>Error retrieving schedule: " . mysqli_error($connect) . "</td></tr>";
}

echo "</table>";
?>
