<?php
include "connect.php";

// Get date parameter or use today
$date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$prevDate = date('Y-m-d', strtotime($date . ' -1 day'));
$nextDate = date('Y-m-d', strtotime($date . ' +1 day'));

// Get all team members
$teamQuery = "SELECT id, first_name, last_name, specialization FROM team_members WHERE status = 'active' ORDER BY specialization, first_name";
$teamResult = mysqli_query($connect, $teamQuery);

// Get unavailable team members for the selected date
$unavailableQuery = "SELECT tm.id, tm.first_name, tm.last_name, tm.specialization, tu.reason
                    FROM team_members tm
                    JOIN team_unavailability tu ON tm.id = tu.team_member_id
                    WHERE tu.unavailable_date = '$date'";
$unavailableResult = mysqli_query($connect, $unavailableQuery);

// Store unavailable team members in an array
$unavailableTeamMembers = [];
if ($unavailableResult) {
    while ($row = mysqli_fetch_assoc($unavailableResult)) {
        $unavailableTeamMembers[$row['id']] = $row;
    }
}

// Time slots for the schedule
$timeSlots = [
    '09:00:00' => '9:00 AM',
    '10:00:00' => '10:00 AM',
    '11:00:00' => '11:00 AM',
    '12:00:00' => '12:00 PM',
    '13:00:00' => '1:00 PM',
    '14:00:00' => '2:00 PM',
    '15:00:00' => '3:00 PM',
    '16:00:00' => '4:00 PM',
    '17:00:00' => '5:00 PM'
];

// Get all appointments for the selected date
$appointmentsQuery = "SELECT ta.team_member_id, r.appointment_time, r.service, r.fname, r.lname, r.pet_name
                     FROM team_assignments ta
                     JOIN reservations r ON ta.reservation_id = r.id
                     WHERE DATE(ta.assignment_date) = '$date'
                     ORDER BY ta.assignment_date";
$appointmentsResult = mysqli_query($connect, $appointmentsQuery);

// Store appointments in an array
$appointments = [];
if ($appointmentsResult) {
    while ($row = mysqli_fetch_assoc($appointmentsResult)) {
        $time = $row['appointment_time'];
        $teamMemberId = $row['team_member_id'];

        // Round to the nearest hour for display purposes
        $hour = date('H:00:00', strtotime($time));

        if (!isset($appointments[$teamMemberId])) {
            $appointments[$teamMemberId] = [];
        }

        $appointments[$teamMemberId][$hour] = [
            'service' => $row['service'],
            'client' => $row['fname'] . ' ' . $row['lname'],
            'pet' => $row['pet_name']
        ];
    }
}

// HTML output
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Team Schedule - <?php echo date('F j, Y', strtotime($date)); ?></title>
    <style>
        body {
            font-family: 'Arial', sans-serif;
            line-height: 1.6;
            margin: 0;
            padding: 20px;
            background-color: #f8f0ff;
        }
        h1 {
            color: #6f325d;
            text-align: center;
            margin-bottom: 20px;
        }
        .date-nav {
            display: flex;
            justify-content: center;
            margin-bottom: 20px;
        }
        .date-nav a {
            display: inline-block;
            padding: 8px 16px;
            background-color: #ab52cd;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            margin: 0 10px;
        }
        .date-nav a:hover {
            background-color: #ee6cb9;
        }
        .date-display {
            font-size: 18px;
            font-weight: bold;
            padding: 8px 16px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            background-color: white;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        th, td {
            border: 1px solid #ddd;
            padding: 12px;
            text-align: center;
        }
        th {
            background-color: #ab52cd;
            color: white;
        }
        tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        .time-slot {
            font-weight: bold;
            background-color: #f0e6f5;
        }
        .appointment {
            background-color: #ffebf5;
            color: #333;
            border-radius: 4px;
            padding: 8px;
        }
        .appointment-details {
            font-size: 12px;
            margin-top: 5px;
        }
        .available {
            background-color: #e6ffe6;
            color: #006600;
        }
        .unavailable {
            background-color: #ffe6e6;
            color: #990000;
            font-style: italic;
        }
        .specialization {
            display: inline-block;
            padding: 3px 6px;
            border-radius: 3px;
            font-size: 12px;
            margin-left: 5px;
        }
        .grooming { background-color: #ffcccc; }
        .dental { background-color: #ccffcc; }
        .vaccination { background-color: #ccccff; }
        .surgery { background-color: #ffffcc; }
        .general { background-color: #e6e6e6; }

        .manage-link {
            display: inline-block;
            margin-top: 20px;
            padding: 10px 20px;
            background-color: #ab52cd;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            font-weight: 500;
        }

        .manage-link:hover {
            background-color: #ee6cb9;
        }
    </style>
</head>
<body>
    <h1>Team Schedule</h1>

    <div class="date-nav">
        <a href="?date=<?php echo $prevDate; ?>">&laquo; Previous Day</a>
        <span class="date-display"><?php echo date('F j, Y', strtotime($date)); ?></span>
        <a href="?date=<?php echo $nextDate; ?>">Next Day &raquo;</a>
    </div>

    <table>
        <tr>
            <th>Time</th>
            <?php
            // Reset the team result pointer
            mysqli_data_seek($teamResult, 0);
            while ($member = mysqli_fetch_assoc($teamResult)) {
                $specialization = $member['specialization'];
                echo '<th>' . $member['first_name'] . ' ' . $member['last_name'] .
                     ' <span class="specialization ' . $specialization . '">' . ucfirst($specialization) . '</span></th>';
            }
            ?>
        </tr>

        <?php foreach ($timeSlots as $timeSlot => $displayTime) : ?>
        <tr>
            <td class="time-slot"><?php echo $displayTime; ?></td>
            <?php
            // Reset the team result pointer
            mysqli_data_seek($teamResult, 0);
            while ($member = mysqli_fetch_assoc($teamResult)) {
                $teamMemberId = $member['id'];

                // Check if team member is unavailable for the entire day
                if (isset($unavailableTeamMembers[$teamMemberId])) {
                    $reason = $unavailableTeamMembers[$teamMemberId]['reason'];
                    echo '<td class="unavailable" rowspan="1">';
                    echo 'Unavailable';
                    if ($reason) {
                        echo '<div class="appointment-details">' . htmlspecialchars($reason) . '</div>';
                    }
                    echo '</td>';
                }
                // Check if team member has an appointment at this time
                else if (isset($appointments[$teamMemberId][$timeSlot])) {
                    $appt = $appointments[$teamMemberId][$timeSlot];
                    echo '<td class="appointment">';
                    echo '<strong>' . htmlspecialchars($appt['service']) . '</strong>';
                    echo '<div class="appointment-details">';
                    echo 'Client: ' . htmlspecialchars($appt['client']) . '<br>';
                    echo 'Pet: ' . htmlspecialchars($appt['pet']);
                    echo '</div>';
                    echo '</td>';
                } else {
                    echo '<td class="available">Available</td>';
                }
            }
            ?>
        </tr>
        <?php endforeach; ?>
    </table>

    <div style="display: flex; justify-content: space-between; margin-top: 20px;">
        <div>
            <a href="admin.php" class="back-link" style="margin-right: 15px;"><i class="fas fa-arrow-left"></i> Back to Admin Panel</a>
            <a href="reservation.php" class="back-link"><i class="fas fa-calendar-plus"></i> Make a New Reservation</a>
        </div>
        <a href="manage_team_availability.php" class="manage-link"><i class="fas fa-user-clock"></i> Manage Team Availability</a>
    </div>
</body>
</html>
