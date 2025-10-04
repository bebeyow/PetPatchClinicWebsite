<?php
include "connect.php";
session_start();

// Display success/error messages
if (isset($success)) {
    echo '<div class="alert alert-success">' . $success . '</div>';
}
if (isset($error)) {
    echo '<div class="alert alert-danger">' . $error . '</div>';
}

error_reporting(E_ALL);
ini_set('display_errors', 1);

$authenticated = isset($_SESSION['session_username']);

// Handle login
if(isset($_POST['btn_login'])) {
    $valid_user = 'ADMIN';
    $valid_pass = 'adminmabuhay143';

    $user = $_POST['user'];
    $pass = $_POST['pass'];

    if($user === $valid_user && $pass === $valid_pass) {
        $_SESSION['session_username'] = $user;
        $authenticated = true;
        header('location: admin.php');
        exit();
    } else {
        $login_error = 'Incorrect Username and Password.';
    }
}

// Initialize active section
$active_section = $_GET['section'] ?? 'dashboard';

$search_results = [];
if(isset($_GET['search']) && !empty($_GET['search_term'])) {
    $search_term = mysqli_real_escape_string($connect, $_GET['search_term']);
    $search_type = $_GET['search_type'] ?? 'all';

    // Convert search term to lowercase for case-insensitive comparison
    $search_lower = strtolower($search_term);

    // Search across all sections
    if($search_type == 'all' || $search_type == 'services') {
        $services_query = "SELECT *, 'service' as type FROM services
                          WHERE LOWER(name) LIKE '%$search_lower%'
                          OR LOWER(description) LIKE '%$search_lower%'
                          OR LOWER(status) LIKE '%$search_lower%'
                          OR LOWER(duration) LIKE '%$search_lower%'
                          OR LOWER(requirements) LIKE '%$search_lower%'
                          OR fee LIKE '%$search_term%'
                          ORDER BY name ASC";
        $services_result = mysqli_query($connect, $services_query);
        while($row = mysqli_fetch_assoc($services_result)) {
            $search_results[] = $row;
        }
    }

    if($search_type == 'all' || $search_type == 'reservations') {
        // Try to parse as date if the search term looks like a date
        $date_condition = '';
        if (preg_match('/\d{4}-\d{2}-\d{2}/', $search_term) || strtotime($search_term)) {
            $date_formats = [
                'Y-m-d',
                'm/d/Y',
                'd/m/Y',
                'F j, Y',
                'M j, Y'
            ];

            foreach ($date_formats as $format) {
                $date = DateTime::createFromFormat($format, $search_term);
                if ($date) {
                    $mysql_date = $date->format('Y-m-d');
                    $date_condition = "OR appointment_date = '$mysql_date' ";
                    break;
                }
            }
        }

        $reservations_query = "SELECT *, 'reservation' as type FROM reservations
                              WHERE LOWER(fname) LIKE '%$search_lower%'
                              OR LOWER(lname) LIKE '%$search_lower%'
                              OR LOWER(pet_name) LIKE '%$search_lower%'
                              OR LOWER(pet_type) LIKE '%$search_lower%'
                              OR LOWER(service) LIKE '%$search_lower%'
                              OR LOWER(status) LIKE '%$search_lower%'
                              OR LOWER(appointment_time) LIKE '%$search_lower%'
                              $date_condition
                              ORDER BY appointment_date DESC";
        $reservations_result = mysqli_query($connect, $reservations_query);
        while($row = mysqli_fetch_assoc($reservations_result)) {
            $search_results[] = $row;
        }
    }

    if($search_type == 'all' || $search_type == 'team') {
        $team_query = "SELECT *, 'team' as type FROM team_members
                      WHERE LOWER(first_name) LIKE '%$search_lower%'
                      OR LOWER(last_name) LIKE '%$search_lower%'
                      OR LOWER(position) LIKE '%$search_lower%'
                      OR LOWER(specialization) LIKE '%$search_lower%'
                      OR LOWER(bio) LIKE '%$search_lower%'
                      OR LOWER(email) LIKE '%$search_lower%'
                      OR LOWER(phone) LIKE '%$search_lower%'
                      OR LOWER(status) LIKE '%$search_lower%'
                      ORDER BY last_name ASC";
        $team_result = mysqli_query($connect, $team_query);
        while($row = mysqli_fetch_assoc($team_result)) {
            $search_results[] = $row;
        }
    }

    if($search_type == 'all' || $search_type == 'unavailable') {
        $unavailable_query = "SELECT *, 'unavailable' as type FROM unavailable_dates
                             WHERE date LIKE '%$search_term%'
                             OR LOWER(DATE_FORMAT(date, '%M %d, %Y')) LIKE '%$search_lower%'
                             ORDER BY date DESC";
        $unavailable_result = mysqli_query($connect, $unavailable_query);
        while($row = mysqli_fetch_assoc($unavailable_result)) {
            $search_results[] = $row;
        }
    }

    // If we have results and a specific type, redirect to that section
    if(!empty($search_results)) {
        if($search_type != 'all') {
            $active_section = $search_type;
        }

        // If searching for status terms, suggest filtering
        $status_terms = ['pending', 'accepted', 'cancelled', 'available', 'not available', 'active', 'inactive'];
        if(in_array($search_lower, $status_terms)) {
            $status_filter = $search_lower;
        }
    }
}

// Update service
if(isset($_POST['update_service'])) {
    $id = intval($_POST['id']);
    $name = mysqli_real_escape_string($connect, $_POST['name']);
    $description = mysqli_real_escape_string($connect, $_POST['description']);
    $fee = floatval($_POST['fee']);
    $status = mysqli_real_escape_string($connect, $_POST['status']);
    $duration = mysqli_real_escape_string($connect, $_POST['duration']);
    $requirements = mysqli_real_escape_string($connect, $_POST['requirements']);

    $stmt = $connect->prepare("UPDATE services SET name=?, description=?, fee=?, status=?, duration=?, requirements=? WHERE id=?");
    $stmt->bind_param("ssdsssi", $name, $description, $fee, $status, $duration, $requirements, $id);
    $stmt->execute();

    if($stmt->affected_rows > 0) {
        $success = "Service updated successfully!";
    } else {
        $error = "No changes made or failed to update service.";
    }
}

// Delete service
if(isset($_GET['delete'])) {
    $id = intval($_GET['delete']);

    $stmt = $connect->prepare("DELETE FROM services WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    if($stmt->affected_rows > 0) {
        $success = "Service deleted successfully!";
    } else {
        $error = "Failed to delete service.";
    }
}

// Get all services
$services = mysqli_query($connect, "SELECT * FROM services ORDER BY name ASC");

// Handle add service
if(isset($_POST['add_service'])) {
    $name = mysqli_real_escape_string($connect, $_POST['name']);
    $description = mysqli_real_escape_string($connect, $_POST['description']);
    $fee = floatval($_POST['fee']);
    $status = mysqli_real_escape_string($connect, $_POST['status']);
    $duration = mysqli_real_escape_string($connect, $_POST['duration']);
    $requirements = mysqli_real_escape_string($connect, $_POST['requirements']);

    $stmt = $connect->prepare("INSERT INTO services (name, description, fee, status, duration, requirements) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssdsss", $name, $description, $fee, $status, $duration, $requirements);
    $stmt->execute();

    if($stmt->affected_rows > 0) {
        $success = "Service added successfully!";
        // Refresh the page to show the new service
        header("Location: admin.php?section=services");
        exit();
    } else {
        $error = "Failed to add service.";
    }
}

