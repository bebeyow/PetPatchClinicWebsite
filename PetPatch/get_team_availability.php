<?php
include "connect.php";

header('Content-Type: application/json');

// Get parameters
$date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$service = isset($_GET['service']) ? $_GET['service'] : '';

// Initialize response
$response = [
    'success' => true,
    'date' => $date,
    'service' => $service,
    'team_members' => []
];

// Determine specialization based on service
$specialization = '';
if (!empty($service)) {
    $services_keywords = [
        'grooming' => ['groom', 'bath', 'clip'],
        'surgery' => ['surgery', 'operation'],
        'dental' => ['dental', 'teeth', 'tooth'],
        'vaccination' => ['vaccine', 'vaccination', 'shot']
    ];

    foreach ($services_keywords as $key => $keywords) {
        foreach ($keywords as $word) {
            if (stripos($service, $word) !== false) {
                $specialization = $key;
                break 2;
            }
        }
    }

    // If no specialization was found, default to general
    if (empty($specialization)) {
        $specialization = 'general';
    }
}

// Get all team members who are not marked as unavailable for the selected date
$teamQuery = "SELECT tm.id, tm.first_name, tm.last_name, tm.specialization
             FROM team_members tm
             LEFT JOIN team_unavailability tu ON tm.id = tu.team_member_id AND tu.unavailable_date = '$date'
             WHERE tm.status = 'active' AND tu.id IS NULL";

// If we have a specialization, prioritize team members with that specialization
if (!empty($specialization)) {
    $teamQuery .= " ORDER BY CASE WHEN tm.specialization LIKE '%$specialization%' THEN 0 ELSE 1 END, tm.first_name";
} else {
    $teamQuery .= " ORDER BY tm.specialization, tm.first_name";
}

$teamResult = mysqli_query($connect, $teamQuery);

if (!$teamResult) {
    $response['success'] = false;
    $response['message'] = "Error fetching team members: " . mysqli_error($connect);
    echo json_encode($response);
    exit;
}

// Also get unavailable team members for informational purposes
$unavailableTeamQuery = "SELECT tm.id, tm.first_name, tm.last_name, tm.specialization, tu.reason
                        FROM team_members tm
                        JOIN team_unavailability tu ON tm.id = tu.team_member_id
                        WHERE tm.status = 'active' AND tu.unavailable_date = '$date'";
$unavailableTeamResult = mysqli_query($connect, $unavailableTeamQuery);

// Store unavailable team members
$unavailableTeamMembers = [];
if ($unavailableTeamResult) {
    while ($row = mysqli_fetch_assoc($unavailableTeamResult)) {
        $unavailableTeamMembers[] = [
            'id' => $row['id'],
            'name' => $row['first_name'] . ' ' . $row['last_name'],
            'specialization' => ucfirst($row['specialization']),
            'reason' => $row['reason']
        ];
    }
}

// Add unavailable team members to the response
$response['unavailable_team_members'] = $unavailableTeamMembers;

// Get all appointments for the selected date
$appointmentsQuery = "SELECT ta.team_member_id, r.appointment_time
                     FROM team_assignments ta
                     JOIN reservations r ON ta.reservation_id = r.id
                     WHERE DATE(ta.assignment_date) = '$date'";
$appointmentsResult = mysqli_query($connect, $appointmentsQuery);

// Store appointments in an array
$appointments = [];
if ($appointmentsResult) {
    while ($row = mysqli_fetch_assoc($appointmentsResult)) {
        $teamMemberId = $row['team_member_id'];

        if (!isset($appointments[$teamMemberId])) {
            $appointments[$teamMemberId] = [];
        }

        $appointments[$teamMemberId][] = $row['appointment_time'];
    }
}

// Check availability for morning and afternoon
$morningStart = '09:00:00';
$morningEnd = '12:00:00';
$afternoonStart = '13:00:00';
$afternoonEnd = '17:00:00';

// Process team members
while ($member = mysqli_fetch_assoc($teamResult)) {
    $teamMemberId = $member['id'];
    $memberName = $member['first_name'] . ' ' . $member['last_name'];
    $memberSpecialization = ucfirst($member['specialization']);

    // Check if this member has appointments
    $hasAppointments = isset($appointments[$teamMemberId]) && !empty($appointments[$teamMemberId]);

    // Check morning availability
    $morningAvailable = true;
    $afternoonAvailable = true;

    if ($hasAppointments) {
        foreach ($appointments[$teamMemberId] as $appointmentTime) {
            $time = strtotime($appointmentTime);
            $morningStartTime = strtotime($date . ' ' . $morningStart);
            $morningEndTime = strtotime($date . ' ' . $morningEnd);
            $afternoonStartTime = strtotime($date . ' ' . $afternoonStart);
            $afternoonEndTime = strtotime($date . ' ' . $afternoonEnd);

            // Check if appointment is in morning
            if ($time >= $morningStartTime && $time <= $morningEndTime) {
                $morningAvailable = false;
            }

            // Check if appointment is in afternoon
            if ($time >= $afternoonStartTime && $time <= $afternoonEndTime) {
                $afternoonAvailable = false;
            }
        }
    }

    // Add to response
    $response['team_members'][] = [
        'id' => $teamMemberId,
        'name' => $memberName,
        'specialization' => $memberSpecialization,
        'morning_available' => $morningAvailable,
        'afternoon_available' => $afternoonAvailable,
        'available' => $morningAvailable || $afternoonAvailable,
        'is_specialist' => stripos($member['specialization'], $specialization) !== false
    ];
}

// Sort team members - specialists first, then by availability
usort($response['team_members'], function($a, $b) {
    // First sort by specialist status
    if ($a['is_specialist'] && !$b['is_specialist']) return -1;
    if (!$a['is_specialist'] && $b['is_specialist']) return 1;

    // Then sort by availability
    if ($a['available'] && !$b['available']) return -1;
    if (!$a['available'] && $b['available']) return 1;

    // Finally sort by name
    return strcmp($a['name'], $b['name']);
});

echo json_encode($response);
?>
