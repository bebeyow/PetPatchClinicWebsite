<?php
include "connect.php";

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        // Add unavailability
        if ($_POST['action'] === 'add' && isset($_POST['team_member_id'], $_POST['unavailable_date'], $_POST['reason'])) {
            $teamMemberId = intval($_POST['team_member_id']);
            $unavailableDate = mysqli_real_escape_string($connect, $_POST['unavailable_date']);
            $reason = mysqli_real_escape_string($connect, $_POST['reason']);

            // Check if already marked as unavailable
            $checkQuery = "SELECT id FROM team_unavailability
                          WHERE team_member_id = $teamMemberId
                          AND unavailable_date = '$unavailableDate'";
            $checkResult = mysqli_query($connect, $checkQuery);

            if (mysqli_num_rows($checkResult) == 0) {
                $insertQuery = "INSERT INTO team_unavailability
                               (team_member_id, unavailable_date, reason)
                               VALUES
                               ($teamMemberId, '$unavailableDate', '$reason')";

                if (mysqli_query($connect, $insertQuery)) {
                    $successMessage = "Team member marked as unavailable on $unavailableDate.";
                } else {
                    $errorMessage = "Error: " . mysqli_error($connect);
                }
            } else {
                $errorMessage = "Team member is already marked as unavailable on this date.";
            }
        }

        // Remove unavailability
        if ($_POST['action'] === 'remove' && isset($_POST['unavailability_id'])) {
            $unavailabilityId = intval($_POST['unavailability_id']);

            $deleteQuery = "DELETE FROM team_unavailability WHERE id = $unavailabilityId";

            if (mysqli_query($connect, $deleteQuery)) {
                $successMessage = "Unavailability record removed.";
            } else {
                $errorMessage = "Error: " . mysqli_error($connect);
            }
        }
    }
}

// Get all team members
$teamQuery = "SELECT id, first_name, last_name, specialization FROM team_members WHERE status = 'active' ORDER BY first_name";
$teamResult = mysqli_query($connect, $teamQuery);

// Get all unavailability records
$unavailabilityQuery = "SELECT tu.id, tu.team_member_id, tu.unavailable_date, tu.reason,
                        tm.first_name, tm.last_name
                        FROM team_unavailability tu
                        JOIN team_members tm ON tu.team_member_id = tm.id
                        ORDER BY tu.unavailable_date DESC, tm.first_name";
$unavailabilityResult = mysqli_query($connect, $unavailabilityQuery);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Team Availability</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #6f325d;
            --secondary: #ee6cb9;
            --accent: #ab52cd;
            --light: #f8f8f8;
            --dark: #333;
            --success: #4caf50;
            --warning: #ff9800;
            --danger: #f44336;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            background-color: #f8f0ff;
            color: var(--dark);
            line-height: 1.6;
            padding: 20px;
        }

        .container {
            max-width: 1000px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        h1 {
            color: var(--primary);
            text-align: center;
            margin-bottom: 30px;
            font-size: 2rem;
        }

        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
        }

        .alert-success {
            background-color: rgba(76, 175, 80, 0.1);
            color: var(--success);
            border: 1px solid rgba(76, 175, 80, 0.3);
        }

        .alert-danger {
            background-color: rgba(244, 67, 54, 0.1);
            color: var(--danger);
            border: 1px solid rgba(244, 67, 54, 0.3);
        }

        .form-section, .list-section {
            margin-bottom: 40px;
        }

        h2 {
            color: var(--accent);
            margin-bottom: 20px;
            font-size: 1.5rem;
            border-bottom: 2px solid var(--accent);
            padding-bottom: 10px;
        }

        form {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr auto;
            gap: 15px;
            align-items: end;
        }

        .form-group {
            margin-bottom: 15px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--dark);
        }

        select, input[type="date"], input[type="text"] {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
        }

        button {
            background-color: var(--accent);
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s;
        }

        button:hover {
            background-color: var(--secondary);
            transform: translateY(-2px);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        th {
            background-color: var(--accent);
            color: white;
        }

        tr:nth-child(even) {
            background-color: #f9f9f9;
        }

        .action-btn {
            background-color: var(--danger);
            color: white;
            border: none;
            padding: 8px 12px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.9rem;
        }

        .action-btn:hover {
            opacity: 0.9;
        }

        .back-link {
            display: block;
            text-align: center;
            margin-top: 20px;
            color: var(--accent);
            text-decoration: none;
            font-weight: 500;
        }

        .back-link:hover {
            color: var(--secondary);
        }
    </style>
</head>
<body>
    <div class="container">
        <h1><i class="fas fa-calendar-alt"></i> Manage Team Availability</h1>

        <?php if (isset($successMessage)): ?>
            <div class="alert alert-success"><?php echo $successMessage; ?></div>
        <?php endif; ?>

        <?php if (isset($errorMessage)): ?>
            <div class="alert alert-danger"><?php echo $errorMessage; ?></div>
        <?php endif; ?>

        <div class="form-section">
            <h2>Mark Team Member as Unavailable</h2>
            <form method="POST">
                <input type="hidden" name="action" value="add">

                <div class="form-group">
                    <label for="team_member_id">Team Member:</label>
                    <select name="team_member_id" id="team_member_id" required>
                        <option value="">Select Team Member</option>
                        <?php while ($member = mysqli_fetch_assoc($teamResult)): ?>
                            <option value="<?php echo $member['id']; ?>">
                                <?php echo $member['first_name'] . ' ' . $member['last_name'] . ' (' . ucfirst($member['specialization']) . ')'; ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="unavailable_date">Date:</label>
                    <input type="date" name="unavailable_date" id="unavailable_date" required min="<?php echo date('Y-m-d'); ?>">
                </div>

                <div class="form-group">
                    <label for="reason">Reason:</label>
                    <input type="text" name="reason" id="reason" placeholder="Vacation, Sick leave, etc.">
                </div>

                <button type="submit">Mark as Unavailable</button>
            </form>
        </div>

        <div class="list-section">
            <h2>Current Unavailability Records</h2>

            <?php if (mysqli_num_rows($unavailabilityResult) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Team Member</th>
                            <th>Date</th>
                            <th>Reason</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($unavailability = mysqli_fetch_assoc($unavailabilityResult)): ?>
                            <tr>
                                <td><?php echo $unavailability['first_name'] . ' ' . $unavailability['last_name']; ?></td>
                                <td><?php echo date('F j, Y', strtotime($unavailability['unavailable_date'])); ?></td>
                                <td><?php echo $unavailability['reason'] ?: 'Not specified'; ?></td>
                                <td>
                                    <form method="POST" style="display: inline; margin: 0;">
                                        <input type="hidden" name="action" value="remove">
                                        <input type="hidden" name="unavailability_id" value="<?php echo $unavailability['id']; ?>">
                                        <button type="submit" class="action-btn" onclick="return confirm('Are you sure you want to remove this unavailability record?')">
                                            <i class="fas fa-trash"></i> Remove
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No unavailability records found.</p>
            <?php endif; ?>
        </div>

        <div style="display: flex; justify-content: space-between;">
            <a href="view_team_schedule.php" class="back-link"><i class="fas fa-arrow-left"></i> Back to Team Schedule</a>
            <a href="admin.php" class="back-link"><i class="fas fa-tachometer-alt"></i> Back to Admin Panel</a>
        </div>
    </div>
</body>
</html>