// Handle status update for reservations
if (isset($_POST['update_status'])) {
    $id = mysqli_real_escape_string($connect, $_POST['reservation_id']);
    $status = mysqli_real_escape_string($connect, $_POST['status']);
    mysqli_query($connect, "UPDATE reservations SET status='$status' WHERE id=$id");
}

// Handle reservation deletion
if (isset($_POST['delete_reservation'])) {
    $id = intval($_POST['reservation_id']);

    $stmt = $connect->prepare("DELETE FROM reservations WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    if($stmt->affected_rows > 0) {
        $success = "Reservation deleted successfully!";
        // Refresh the page to show updated list
        header("Location: admin.php?section=reservations");
        exit();
    } else {
        $error = "Failed to delete reservation.";
    }
}

// Handle unavailable date addition
if (isset($_POST['add_unavailable'])) {
    $newDate = mysqli_real_escape_string($connect, $_POST['unavailable_date']);
    mysqli_query($connect, "INSERT INTO unavailable_dates (date) VALUES ('$newDate')");
}

// Delete unavailable date
if(isset($_GET['delete_date'])) {
    $id = intval($_GET['delete_date']);

    $stmt = $connect->prepare("DELETE FROM unavailable_dates WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    if($stmt->affected_rows > 0) {
        $success = "Unavailable date deleted successfully!";
        // Refresh the page to show updated list
        header("Location: admin.php?section=unavailable");
        exit();
    } else {
        $error = "Failed to delete unavailable date.";
    }
}

// Fetch reservations
$reservations = mysqli_query($connect, "SELECT * FROM reservations ORDER BY appointment_date DESC");

// Fetch unavailable dates
$unavailableDates = mysqli_query($connect, "SELECT * FROM unavailable_dates ORDER BY date DESC");

// Team Members CRUD Operations
$teamMembers = [];
$info = $error = null;

// Get all team members
$teamMembersQuery = mysqli_query($connect, "SELECT * FROM team_members ORDER BY specialization, last_name ASC");

if (!$teamMembersQuery) {
    $error = "Database error: " . mysqli_error($connect);
} else {
    $teamMembers = mysqli_fetch_all($teamMembersQuery, MYSQLI_ASSOC);
    if (empty($teamMembers)) {
        $info = "No team members found. Please add some team members.";
    }
}

// Handle team member CRUD operations with image upload
if(isset($_POST['add_team_member']) || isset($_POST['update_team_member'])) {
    $firstName = mysqli_real_escape_string($connect, $_POST['first_name']);
    $lastName = mysqli_real_escape_string($connect, $_POST['last_name']);
    $specialization = mysqli_real_escape_string($connect, $_POST['specialization']);
    $bio = mysqli_real_escape_string($connect, $_POST['bio']);
    $email = mysqli_real_escape_string($connect, $_POST['email']);
    $phone = mysqli_real_escape_string($connect, $_POST['phone']);
    $joinDate = mysqli_real_escape_string($connect, $_POST['join_date']);
    $status = mysqli_real_escape_string($connect, $_POST['status']);

    // Handle image upload
    $imagePath = isset($_POST['old_image']) ? $_POST['old_image'] : null;

    // Check if remove_image checkbox is checked
    if(isset($_POST['remove_image']) && $_POST['remove_image'] == 'on') {
        if(!empty($imagePath) && file_exists($imagePath)) {
            unlink($imagePath);
        }
        $imagePath = null;
    }

    // Process new image upload
    if(isset($_FILES['image']) && $_FILES['image']['error'] == UPLOAD_ERR_OK) {
        $uploadDir = 'uploads/team/';
        if(!is_dir($uploadDir)) {
            if(!mkdir($uploadDir, 0777, true)) {
                $error = "Failed to create upload directory.";
            }
        }

        if(!isset($error)) {
            $fileExtension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            $fileName = uniqid() . '.' . $fileExtension;
            $targetPath = $uploadDir . $fileName;

            // Validate image
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif'];
            if(in_array($fileExtension, $allowedExtensions)) {
                if(move_uploaded_file($_FILES['image']['tmp_name'], $targetPath)) {
                    $imagePath = $targetPath;

                    // Delete old image if updating
                    if(isset($_POST['update_team_member']) && !empty($_POST['old_image'])) {
                        if(file_exists($_POST['old_image'])) {
                            unlink($_POST['old_image']);
                        }
                    }
                } else {
                    $error = "Failed to upload image.";
                }
            } else {
                $error = "Invalid file type. Only JPG, JPEG, PNG, and GIF are allowed.";
            }
        }
    }

    if(!isset($error)) {
        if(isset($_POST['add_team_member'])) {
            $stmt = $connect->prepare("INSERT INTO team_members (first_name, last_name, image, specialization, bio, email, phone, join_date, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            if (!$stmt) {
                $error = "Prepare failed: " . $connect->error;
            } else {
                $stmt->bind_param("sssssssss", $firstName, $lastName, $imagePath, $specialization, $bio, $email, $phone, $joinDate, $status);
                $stmt->execute();

                if($stmt->affected_rows > 0) {
                    $success = "Team member added successfully!";
                    header("Location: admin.php?section=team");
                    exit();
                } else {
                    $error = "Failed to add team member: " . $stmt->error;
                }
            }
        } else {
            $id = intval($_POST['id']);
            $stmt = $connect->prepare("UPDATE team_members SET first_name=?, last_name=?, image=?, specialization=?, bio=?, email=?, phone=?, join_date=?, status=? WHERE id=?");
            if (!$stmt) {
                $error = "Prepare failed: " . $connect->error;
            } else {
                $stmt->bind_param("sssssssssi", $firstName, $lastName, $imagePath, $specialization, $bio, $email, $phone, $joinDate, $status, $id);
                $stmt->execute();

                if($stmt->affected_rows > 0) {
                    $success = "Team member updated successfully!";
                    header("Location: admin.php?section=team");
                    exit();
                } else {
                    $error = "Failed to update team member: " . $stmt->error;
                }
            }
        }
    }
}

if(isset($_GET['delete_team'])) {
    $id = intval($_GET['delete_team']);

    // Get image path before deleting
    $result = mysqli_query($connect, "SELECT image FROM team_members WHERE id = $id");
    $row = mysqli_fetch_assoc($result);

    $stmt = $connect->prepare("DELETE FROM team_members WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    if($stmt->affected_rows > 0) {
        // Delete the image file if it exists
        if(!empty($row['image']) && file_exists($row['image'])) {
            unlink($row['image']);
        }
        $success = "Team member deleted successfully!";
    } else {
        $error = "Failed to delete team member.";
    }
}

