<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Create a log file for debugging
$logFile = __DIR__ . '/reservation_debug.log';
file_put_contents($logFile, "--- New Submission: " . date('Y-m-d H:i:s') . " ---\n", FILE_APPEND);

// Start output buffering
ob_start();
include "connect.php";
ob_end_clean();

// Log connection status
file_put_contents($logFile, "Database connection: " . ($connect ? "Success" : "Failed") . "\n", FILE_APPEND);

header('Content-Type: application/json');

$response = ["success" => false, "message" => ""];

if($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['save'])) {
    // Log POST data
    file_put_contents($logFile, "POST data: " . print_r($_POST, true) . "\n", FILE_APPEND);
    try {
        file_put_contents($logFile, "Starting to process form data\n", FILE_APPEND);

        // Validate and sanitize inputs
        $fname = mysqli_real_escape_string($connect, trim($_POST['fname'] ?? ''));
        $lname = mysqli_real_escape_string($connect, trim($_POST['lname'] ?? ''));
        $email = mysqli_real_escape_string($connect, trim($_POST['email'] ?? ''));
        $phone = mysqli_real_escape_string($connect, trim($_POST['phone'] ?? ''));
        $p_Group = mysqli_real_escape_string($connect, trim($_POST['pet_group'] ?? ''));
        $p_type = mysqli_real_escape_string($connect, trim($_POST['pet_type'] ?? ''));
        $p_name = mysqli_real_escape_string($connect, trim($_POST['pet_name'] ?? ''));
        $p_breed = mysqli_real_escape_string($connect, trim($_POST['pet_breed'] ?? ''));
        $s_type = mysqli_real_escape_string($connect, trim($_POST['service'] ?? ''));
        $date = mysqli_real_escape_string($connect, trim($_POST['appointment_date'] ?? ''));
        $rqst = mysqli_real_escape_string($connect, trim($_POST['requests'] ?? ''));

        file_put_contents($logFile, "Sanitized inputs:\n", FILE_APPEND);
        file_put_contents($logFile, "fname: $fname\n", FILE_APPEND);
        file_put_contents($logFile, "lname: $lname\n", FILE_APPEND);
        file_put_contents($logFile, "email: $email\n", FILE_APPEND);
        file_put_contents($logFile, "phone: $phone\n", FILE_APPEND);
        file_put_contents($logFile, "pet_group: $p_Group\n", FILE_APPEND);
        file_put_contents($logFile, "pet_type: $p_type\n", FILE_APPEND);
        file_put_contents($logFile, "pet_name: $p_name\n", FILE_APPEND);
        file_put_contents($logFile, "pet_breed: $p_breed\n", FILE_APPEND);
        file_put_contents($logFile, "service: $s_type\n", FILE_APPEND);
        file_put_contents($logFile, "date: $date\n", FILE_APPEND);

        // Time selection handling
        $timeOption = $_POST['appointment_time'] ?? '';
        file_put_contents($logFile, "Time option: $timeOption\n", FILE_APPEND);

        $time = "00:00:00"; // Default value

        if ($timeOption === "morning") {
            $time = "09:00:00";
            file_put_contents($logFile, "Setting morning time: $time\n", FILE_APPEND);
        } elseif ($timeOption === "afternoon") {
            $time = "13:00:00";
            file_put_contents($logFile, "Setting afternoon time: $time\n", FILE_APPEND);
        } elseif ($timeOption === "specific" && isset($_POST['specific_time'])) {
            $specificTime = $_POST['specific_time'];
            file_put_contents($logFile, "Specific time selected: $specificTime\n", FILE_APPEND);
            if (!empty($specificTime)) {
                $time = date("H:i:s", strtotime($specificTime));
                file_put_contents($logFile, "Formatted specific time: $time\n", FILE_APPEND);
            }
        }

        file_put_contents($logFile, "Final time value: $time\n", FILE_APPEND);

        $team_member_id = null;

        // Determine specialization based on service type
        $services_keywords = [
            'grooming' => ['groom', 'bath', 'clip'],
            'surgery' => ['surgery', 'operation'],
            'dental' => ['dental', 'teeth', 'tooth'],
            'vaccination' => ['vaccine', 'vaccination', 'shot']
        ];

        $specialization = '';
        if (!empty($s_type)) {
            foreach ($services_keywords as $key => $keywords) {
                foreach ($keywords as $word) {
                    if (stripos($s_type, $word) !== false) {
                        $specialization = $key;
                        break 2;
                    }
                }
            }

            // If no specialization was found, default to general
            if (empty($specialization)) {
                $specialization = 'general';
            }

            error_log("Service type: $s_type, Detected specialization: $specialization");
        } else {
            error_log("Warning: Service type is empty");
        }

 if(!empty($specialization)) {
    file_put_contents($logFile, "Looking for team member with specialization: $specialization\n", FILE_APPEND);

    // First check for team members who are not marked as unavailable for this date
    $query = "SELECT tm.id FROM team_members tm
              LEFT JOIN team_assignments ta ON tm.id = ta.team_member_id
              AND ta.assignment_date = ?
              AND ta.status != 'cancelled'
              LEFT JOIN team_unavailability tu ON tm.id = tu.team_member_id
              AND tu.unavailable_date = ?
              WHERE tm.specialization LIKE ?
              AND tm.status = 'active'
              AND ta.id IS NULL
              AND tu.id IS NULL
              LIMIT 1";

    file_put_contents($logFile, "Team member query: $query\n", FILE_APPEND);

    $stmt = $connect->prepare($query);
    if (!$stmt) {
        file_put_contents($logFile, "Prepare statement failed: " . mysqli_error($connect) . "\n", FILE_APPEND);
        throw new Exception("Database error: " . mysqli_error($connect));
    }

    $assignment_date = $date . ' ' . $time;
    $like_specialization = "%" . $specialization . "%";

    file_put_contents($logFile, "Assignment date: $assignment_date\n", FILE_APPEND);
    file_put_contents($logFile, "Date for unavailability check: $date\n", FILE_APPEND);
    file_put_contents($logFile, "Like specialization: $like_specialization\n", FILE_APPEND);

    $stmt->bind_param("sss", $assignment_date, $date, $like_specialization);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $team_member_id = $row['id'];
        file_put_contents($logFile, "Found available team member with ID: $team_member_id\n", FILE_APPEND);
    } else {
        file_put_contents($logFile, "No specialized team member found or all are unavailable\n", FILE_APPEND);
    }
}

// If no specialized team member found, try any available team member
if (!$team_member_id) {
    file_put_contents($logFile, "Looking for any available team member\n", FILE_APPEND);

    $query = "SELECT tm.id FROM team_members tm
              LEFT JOIN team_assignments ta ON tm.id = ta.team_member_id
              AND ta.assignment_date = ?
              AND ta.status != 'cancelled'
              LEFT JOIN team_unavailability tu ON tm.id = tu.team_member_id
              AND tu.unavailable_date = ?
              WHERE tm.status = 'active'
              AND ta.id IS NULL
              AND tu.id IS NULL
              LIMIT 1";

    file_put_contents($logFile, "Fallback team member query: $query\n", FILE_APPEND);

    $stmt = $connect->prepare($query);
    if (!$stmt) {
        file_put_contents($logFile, "Prepare fallback statement failed: " . mysqli_error($connect) . "\n", FILE_APPEND);
        throw new Exception("Database error: " . mysqli_error($connect));
    }

    $assignment_date = $date . ' ' . $time;
    file_put_contents($logFile, "Fallback assignment date: $assignment_date\n", FILE_APPEND);
    file_put_contents($logFile, "Fallback date for unavailability check: $date\n", FILE_APPEND);

    $stmt->bind_param("ss", $assignment_date, $date);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $team_member_id = $row['id'];
        file_put_contents($logFile, "Found available fallback team member with ID: $team_member_id\n", FILE_APPEND);
    } else {
        file_put_contents($logFile, "No available fallback team member found\n", FILE_APPEND);
    }
}

