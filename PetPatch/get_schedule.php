<?php
include "connect.php";

$date = $_GET['date'] ?? date('Y-m-d');
$start = $date . ' 00:00:00';
$end = $date . ' 23:59:59';

// Get all team members
$teamQuery = "SELECT id, first_name, last_name, specialization FROM team_members WHERE status = 'active'";
$teamResult = mysqli_query($connect, $teamQuery);

echo '<div class="table-responsive">
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>Team Member</th>
                    <th>Specialization</th>
                    <th>Morning (9AM-12PM)</th>
                    <th>Afternoon (1PM-5PM)</th>
                </tr>
            </thead>
            <tbody>';

while ($member = mysqli_fetch_assoc($teamResult)) {
    $morningStart = $date . ' 09:00:00';
    $morningEnd = $date . ' 12:00:00';
    $afternoonStart = $date . ' 13:00:00';
    $afternoonEnd = $date . ' 17:00:00';
    
    // Check morning assignments
    $morningQuery = "SELECT r.id, r.fname, r.lname, r.service 
                    FROM team_assignments ta
                    JOIN reservations r ON ta.reservation_id = r.id
                    WHERE ta.team_member_id = {$member['id']}
                    AND ta.assignment_date BETWEEN '$morningStart' AND '$morningEnd'
                    AND ta.status = 'assigned'";
    $morningResult = mysqli_query($connect, $morningQuery);
    
    // Check afternoon assignments
    $afternoonQuery = "SELECT r.id, r.fname, r.lname, r.service 
                      FROM team_assignments ta
                      JOIN reservations r ON ta.reservation_id = r.id
                      WHERE ta.team_member_id = {$member['id']}
                      AND ta.assignment_date BETWEEN '$afternoonStart' AND '$afternoonEnd'
                      AND ta.status = 'assigned'";
    $afternoonResult = mysqli_query($connect, $afternoonQuery);
    
    // Fix the nested htmlspecialchars issue
    $memberName = htmlspecialchars($member['first_name'] . ' ' . $member['last_name']);
    $memberSpecialization = htmlspecialchars(ucfirst($member['specialization']));
    
    echo '<tr>
            <td>' . $memberName . '</td>
            <td>' . $memberSpecialization . '</td>
            <td>';
    
    if (mysqli_num_rows($morningResult) > 0) {
        while ($assignment = mysqli_fetch_assoc($morningResult)) {
            $serviceName = htmlspecialchars($assignment['service']);
            $clientName = htmlspecialchars($assignment['fname'] . ' ' . $assignment['lname']);
            
            echo '<div class="alert alert-info p-2 mb-2">
                    <strong>' . $serviceName . '</strong><br>
                    ' . $clientName . '
                  </div>';
        }
    } else {
        echo '<span class="badge bg-success">Available</span>';
    }
    
    echo '</td><td>';
    
    if (mysqli_num_rows($afternoonResult) > 0) {
        while ($assignment = mysqli_fetch_assoc($afternoonResult)) {
            $serviceName = htmlspecialchars($assignment['service']);
            $clientName = htmlspecialchars($assignment['fname'] . ' ' . $assignment['lname']);
            
            echo '<div class="alert alert-info p-2 mb-2">
                    <strong>' . $serviceName . '</strong><br>
                    ' . $clientName . '
                  </div>';
        }
    } else {
        echo '<span class="badge bg-success">Available</span>';
    }
    
    echo '</td></tr>';
}

echo '</tbody></table></div>';
?>