// Get all data for display
$users = mysqli_query($connect, "SELECT * FROM user ORDER BY user_id ASC");
$services = mysqli_query($connect, "SELECT * FROM services ORDER BY name ASC");
$reservations = mysqli_query($connect, "SELECT * FROM reservations ORDER BY appointment_date DESC");
$unavailableDates = mysqli_query($connect, "SELECT * FROM unavailable_dates ORDER BY date DESC");
$teamMembersQuery = mysqli_query($connect, "SELECT * FROM team_members ORDER BY position, last_name ASC");
$teamMembers = mysqli_fetch_all($teamMembersQuery, MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Pet Patch Clinic</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #6f325d;
            --secondary-color: #ee6cb9;
            --accent-color: #ab52cd;
            --light-color: #f8f9fa;
            --dark-color: #333;
            --success-color: #28a745;
            --warning-color: #ffc107;
            --danger-color: #dc3545;
            --border-radius: 8px;
            --box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f7fa;
        }

        .sidebar .nav-link {
            color: rgba(255,255,255,0.8);
            margin-bottom: 5px;
            border-radius: var(--border-radius);
        }

        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            background: rgba(255,255,255,0.1);
            color: white;
        }

        .sidebar .nav-link i {
            margin-right: 10px;
        }

        .card {
            border: none;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            margin-bottom: 20px;
        }

        .card-header {
            background-color: white;
            border-bottom: 1px solid rgba(0,0,0,0.05);
            font-weight: 600;
        }

        .status-available {
            color: var(--success-color);
        }

        .status-not_available {
            color: var(--danger-color);
        }

        .btn-accent {
            background-color: var(--secondary-color);
            border-color: var(--secondary-color);
        }

        .btn-danger {
            background-color: var(--danger-color);
            border-color: var(--danger-color);
        }

        .alert {
            border-radius: var(--border-radius);
        }

        textarea.form-control {
            min-height: 100px;
        }

        .feature-item {
            display: flex;
            align-items: center;
            margin-bottom: 5px;
        }

        .feature-item i {
            margin-right: 8px;
            color: var(--primary-color);
        }

        .section {
            display: none;
        }

        .section.active {
            display: block;
        }

        .img-thumbnail {
            padding: 0.25rem;
            background-color: #fff;
            border: 1px solid #dee2e6;
            border-radius: 0.25rem;
            max-width: 100%;
            height: auto;
        }

        .team-member-img {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 50%;
            border: 2px solid #fff;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .table-responsive {
            overflow-x: auto;
        }

        .overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.8);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }

        .login-box {
            background-color: white;
            border-radius: 12px;
            padding: 40px;
            width: 100%;
            max-width: 400px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            text-align: center;
            position: relative;
        }

        .login-title {
            font-size: 24px;
            font-weight: 600;
            margin-bottom: 30px;
            color: var(--primary-color);
        }

        .login-input {
            width: 100%;
            padding: 12px 15px;
            margin-bottom: 20px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
            transition: border-color 0.3s;
        }

        .login-input:focus {
            border-color: var(--primary-color);
            outline: none;
        }

        .login-btn {
            width: 100%;
            padding: 12px;
            background-color: var(--primary-color);
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 16px;
            font-weight: 500;
            cursor: pointer;
            transition: background-color 0.3s;
            margin-bottom: 15px;
        }

        .login-btn:hover {
            background-color: var(--secondary-color);
        }

        .back-btn {
            width: 100%;
            padding: 12px;
            background-color: #6c757d;
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 16px;
            font-weight: 500;
            cursor: pointer;
            transition: background-color 0.3s;
            text-decoration: none;
            display: inline-block;
        }

        .back-btn:hover {
            background-color: #5a6268;
            color: white;
        }

        .login-error {
            color: var(--danger-color);
            margin-bottom: 15px;
        }

        .btn-container {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .search-container {
            position: relative;
            margin-bottom: 20px;
        }

        .search-results {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: white;
            border: 1px solid #ddd;
            border-radius: 0 0 8px 8px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            z-index: 1000;
            max-height: 400px;
            overflow-y: auto;
            display: none;
        }

        .search-results.active {
            display: block;
        }

        .search-result-item {
            padding: 10px 15px;
            border-bottom: 1px solid #eee;
            cursor: pointer;
            transition: background 0.2s;
        }

        .search-result-item:hover {
            background: #f8f9fa;
        }

        .search-result-item .type-badge {
            font-size: 0.7rem;
            padding: 2px 5px;
            border-radius: 4px;
            margin-right: 8px;
        }

        .service-badge {
            background: #6c63ff;
            color: white;
        }

        .reservation-badge {
            background: #28a745;
            color: white;
        }

        .team-badge {
            background: #17a2b8;
            color: white;
        }

        .highlight {
            background-color: #fffde7;
            padding: 2px;
            border-radius: 3px;
        }

        .card-text {
            text-align: center;
        }

        .dashboard-card {
    height: 180px; /* Adjust this value to your preferred height */
    display: flex;
    flex-direction: column;
}

.dashboard-card .card-body {
    flex: 1;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.dashboard-card .card-title {
    font-size: 1.1rem;
    margin-bottom: 0.5rem;
}

.dashboard-card .card-text {
    font-size: 2.5rem;
    font-weight: bold;
    margin: 0;
}

#dashboard-section {
    margin-top: 8%;
}

.sidebar {
    background: hsl(314, 96.00%, 19.40%);
    color: white;
    min-height: 100vh;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    position: fixed;
    width: 25%;
    height: 100%;
    overflow-y: auto;
}

.main-content {
    margin-left: 25%;
    width: 75%;
}

@media (max-width: 768px) {
    .sidebar {
        width: 100%;
        position: relative;
        min-height: auto;
    }

    .main-content {
        margin-left: 0;
        width: 100%;
    }
}

.sidebar-header {
    border-bottom: 1px solid rgba(255,255,255,0.1);
    padding: 1.5rem 1rem;
}

.sidebar-footer {
    border-top: 1px solid rgba(255,255,255,0.1);
}

.sidebar-logo {
    width: 60px;
    height: 60px;
    object-fit: contain;
    margin: 0 auto;
    display: block;
    margin-top: 30px;
}

.sidebar-title {
    font-family: 'Cinzel', serif;
    font-optical-sizing: auto;
    font-weight: 500;
    font-style: normal;
    font-size: 40px;
    margin: 0.5rem 0 0;
    color: white;
}

.position-sticky {
    flex: 1;
    overflow-y: auto;
}

    </style>
</head>
<body>
    <?php if (!$authenticated): ?>
        <div id="loginOverlay" class="overlay">
            <div class="login-box">
                <h2 class="login-title">Admin Login</h2>
                <?php if(isset($login_error)): ?>
                    <div class="login-error"><?= $login_error ?></div>
                <?php endif; ?>
                <form action="" method="POST" id="loginForm">
                    <input type="text" name="user" class="login-input" placeholder="Username" required>
                    <input type="password" name="pass" class="login-input" placeholder="Password" required>
                    <div class="btn-container">
                        <button type="submit" name="btn_login" class="login-btn">Enter Admin</button>
                        <a href="form.php" class="back-btn">
                            <i class="fas fa-arrow-left"></i> Back to Main Site
                        </a>
                    </div>
                </form>
            </div>
        </div>
    <?php else: ?>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 d-md-block sidebar p-0">
                <div class="sidebar-header text-center py-4">
                    <h4 class="sidebar-title">Pet Patch Clinic Admin</h4>
                </div>
                <ul class="nav flex-column p-3" style="font-size: 15px;">
                    <li class="nav-item">
                        <a class="nav-link <?= $active_section == 'dashboard' ? 'active' : '' ?>" href="admin.php?section=dashboard">
                            <i class="fas fa-tachometer-alt"></i> Dashboard
                        </a>
                    </li>
        <li class="nav-item">
            <a class="nav-link <?= $active_section == 'services' ? 'active' : '' ?>" href="admin.php?section=services">
                <i class="fas fa-spa"></i> Services
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $active_section == 'reservations' ? 'active' : '' ?>" href="admin.php?section=reservations">
                <i class="fas fa-calendar-check"></i> Reservations
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $active_section == 'unavailable' ? 'active' : '' ?>" href="admin.php?section=unavailable">
                <i class="fas fa-calendar-times"></i> Unavailable Dates
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $active_section == 'team' ? 'active' : '' ?>" href="admin.php?section=team">
                <i class="fas fa-users-cog"></i> Team Members
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="view_team_schedule.php">
                <i class="fas fa-calendar-alt"></i> Team Schedule
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="logout.php">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </li>
    </ul>
    <div class="sidebar-footer text-center py-3">
        <img src="white.png" alt="Logo" class="sidebar-logo" style="margin-top: 100px;">
    </div>
</div>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-9 px-md-4 py-4">
                <!-- Dashboard Section -->
                <div class="section <?= $active_section == 'dashboard' ? 'active' : '' ?>" id="dashboard-section">
                    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                        <h1 class="h2">Dashboard Overview</h1>
                    </div>
                    <div class="row">
                        <!-- Total Services Card -->
                        <div class="col-md-4">
                            <div class="card text-white mb-3 dashboard-card" style="background:rgba(170, 82, 205, 0.77)">
                                <div class="card-body">
                                    <h5 class="card-title">Total Services</h5>
                                    <p class="card-text display-4"><?= mysqli_num_rows($services) ?></p>
                                </div>
                            </div>
                        </div>
                        <!-- Total Users Card -->
                        <div class="col-md-4">
                            <div class="card text-white mb-3 dashboard-card" style="background: #EE6CB9; background: linear-gradient(296deg,rgba(238, 108, 185, 0.77) 22%, rgba(171, 82, 205, 0.77) 59%);">
                                <div class="card-body">
                                    <h5 class="card-title">Users</h5>
                                    <p class="card-text display-4"><?= mysqli_num_rows($users) ?></p>
                                </div>
                            </div>
                        </div>
                        <!-- Team Members Card -->
                        <div class="col-md-4">
                            <div class="card text-white mb-3 dashboard-card" style="background:rgba(238, 108, 186, 0.77)">
                                <div class="card-body">
                                    <h5 class="card-title">Team Members</h5>
                                    <?php
                                    $teamCountQuery = mysqli_query($connect, "SELECT COUNT(*) as count FROM team_members");
                                    $teamCount = mysqli_fetch_assoc($teamCountQuery)['count'];
                                    ?>
                                    <p class="card-text display-4"><?= $teamCount ?></p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Second Row of Cards -->
                    <div class="row">
                        <!-- Accepted Reservations Card -->
                        <div class="col-md-4">
                            <div class="card text-white mb-3 dashboard-card" style="background:rgba(170, 82, 205, 0.77)">
                                <div class="card-body">
                                    <h5 class="card-title">Accepted Reservations</h5>
                                    <?php
                                    $acceptedReservations = mysqli_query($connect, "SELECT COUNT(*) as count FROM reservations WHERE status = 'Accepted'");
                                    $acceptedCount = mysqli_fetch_assoc($acceptedReservations)['count'];
                                    ?>
                                    <p class="card-text display-4"><?= $acceptedCount ?></p>
                                </div>
                            </div>
                        </div>
                        <!-- Pending Reservations Card -->
                         <div class="col-md-4">
                            <div class="card text-white mb-3 dashboard-card" style="background: #EE6CB9; background: linear-gradient(296deg,rgba(238, 108, 186, 0.77) 46%, rgba(170, 82, 205, 0.77) 74%);">
                                <div class="card-body">
                                    <h5 class="card-title">Pending Reservations</h5>
                                    <?php
                                    $pendingReservations = mysqli_query($connect, "SELECT COUNT(*) as count FROM reservations WHERE status = 'Pending'");
                                    $pendingCount = mysqli_fetch_assoc($pendingReservations)['count'];
                                    ?>
                                    <p class="card-text display-4"><?= $pendingCount ?></p>
                                </div>
                            </div>
                         </div>
                         <!-- Completed Reservations Card -->
                         <div class="col-md-4">
                            <div class="card text-white mb-3 dashboard-card" style="background:rgba(238, 108, 186, 0.77)">
                                <div class="card-body">
                                    <h5 class="card-title">Completed Reservations</h5>
                                    <?php
                                    $completedReservations = mysqli_query($connect, "SELECT COUNT(*) as count FROM reservations WHERE status = 'Completed'");
                                    $completedCount = mysqli_fetch_assoc($completedReservations)['count'];
                                    ?>
                                    <p class="card-text display-4"><?= $completedCount ?></p>
                                </div>
                            </div>
                         </div>
                    </div>
                </div>

                <!-- Services Section -->
                <div class="section <?= $active_section == 'services' ? 'active' : '' ?>" id="services-section">
                    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                        <h1 class="h2">Services Management</h1>
                    </div>

                    <!-- Add/Edit Service Form -->
                    <div class="card mb-4">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0"><?= isset($_GET['edit']) ? 'Edit Service' : 'Add New Service' ?></h5>
                        </div>
                        <div class="card-body">
                            <form method="post">
                                <?php if(isset($_GET['edit'])):
                                    $editId = intval($_GET['edit']);
                                    $editQuery = mysqli_query($connect, "SELECT * FROM services WHERE id = $editId");
                                    $editData = mysqli_fetch_assoc($editQuery);
                                ?>
                                    <input type="hidden" name="id" value="<?= $editData['id'] ?>">
                                <?php endif; ?>

                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label for="name" class="form-label">Service Name</label>
                                        <input type="text" class="form-control" id="name" name="name"
                                            value="<?= isset($editData) ? htmlspecialchars($editData['name']) : '' ?>" required>
                                    </div>
                                    <div class="col-md-3">
                                        <label for="fee" class="form-label">Fee (₱)</label>
                                        <input type="number" step="0.01" class="form-control" id="fee" name="fee"
                                            value="<?= isset($editData) ? $editData['fee'] : '' ?>" required>
                                    </div>
                                    <div class="col-md-3">
                                        <label for="status" class="form-label">Status</label>
                                        <select class="form-select" id="status" name="status" required>
                                            <option value="available" <?= (isset($editData) && $editData['status'] == 'available') ? 'selected' : '' ?>>Available</option>
                                            <option value="not_available" <?= (isset($editData) && $editData['status'] == 'not_available') ? 'selected' : '' ?>>Not Available</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="description" class="form-label">Description</label>
                                    <input type="text" class="form-control" id="description" name="description"
                                        value="<?= isset($editData) ? htmlspecialchars($editData['description']) : '' ?>" required>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label for="duration" class="form-label">Duration</label>
                                        <input type="text" class="form-control" id="duration" name="duration"
                                            value="<?= isset($editData) ? htmlspecialchars($editData['duration']) : '' ?>" required>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="requirements" class="form-label">Requirements (One per line)</label>
                                    <textarea class="form-control" id="requirements" name="requirements"><?= isset($editData) ? htmlspecialchars($editData['requirements']) : '' ?></textarea>
                                </div>

                                <button type="submit" name="<?= isset($_GET['edit']) ? 'update_service' : 'add_service' ?>" class="btn btn-accent">
                                    <i class="fas fa-save me-2"></i><?= isset($_GET['edit']) ? 'Update Service' : 'Add Service' ?>
                                </button>

                                <?php if(isset($_GET['edit'])): ?>
                                    <a href="admin.php?section=services" class="btn btn-secondary ms-2">
                                        <i class="fas fa-times me-2"></i>Cancel
                                    </a>
                                <?php endif; ?>
                            </form>
                        </div>
                    </div>

                    <!-- Services List -->
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Current Services</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Name</th>
                                            <th>Description</th>
                                            <th>Fee</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        mysqli_data_seek($services, 0);
                                        while($service = mysqli_fetch_assoc($services)): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($service['name']) ?></td>
                                            <td><?= htmlspecialchars($service['description']) ?></td>
                                            <td>₱<?= number_format($service['fee'], 2) ?></td>
                                            <td>
                                                <span class="status-<?= $service['status'] ?>">
                                                    <?= ucfirst(str_replace('_', ' ', $service['status'])) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <a href="admin.php?section=services&edit=<?= $service['id'] ?>" class="btn btn-sm btn-accent">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="admin.php?section=services&delete=<?= $service['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this service?')">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="section <?= $active_section == 'reservations' ? 'active' : '' ?>" id="reservations-section">
                    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Reservations Management</h1>
                </div>

    <!-- Search and Filter Section -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0"><i class="fas fa-filter me-2"></i>Filter Reservations</h5>
        </div>
        <div class="card-body">
            <form method="get" class="row g-3">
                <input type="hidden" name="section" value="reservations">
                <div class="col-md-4">
                    <label for="status_filter" class="form-label">Status</label>
                    <select class="form-select" id="status_filter" name="status_filter">
                        <option value="">All Statuses</option>
                        <option value="Pending" <?= ($_GET['status_filter'] ?? '') == 'Pending' ? 'selected' : '' ?>>Pending</option>
                        <option value="Accepted" <?= ($_GET['status_filter'] ?? '') == 'Accepted' ? 'selected' : '' ?>>Accepted</option>
                        <option value="Cancelled" <?= ($_GET['status_filter'] ?? '') == 'Cancelled' ? 'selected' : '' ?>>Cancelled</option>
                        <option value="Completed" <?= ($_GET['status_filter'] ?? '') == 'Completed' ? 'selected' : '' ?>>Completed</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="date_filter" class="form-label">Date</label>
                    <input type="date" class="form-control" id="date_filter" name="date_filter"
                           value="<?= $_GET['date_filter'] ?? '' ?>">
                </div>
                <div class="col-md-4">
                    <label for="search_reservation" class="form-label">Search</label>
                    <div class="input-group">
                        <input type="text" class="form-control" id="search_reservation" name="search_reservation"
                               placeholder="Client, pet, or service..."
                               value="<?= $_GET['search_reservation'] ?? '' ?>">
                        <button type="submit" class="btn btn-accent">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Active Reservations -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0"><i class="fas fa-calendar-check me-2"></i>Active Reservations</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th></th>
                            <th>ID</th>
                            <th>Client</th>
                            <th>Assigned To</th>
                            <th>Date & Time</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // Build the query with filters
                        $reservationQuery = "SELECT * FROM reservations WHERE status != 'Completed'";

                        if(isset($_GET['status_filter']) && !empty($_GET['status_filter'])) {
                            $status = mysqli_real_escape_string($connect, $_GET['status_filter']);
                            $reservationQuery .= " AND status = '$status'";
                        }

                        if(isset($_GET['date_filter']) && !empty($_GET['date_filter'])) {
                            $date = mysqli_real_escape_string($connect, $_GET['date_filter']);
                            $reservationQuery .= " AND appointment_date = '$date'";
                        }

                        if(isset($_GET['search_reservation']) && !empty($_GET['search_reservation'])) {
                            $search = mysqli_real_escape_string($connect, $_GET['search_reservation']);
                            $searchLower = strtolower($search);
                            $reservationQuery .= " AND (LOWER(fname) LIKE '%$searchLower%'
                                                  OR LOWER(lname) LIKE '%$searchLower%'
                                                  OR LOWER(pet_name) LIKE '%$searchLower%'
                                                  OR LOWER(service) LIKE '%$searchLower%')";
                        }

                        $reservationQuery .= " ORDER BY appointment_date DESC";
                        $reservations = mysqli_query($connect, $reservationQuery);

                        while ($row = mysqli_fetch_assoc($reservations)):
                            $statusClass = strtolower($row['status']);
                        ?>
                        <tr data-id="<?= $row['id'] ?>">
                            <td>
                                <button class="btn btn-sm btn-outline-primary toggle-details"
                                        data-bs-toggle="collapse"
                                        data-bs-target="#details-<?= $row['id'] ?>">
                                    <i class="fas fa-chevron-down"></i>
                                </button>
                            </td>
                            <td><?= $row['id'] ?></td>
                            <td>
                                <strong><?= htmlspecialchars($row['fname'] . ' ' . $row['lname']) ?></strong><br>
                            </td>

                            <!-- In the table rows -->