// We'll handle team assignment after the reservation is successfully inserted

        // Validate required fields
        file_put_contents($logFile, "Validating required fields\n", FILE_APPEND);

        $requiredFields = [
            'First Name' => $fname,
            'Last Name' => $lname,
            'Email' => $email,
            'Phone' => $phone,
            'Pet Group' => $p_Group,
            'Pet Type' => $p_type,
            'Pet Name' => $p_name,
            'Pet Breed' => $p_breed,
            'Service' => $s_type,
            'Appointment Date' => $date,
            'Time Option' => $timeOption
        ];

        foreach ($requiredFields as $field => $value) {
            if (empty($value)) {
                $errorMsg = "$field is required.";
                file_put_contents($logFile, "Validation error: $errorMsg\n", FILE_APPEND);
                throw new Exception($errorMsg);
            }
        }

        file_put_contents($logFile, "All required fields are present\n", FILE_APPEND);

        // Validate email format
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errorMsg = "Invalid email format.";
            file_put_contents($logFile, "Validation error: $errorMsg\n", FILE_APPEND);
            throw new Exception($errorMsg);
        }

        file_put_contents($logFile, "Email format is valid\n", FILE_APPEND);

        // Check if date is unavailable
        file_put_contents($logFile, "Checking if date is unavailable: $date\n", FILE_APPEND);
        $unavailableCheck = mysqli_query($connect, "SELECT date FROM unavailable_dates WHERE date = '$date'");

        if (!$unavailableCheck) {
            $errorMsg = "Database error: " . mysqli_error($connect);
            file_put_contents($logFile, "Database error: $errorMsg\n", FILE_APPEND);
            throw new Exception($errorMsg);
        }

        if (mysqli_num_rows($unavailableCheck) > 0) {
            $errorMsg = "Selected date is not available. Please choose another date.";
            file_put_contents($logFile, "Date unavailable: $errorMsg\n", FILE_APPEND);
            throw new Exception($errorMsg);
        }

        file_put_contents($logFile, "Date is available\n", FILE_APPEND);

        // Set status before using it in the query
        $status = "Pending";
        file_put_contents($logFile, "Setting reservation status to: $status\n", FILE_APPEND);

        // Prepare the query with team_member_id if available
        file_put_contents($logFile, "Preparing to insert reservation\n", FILE_APPEND);

        if ($team_member_id) {
            file_put_contents($logFile, "Using query with team_member_id\n", FILE_APPEND);

            $query = "INSERT INTO `reservations`
                     (`fname`, `lname`, `email`, `phone`, `pet_group`, `pet_type`,
                      `pet_name`, `pet_breed`, `service`, `appointment_date`,
                      `appointment_time`, `requests`, `status`, `team_member_id`)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            file_put_contents($logFile, "Query with team member: $query\n", FILE_APPEND);

            $stmt = mysqli_prepare($connect, $query);
            if (!$stmt) {
                $errorMsg = "Database error: " . mysqli_error($connect);
                file_put_contents($logFile, "Prepare statement failed: $errorMsg\n", FILE_APPEND);
                throw new Exception($errorMsg);
            }

            mysqli_stmt_bind_param($stmt, "sssssssssssssi",
                $fname, $lname, $email, $phone, $p_Group, $p_type,
                $p_name, $p_breed, $s_type, $date, $time, $rqst, $status, $team_member_id
            );

            file_put_contents($logFile, "Bound parameters with team member\n", FILE_APPEND);
        } else {
            file_put_contents($logFile, "Using query without team_member_id\n", FILE_APPEND);

            $query = "INSERT INTO `reservations`
                     (`fname`, `lname`, `email`, `phone`, `pet_group`, `pet_type`,
                      `pet_name`, `pet_breed`, `service`, `appointment_date`,
                      `appointment_time`, `requests`, `status`)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            file_put_contents($logFile, "Query without team member: $query\n", FILE_APPEND);

            $stmt = mysqli_prepare($connect, $query);
            if (!$stmt) {
                $errorMsg = "Database error: " . mysqli_error($connect);
                file_put_contents($logFile, "Prepare statement failed: $errorMsg\n", FILE_APPEND);
                throw new Exception($errorMsg);
            }

            mysqli_stmt_bind_param($stmt, "sssssssssssss",
                $fname, $lname, $email, $phone, $p_Group, $p_type,
                $p_name, $p_breed, $s_type, $date, $time, $rqst, $status
            );

            file_put_contents($logFile, "Bound parameters without team member\n", FILE_APPEND);
        }

        file_put_contents($logFile, "Executing statement\n", FILE_APPEND);

        if (!mysqli_stmt_execute($stmt)) {
            $errorMsg = "Reservation failed: " . mysqli_stmt_error($stmt);
            file_put_contents($logFile, "Statement execution failed: $errorMsg\n", FILE_APPEND);
            throw new Exception($errorMsg);
        }

        file_put_contents($logFile, "Statement executed successfully\n", FILE_APPEND);

        $response['success'] = true;
        $response['id'] = mysqli_insert_id($connect);
        $response['message'] = "Appointment booked successfully!";

        file_put_contents($logFile, "Reservation successful with ID: {$response['id']}\n", FILE_APPEND);

        // Now that we have the reservation ID, create team assignment if we have a team member
        if ($team_member_id) {
            file_put_contents($logFile, "Creating team assignment for team member ID: $team_member_id\n", FILE_APPEND);

            $assignment_query = "INSERT INTO team_assignments
                                (team_member_id, reservation_id, assignment_date, status)
                                VALUES (?, ?, ?, 'assigned')";

            file_put_contents($logFile, "Team assignment query: $assignment_query\n", FILE_APPEND);

            $assignment_stmt = $connect->prepare($assignment_query);
            if (!$assignment_stmt) {
                $errorMsg = "Team assignment prepare failed: " . $connect->error;
                file_put_contents($logFile, "$errorMsg\n", FILE_APPEND);
                // Don't throw exception here, just log the error
                $response['team_assigned'] = false;
            } else {
                $assignment_date = $date . ' ' . $time;
                $reservation_id = $response['id'];

                file_put_contents($logFile, "Assignment date: $assignment_date, Reservation ID: $reservation_id\n", FILE_APPEND);

                $assignment_stmt->bind_param("iis", $team_member_id, $reservation_id, $assignment_date);

                if ($assignment_stmt->execute()) {
                    file_put_contents($logFile, "Team assignment created successfully\n", FILE_APPEND);
                    $response['team_assigned'] = true;
                } else {
                    $errorMsg = "Team assignment failed: " . $assignment_stmt->error;
                    file_put_contents($logFile, "$errorMsg\n", FILE_APPEND);
                    $response['team_assigned'] = false;
                }

                $assignment_stmt->close();
            }
        } else {
            file_put_contents($logFile, "No team member to assign\n", FILE_APPEND);
            $response['team_assigned'] = false;
        }

        mysqli_stmt_close($stmt);
        file_put_contents($logFile, "Reservation process completed\n", FILE_APPEND);
    } catch (Exception $e) {
        $errorMsg = $e->getMessage();
        file_put_contents($logFile, "Exception caught: $errorMsg\n", FILE_APPEND);
        file_put_contents($logFile, "Stack trace: " . $e->getTraceAsString() . "\n", FILE_APPEND);
        $response["message"] = $errorMsg;
    }
} else {
    file_put_contents($logFile, "Invalid request method\n", FILE_APPEND);
    $response["message"] = "Invalid request method.";
}

// Clean output buffer and send JSON response
ob_clean();
$jsonResponse = json_encode($response);
file_put_contents($logFile, "Final JSON response: $jsonResponse\n", FILE_APPEND);
file_put_contents($logFile, "--- End of request ---\n\n", FILE_APPEND);
echo $jsonResponse;
exit;
?>