<td>
    <?php
    $assignmentQuery = "SELECT tm.id, tm.first_name, tm.last_name
                       FROM team_assignments ta
                       JOIN team_members tm ON ta.team_member_id = tm.id
                       WHERE ta.reservation_id = {$row['id']}";
    $assignmentResult = mysqli_query($connect, $assignmentQuery);

    if ($assignmentResult && mysqli_num_rows($assignmentResult)) {
        $assigned = mysqli_fetch_assoc($assignmentResult);
        echo '<span class="badge bg-success">'.htmlspecialchars($assigned['first_name'].' '.$assigned['last_name']).'</span>';

        // Add reassignment dropdown
        echo '<div class="mt-2">
                <select class="form-select form-select-sm reassign-select"
                        data-reservation="'.$row['id'].'"
                        style="width: 150px;">
                    <option value="">Reassign to...</option>';

        $teamQuery = "SELECT id, first_name, last_name FROM team_members WHERE status = 'active'";
        $teamResult = mysqli_query($connect, $teamQuery);
        while ($member = mysqli_fetch_assoc($teamResult)) {
            $selected = $member['id'] == $assigned['id'] ? 'selected' : '';
            echo '<option value="'.$member['id'].'" '.$selected.'>'
                .htmlspecialchars($member['first_name'].' '.$member['last_name'])
                .'</option>';
        }

        echo '</select>
              </div>';
    } else {
        echo '<span class="badge bg-warning text-dark">Unassigned</span>';

        // Add assignment dropdown
        echo '<div class="mt-2">
                <select class="form-select form-select-sm assign-select"
                        data-reservation="'.$row['id'].'"
                        style="width: 150px;">
                    <option value="">Assign to...</option>';

        $teamQuery = "SELECT id, first_name, last_name FROM team_members WHERE status = 'active'";
        $teamResult = mysqli_query($connect, $teamQuery);
        while ($member = mysqli_fetch_assoc($teamResult)) {
            echo '<option value="'.$member['id'].'">'
                .htmlspecialchars($member['first_name'].' '.$member['last_name'])
                .'</option>';
        }

        echo '</select>
              </div>';
    }
    ?>
</td>
                            <td>
                                <?= date('M j, Y', strtotime($row['appointment_date'])) ?><br>
                                <small><?= $row['appointment_time'] ?></small>
                            </td>
                            <td>
                                <span class="badge bg-<?= $statusClass == 'pending' ? 'warning' :
                                                       ($statusClass == 'accepted' ? 'success' :
                                                       ($statusClass == 'completed' ? 'info' : 'danger')) ?>">
                                    <?= $row['status'] ?>
                                </span>
                            </td>
                            <td>
                                <form method="post" class="d-flex">
                                    <input type="hidden" name="reservation_id" value="<?= $row['id'] ?>">
                                    <select name="status" class="form-select form-select-sm me-2" style="width: 120px;">
                                        <option value="Pending" <?= $row['status'] == 'Pending' ? 'selected' : '' ?>>Pending</option>
                                        <option value="Accepted" <?= $row['status'] == 'Accepted' ? 'selected' : '' ?>>Accepted</option>
                                        <option value="Cancelled" <?= $row['status'] == 'Cancelled' ? 'selected' : '' ?>>Cancelled</option>
                                        <option value="Completed" <?= $row['status'] == 'Completed' ? 'selected' : '' ?>>Completed</option>
                                    </select>
                                    <button type="submit" name="update_status" class="btn btn-sm btn-accent me-2" style="width: 50px;">
                                        <i class="fas fa-save"></i>
                                    </button>
                                    <button type="submit" name="delete_reservation" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this reservation?')">
                                        <i class="fas fa-trash"></i> Delete
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <tr class="collapse" id="details-<?= $row['id'] ?>">
                            <td colspan="8">
                                <div class="p-3 bg-light rounded">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <h5>Client Details</h5>
                                            <p><strong>Full Name:</strong> <?= htmlspecialchars($row['fname'] . ' ' . $row['lname']) ?></p>
                                            <p><strong>Email:</strong> <?= htmlspecialchars($row['email']) ?></p>
                                            <p><strong>Phone:</strong> <?= htmlspecialchars($row['phone'] ?? 'N/A') ?></p>
                                        </div>
                                        <div class="col-md-6">
                                            <h5>Pet Details</h5>
                                            <p><strong>Pet Name:</strong> <?= htmlspecialchars($row['pet_name']) ?></p>
                                            <p><strong>Pet Type:</strong> <?= htmlspecialchars($row['pet_type']) ?></p>
                                            <p><strong>Pet Breed:</strong> <?= htmlspecialchars($row['pet_breed'] ?? 'N/A') ?></p>
                                        </div>
                                    </div>
                                    <div class="row mt-3">
                                        <div class="col-md-6">
                                            <h5>Reservation Details</h5>
                                            <p><strong>Service:</strong> <?= htmlspecialchars($row['service']) ?></p>
                                            <p><strong>Date:</strong> <?= date('F j, Y', strtotime($row['appointment_date'])) ?></p>
                                            <p><strong>Time:</strong> <?= $row['appointment_time'] ?></p>
                                            <p><strong>Status:</strong>
                                                <span class="badge bg-<?= $statusClass == 'pending' ? 'warning' :
                                                                       ($statusClass == 'accepted' ? 'success' :
                                                                       ($statusClass == 'completed' ? 'info' : 'danger')) ?>">
                                                    <?= $row['status'] ?>
                                                </span>
                                            </p>
                                        </div>
                                        <div class="col-md-6">
                                            <h5>Client Requests & Notes</h5>
                                            <?php if(!empty($row['requests'])): ?>
                                                <div class="alert alert-info">
                                                    <?= nl2br(htmlspecialchars($row['requests'])) ?>
                                                </div>
                                            <?php else: ?>
                                                <p class="text-muted">No special requests or notes provided.</p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Completed Reservations (Collapsible Section) -->
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">
                <button class="btn btn-link" type="button" data-bs-toggle="collapse" data-bs-target="#completedReservations">
                    <i class="fas fa-history me-2"></i>Completed Reservations
                </button>
            </h5>
        </div>
        <div id="completedReservations" class="collapse">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th></th>
                                <th>ID</th>
                                <th>Client</th>
                                <th>Pet</th>
                                <th>Service</th>
                                <th>Date Completed</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $completedQuery = "SELECT * FROM reservations WHERE status = 'Completed'";

                            if(isset($_GET['date_filter']) && !empty($_GET['date_filter'])) {
                                $date = mysqli_real_escape_string($connect, $_GET['date_filter']);
                                $completedQuery .= " AND appointment_date = '$date'";
                            }

                            if(isset($_GET['search_reservation']) && !empty($_GET['search_reservation'])) {
                                $search = mysqli_real_escape_string($connect, $_GET['search_reservation']);
                                $searchLower = strtolower($search);
                                $completedQuery .= " AND (LOWER(fname) LIKE '%$searchLower%'
                                                      OR LOWER(lname) LIKE '%$searchLower%'
                                                      OR LOWER(pet_name) LIKE '%$searchLower%'
                                                      OR LOWER(service) LIKE '%$searchLower%')";
                            }

                            $completedQuery .= " ORDER BY appointment_date DESC";
                            $completedReservations = mysqli_query($connect, $completedQuery);

                            while ($row = mysqli_fetch_assoc($completedReservations)): ?>
                            <tr data-id="<?= $row['id'] ?>">
                                <td>
                                    <button class="btn btn-sm btn-outline-primary toggle-details"
                                            data-bs-toggle="collapse"
                                            data-bs-target="#completed-details-<?= $row['id'] ?>">
                                        <i class="fas fa-chevron-down"></i>
                                    </button>
                                </td>
                                <td><?= $row['id'] ?></td>
                                <td>
                                    <strong><?= htmlspecialchars($row['fname'] . ' ' . $row['lname']) ?></strong><br>
                                    <small><?= htmlspecialchars($row['email']) ?></small>
                                </td>
                                <td>
                                    <?= htmlspecialchars($row['pet_name']) ?><br>
                                    <small><?= htmlspecialchars($row['pet_type']) ?></small>
                                </td>
                                <td><?= htmlspecialchars($row['service']) ?></td>
                                <td>
                                    <?= date('M j, Y', strtotime($row['appointment_date'])) ?><br>
                                    <small><?= $row['appointment_time'] ?></small>
                                </td>
                                <td>
                                    <form method="post" class="d-flex">
                                        <input type="hidden" name="reservation_id" value="<?= $row['id'] ?>">
                                        <select name="status" class="form-select form-select-sm me-2" style="width: 120px;">
                                            <option value="Pending">Pending</option>
                                            <option value="Accepted">Accepted</option>
                                            <option value="Completed" selected>Completed</option>
                                            <option value="Cancelled">Cancelled</option>
                                        </select>
                                        <button type="submit" name="update_status" class="btn btn-sm btn-accent">
                                            <i class="fas fa-save"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <tr class="collapse" id="completed-details-<?= $row['id'] ?>">
                                <td colspan="7">
                                    <div class="p-3 bg-light rounded">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <h5>Client Details</h5>
                                                <p><strong>Full Name:</strong> <?= htmlspecialchars($row['fname'] . ' ' . $row['lname']) ?></p>
                                                <p><strong>Email:</strong> <?= htmlspecialchars($row['email']) ?></p>
                                                <p><strong>Phone:</strong> <?= htmlspecialchars($row['phone'] ?? 'N/A') ?></p>
                                                <p><strong>Address:</strong> <?= htmlspecialchars($row['address'] ?? 'N/A') ?></p>
                                            </div>
                                            <div class="col-md-6">
                                                <h5>Pet Details</h5>
                                                <p><strong>Pet Name:</strong> <?= htmlspecialchars($row['pet_name']) ?></p>
                                                <p><strong>Pet Type:</strong> <?= htmlspecialchars($row['pet_type']) ?></p>
                                                <p><strong>Pet Breed:</strong> <?= htmlspecialchars($row['pet_breed'] ?? 'N/A') ?></p>
                                            </div>
                                        </div>
                                        <div class="row mt-3">
                                            <div class="col-md-6">
                                                <h5>Reservation Details</h5>
                                                <p><strong>Service:</strong> <?= htmlspecialchars($row['service']) ?></p>
                                                <p><strong>Date:</strong> <?= date('F j, Y', strtotime($row['appointment_date'])) ?></p>
                                                <p><strong>Time:</strong> <?= $row['appointment_time'] ?></p>
                                                <p><strong>Status:</strong>
                                                    <span class="badge bg-info">
                                                        <?= $row['status'] ?>
                                                    </span>
                                                </p>
                                            </div>
                                            <div class="col-md-6">
                                                <h5>Client Requests & Notes</h5>
                                                <?php if(!empty($row['requests'])): ?>
                                                    <div class="alert alert-info">
                                                        <?= nl2br(htmlspecialchars($row['requests'])) ?>
                                                    </div>
                                                <?php else: ?>
                                                    <p class="text-muted">No special requests or notes provided.</p>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

                <!-- Unavailable Dates Section -->
                <div class="section <?= $active_section == 'unavailable' ? 'active' : '' ?>" id="unavailable-section">
                    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                        <h1 class="h2">Unavailable Dates Management</h1>
                    </div>

                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-calendar-times me-2"></i>Unavailable Dates</h5>
                        </div>
                        <div class="card-body">
                            <form method="post" class="row g-3 mb-4">
                                <div class="col-md-8">
                                    <label for="unavailable_date" class="form-label">Add Unavailable Date</label>
                                    <input type="date" class="form-control" id="unavailable_date" name="unavailable_date" required>
                                </div>
                                <div class="col-md-4 d-flex align-items-end">
                                    <button type="submit" name="add_unavailable" class="btn btn-accent">
                                        <i class="fas fa-plus me-2"></i>Add Date
                                    </button>
                                </div>
                            </form>

                            <div class="list-group">
    <?php
    mysqli_data_seek($unavailableDates, 0);
    while ($row = mysqli_fetch_assoc($unavailableDates)): ?>
    <div class="list-group-item d-flex justify-content-between align-items-center">
        <span><?= date('F j, Y', strtotime($row['date'])) ?></span>
        <div>
            <span class="badge bg-danger me-2">Unavailable</span>
            <a href="admin.php?section=unavailable&delete_date=<?= $row['id'] ?>"
               class="btn btn-sm btn-danger"
               onclick="return confirm('Are you sure you want to delete this date?')">
                <i class="fas fa-trash"></i>
            </a>
        </div>
    </div>
    <?php endwhile; ?>
</div>
                        </div>
                    </div>
                </div>

                <!-- Team Members Section -->
                <div class="section <?= $active_section == 'team' ? 'active' : '' ?>" id="team-section">
                    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                        <h1 class="h2">Team Members Management</h1>
                    </div>

                    <!-- Add/Edit Team Member Form -->
                    <div class="card mb-4">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0"><?= isset($_GET['edit_team']) ? 'Edit Team Member' : 'Add New Team Member' ?></h5>
                        </div>
                        <div class="card-body">
                            <form method="post" enctype="multipart/form-data">
                                <?php if(isset($_GET['edit_team'])):
                                    $editId = intval($_GET['edit_team']);
                                    $editQuery = mysqli_query($connect, "SELECT * FROM team_members WHERE id = $editId");
                                    $editData = mysqli_fetch_assoc($editQuery);
                                ?>
                                    <input type="hidden" name="id" value="<?= $editData['id'] ?>">
                                    <input type="hidden" name="old_image" value="<?= $editData['image'] ?>">
                                <?php endif; ?>

                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label for="first_name" class="form-label">First Name</label>
                                        <input type="text" class="form-control" id="first_name" name="first_name"
                                            value="<?= isset($editData) ? htmlspecialchars($editData['first_name']) : '' ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="last_name" class="form-label">Last Name</label>
                                        <input type="text" class="form-control" id="last_name" name="last_name"
                                            value="<?= isset($editData) ? htmlspecialchars($editData['last_name']) : '' ?>" required>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="image" class="form-label">Profile Image</label>
                                    <input type="file" class="form-control" id="image" name="image" accept="image/*">
                                    <?php if(isset($editData) && !empty($editData['image'])): ?>
                                        <div class="mt-2">
                                            <img src="<?= $editData['image'] ?>" alt="Current Image" style="max-width: 150px; max-height: 150px;" class="img-thumbnail">
                                            <div class="form-check mt-2">
                                                <input class="form-check-input" type="checkbox" id="remove_image" name="remove_image">
                                                <label class="form-check-label" for="remove_image">
                                                    Remove current image
                                                </label>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label for="position" class="form-label">Specialization</label>
                                        <select class="form-select" id="specialization" name="specialization" required>
                                            <option value="">Select Specialization</option>
                                            <option value="general" <?= (isset($editData) && $editData['specialization'] == 'general') ? 'selected' : '' ?>>General Practitioner</option>
                                            <option value="dermatologist" <?= (isset($editData) && $editData['specialization'] == 'dermatologist') ? 'selected' : '' ?>>Vet Dermatologist</option>
                                            <option value="surgery" <?= (isset($editData) && $editData['specialization'] == 'surgery') ? 'selected' : '' ?>>Vet Surgeon</option>
                                            <option value="dental"<?= (isset($editData) && $editData['specialization'] == 'dental') ? 'selected' : '' ?>>Vet Dentist</option>
                                            <option value="trainer" <?= (isset($editData) && $editData['specialization'] == 'trainer') ? 'selected' : '' ?>>Behavior Specialist/Trainer</option>
                                            <option value="therapist" <?= (isset($editData) && $editData['specialization'] == 'therapist') ? 'selected' : '' ?>>Rehabilitation Therapist</option>
                                            <option value="groomer" <?= (isset($editData) && $editData['specialization'] == 'groomer') ? 'selected' : '' ?>>Pet Groomer</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="bio" class="form-label">Bio/Description</label>
                                    <textarea class="form-control" id="bio" name="bio"><?= isset($editData) ? htmlspecialchars($editData['bio']) : '' ?></textarea>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label for="email" class="form-label">Email</label>
                                        <input type="email" class="form-control" id="email" name="email"
                                            value="<?= isset($editData) ? htmlspecialchars($editData['email']) : '' ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="phone" class="form-label">Phone</label>
                                        <input type="tel" class="form-control" id="phone" name="phone"
                                            value="<?= isset($editData) ? htmlspecialchars($editData['phone']) : '' ?>">
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label for="join_date" class="form-label">Join Date</label>
                                        <input type="date" class="form-control" id="join_date" name="join_date"
                                            value="<?= isset($editData) ? $editData['join_date'] : date('Y-m-d') ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="status" class="form-label">Status</label>
                                        <select class="form-select" id="status" name="status" required>
                                            <option value="active" <?= (isset($editData) && $editData['status'] == 'active') ? 'selected' : '' ?>>Active</option>
                                            <option value="inactive" <?= (isset($editData) && $editData['status'] == 'inactive') ? 'selected' : '' ?>>Inactive</option>
                                        </select>
                                    </div>
                                </div>

                                <button type="submit" name="<?= isset($_GET['edit_team']) ? 'update_team_member' : 'add_team_member' ?>" class="btn btn-accent">
                                    <i class="fas fa-save me-2"></i><?= isset($_GET['edit_team']) ? 'Update Team Member' : 'Add Team Member' ?>
                                </button>

                                <?php if(isset($_GET['edit_team'])): ?>
                                    <a href="admin.php?section=team" class="btn btn-secondary ms-2">
                                        <i class="fas fa-times me-2"></i>Cancel
                                    </a>
                                <?php endif; ?>
                            </form>
                        </div>
                    </div>

                    <!-- Team Schedule Section -->
                    <div class="section <?= $active_section == 'schedule' ? 'active' : '' ?>" id="schedule-section">
                        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                            <h1 class="h2">Team Schedule</h1>
                        </div>

                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">View Team Schedule</h5>
                            </div>
                            <div class="card-body text-center">
                                <p class="mb-4">View and manage the complete team schedule with availability information.</p>
                                <a href="view_team_schedule.php" class="btn btn-lg btn-accent">
                                    <i class="fas fa-calendar-alt me-2"></i>Open Team Schedule
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Team Members List -->
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Current Team Members</h5>
                        </div>
                        <div class="card-body">
                            <?php if(isset($info)): ?>
                                <div class="alert alert-info"><?= $info ?></div>
                            <?php elseif(isset($error)): ?>
                                <div class="alert alert-danger"><?= $error ?></div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Image</th>
                                                <th>Name</th>
                                                <th>Specialization</th>
                                                <th>Contact</th>
                                                <th>Join Date</th>
                                                <th>Status</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if(!empty($teamMembers)): ?>
                                                <?php foreach ($teamMembers as $member):
                                                    $defaultImage = 'assets/images/default-profile.jpg';
                                                    $imageSrc = !empty($member['image']) ? htmlspecialchars($member['image']) : $defaultImage;
                                                    $fullName = htmlspecialchars(
                                                        (!empty($member['first_name']) ? $member['first_name'] . ' ' : '') .
                                                        (!empty($member['last_name']) ? $member['last_name'] : '')
                                                    );
                                                ?>
                                                <tr>
                                                    <td>
                                                        <img src="<?= $imageSrc ?>"
                                                             alt="<?= $fullName ?: 'Team Member' ?>"
                                                             class="team-member-img">
                                                    </td>
                                                    <td>
                                                        <strong><?= $fullName ?: 'Unknown' ?></strong>
                                                        <?php if(!empty($member['bio'])): ?>
                                                            <br><small class="text-muted"><?= substr(htmlspecialchars($member['bio']), 0, 50) ?>...</small>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><?= !empty($member['specialization']) ? htmlspecialchars($member['specialization']) : 'N/A' ?></td>
                                                    <td>
                                                        <?= !empty($member['email']) ? htmlspecialchars($member['email']) : 'N/A' ?><br>
                                                        <?= !empty($member['phone']) ? htmlspecialchars($member['phone']) : 'N/A' ?>
                                                    </td>
                                                    <td>
                                                        <?= !empty($member['join_date']) ? date('M j, Y', strtotime($member['join_date'])) : 'N/A' ?>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-<?= (!empty($member['status']) && $member['status'] == 'active') ? 'success' : 'secondary' ?>">
                                                            <?= !empty($member['status']) ? ucfirst($member['status']) : 'Unknown' ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <?php if(!empty($member['id'])): ?>
                                                            <a href="admin.php?section=team&edit_team=<?= $member['id'] ?>" class="btn btn-sm btn-accent">
                                                                <i class="fas fa-edit"></i>
                                                            </a>
                                                            <a href="admin.php?section=team&delete_team=<?= $member['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this team member?')">
                                                                <i class="fas fa-trash"></i>
                                                            </a>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <tr>
                                                    <td colspan="8" class="text-center">No team members found</td>
                                                </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
<?php endif; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Focus on first input when editing
        <?php if(isset($_GET['edit'])): ?>
            document.getElementById('name').focus();
        <?php endif; ?>
        <?php if(isset($_GET['edit_team'])): ?>
            document.getElementById('first_name').focus();
        <?php endif; ?>

        // Function to navigate to search result
        function navigateToResult(type, id) {
            let section = type + 's'; // Convert to plural (service -> services)
            window.location.href = `admin.php?section=${section}&highlight=${id}`;
        }

        // Highlight the searched item
        document.addEventListener('DOMContentLoaded', function() {
            const urlParams = new URLSearchParams(window.location.search);
            const highlightId = urlParams.get('highlight');

            if(highlightId) {
                const element = document.querySelector(`[data-id="${highlightId}"]`);
                if(element) {
                    element.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    element.classList.add('highlight');

                    // Remove highlight after 3 seconds
                    setTimeout(() => {
                        element.classList.remove('highlight');
                    }, 3000);
                }
            }

            // Focus on search input when search results are shown
            if(urlParams.has('search')) {
                document.getElementById('search_term').focus();
            }
        });

        function setupSearchInput() {
    const searchInput = document.getElementById('search_term');
    const searchResults = document.querySelector('.search-results');

    // Show/hide results when typing
    searchInput.addEventListener('input', function() {
        if(this.value.length > 0) {
            searchResults.classList.add('active');
        } else {
            searchResults.classList.remove('active');
        }
    });

    // Hide results when clicking outside
    document.addEventListener('click', function(e) {
        if(!searchInput.contains(e.target) && !searchResults.contains(e.target)) {
            searchResults.classList.remove('active');
        }
    });
}

document.addEventListener('DOMContentLoaded', function() {
    setupSearchInput();
    // [Rest of your existing DOMContentLoaded code]
});

// Rotate chevron icon when expanding/collapsing details
    document.addEventListener('DOMContentLoaded', function() {
        const toggleButtons = document.querySelectorAll('.toggle-details');

        toggleButtons.forEach(button => {
            button.addEventListener('click', function() {
                const icon = this.querySelector('i');
                if (icon.classList.contains('fa-chevron-down')) {
                    icon.classList.remove('fa-chevron-down');
                    icon.classList.add('fa-chevron-up');
                } else {
                    icon.classList.remove('fa-chevron-up');
                    icon.classList.add('fa-chevron-down');
                }
            });
        });

        // Automatically expand if URL has highlight parameter
        const urlParams = new URLSearchParams(window.location.search);
        const highlightId = urlParams.get('highlight');

        if(highlightId) {
            const element = document.querySelector(`[data-id="${highlightId}"]`);
            if(element) {
                const toggleBtn = element.querySelector('.toggle-details');
                if(toggleBtn) {
                    toggleBtn.click();
                    element.scrollIntoView({ behavior: 'smooth', block: 'center' });

                    // Add highlight effect
                    element.style.backgroundColor = '#fffde7';
                    setTimeout(() => {
                        element.style.backgroundColor = '';
                    }, 3000);
                }
            }
        }
    });

// Team assignment/reassignment functionality
$(document).on('change', '.assign-select, .reassign-select', function() {
    const reservationId = $(this).data('reservation');
    const teamMemberId = $(this).val();
    const isReassign = $(this).hasClass('reassign-select');

    if (!teamMemberId) return;

    $.ajax({
        url: 'handle_assignment.php',
        method: 'POST',
        data: {
            reservation_id: reservationId,
            team_member_id: teamMemberId,
            action: isReassign ? 'reassign' : 'assign'
        },
        success: function(response) {
            try {
                const data = typeof response === 'string' ? JSON.parse(response) : response;
                if (data.success) {
                    Swal.fire({
                        title: 'Success',
                        text: data.message,
                        icon: 'success',
                        confirmButtonColor: '#ab52cd'
                    }).then(() => {
                        location.reload();
                    });
                } else {
                    showError(data.message);
                }
            } catch (e) {
                showError('Invalid server response');
            }
        },
        error: function(xhr, status, error) {
            showError('AJAX Error: ' + error);
        }
    });
});

function showError(message) {
    Swal.fire({
        title: 'Error',
        text: message,
        icon: 'error',
        confirmButtonColor: '#ab52cd'
    });
}

// Schedule viewer code removed - now using direct link to view_team_schedule.php
    </script>
</body>
</html>

<?php
// Helper function to highlight search keywords
function highlightKeywords($text, $keyword) {
    if(empty($keyword)) return htmlspecialchars($text);

    $pattern = '/('.preg_quote($keyword, '/').')/i';
    return preg_replace($pattern, '<span class="highlight">$1</span>', htmlspecialchars($text));
}
?>
