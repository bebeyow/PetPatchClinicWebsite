<?php
session_start();
include "connect.php";

// Check for remember me cookie
if (!isset($_SESSION['user_id']) && isset($_COOKIE['remember_token'])) {
    $token = $_COOKIE['remember_token'];
    
    $query = "SELECT user_id, username, email FROM user WHERE remember_token = ? AND token_expiry > NOW()";
    $stmt = mysqli_prepare($connect, $query);
    mysqli_stmt_bind_param($stmt, "s", $token);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if ($result && mysqli_num_rows($result) > 0) {
        $user = mysqli_fetch_assoc($result);
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['email'] = $user['email'];
    }
}

// Secure way to get user ID
$userId = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 0;

$name = 'Guest'; 
$email = 'Not Available';
$reservations = [];

if($userId) {
    // Use prepared statement for security
    $stmt = $connect->prepare("SELECT username, email FROM user WHERE user_id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $name = htmlspecialchars($row['username'], ENT_QUOTES, 'UTF-8');
        $email = htmlspecialchars($row['email'], ENT_QUOTES, 'UTF-8');
    }
}

$resStmt = $connect->prepare("SELECT r.*, s.fee 
                             FROM reservations r 
                             LEFT JOIN services s ON r.service = s.name 
                             WHERE r.email = ?");
$resStmt->bind_param("s", $email);
$resStmt->execute();
$resQuery = $resStmt->get_result();

if($resQuery && $resQuery->num_rows > 0) {
    while ($row = $resQuery->fetch_assoc()) {
        $reservations[] = $row;
    } 
}

// Get reservations - active (pending/confirmed) and completed (status = 'Completed')
$activeReservations = [];
$acceptedReservations = [];
$completedReservations = [];

if($userId) {
    // Get active reservations (not completed)
    $activeStmt = $connect->prepare("SELECT r.*, s.fee 
                                   FROM reservations r 
                                   LEFT JOIN services s ON r.service = s.name 
                                   WHERE r.email = ? AND r.status != 'Completed'");
    $activeStmt->bind_param("s", $email);
    $activeStmt->execute();
    $activeQuery = $activeStmt->get_result();

    if($activeQuery && $activeQuery->num_rows > 0) {
        while ($row = $activeQuery->fetch_assoc()) {
            $activeReservations[] = $row;
        }
    }

    $acceptedStmt = $connect->prepare("SELECT r.*, s.fee
                                    FROM reservations r
                                    LEFT JOIN services s ON r.service = s.name
                                    WHERE r.email = ? AND r.status = 'Accepted'");
    $acceptedStmt->bind_param("s", $email);
    $acceptedStmt->execute();
    $acceptedQuery = $acceptedStmt->get_result();

    if($acceptedQuery && $acceptedQuery->num_rows > 0) {
        while ($row = $acceptedQuery->fetch_assoc()) {
            $acceptedReservations[] = $row;
        }
    }

    // Get completed reservations
    $completedStmt = $connect->prepare("SELECT r.*, s.fee 
                                      FROM reservations r 
                                      LEFT JOIN services s ON r.service = s.name 
                                      WHERE r.email = ? AND r.status = 'Completed'");
    $completedStmt->bind_param("s", $email);
    $completedStmt->execute();
    $completedQuery = $completedStmt->get_result();

    if($completedQuery && $completedQuery->num_rows > 0) {
        while ($row = $completedQuery->fetch_assoc()) {
            $completedReservations[] = $row;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pet Patch Clinic</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.6.0/remixicon.css" integrity="sha512-kJlvECunwXftkPwyvHbclArO8wszgBGisiLeuDFwNM8ws+wKIw0sv1os3ClWZOcrEB2eRXULYUsm8OVRGJKwGA==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.lordicon.com/lordicon.js"></script>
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
        }
 
        body {
    font-family: 'Poppins', sans-serif;
    display: flex;
    flex-direction: column;
    align-items: center;
    min-height: 100vh;
    background: linear-gradient(135deg, #f5f7fa 0%, #f8f8f8 100%);
    color: var(--dark);
        }
 
        header {
                width: 100%;
                position: fixed;
                top: 0;
                left: 0;
                background: linear-gradient(to right, #ab52cd, #ee6cb9);
                color: white;
                padding: 5px 20px;
                z-index: 100;
        }

        #sidebar {
            position: fixed;
            top: 0;
            left: -300px;
            width: 300px;
            height: 100%;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            box-shadow: 2px 0 15px rgba(0, 0, 0, 0.1);
            padding: 25px;
            transition: 0.3s ease-out;
            z-index: 999;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
        }

        #sidebar.active {
            left: 0;
        }

        #sidebar button {
            position: absolute;
            top: 20px;
            right: 20px;
            font-size: 24px;
            background: none;
            border: none;
            cursor: pointer;
            color: var(--dark);
            transition: transform 0.3s;
        }

        #sidebar button:hover {
            transform: rotate(90deg);
        }

        .user {
            position: fixed;
            top: 20px;
            width: 100px;
            height: 100px;
            background-color: white;
            border: 3px solid var(--secondary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1000;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .user:hover {
            transform: scale(1.1);
            box-shadow: 0 6px 20px rgba(0,0,0,0.15);
        }

        .user-nav {
            display: flex;
            justify-items: center;
            margin-left: 20px;
        }

        .user-info {
            background: rgba(0,0,0,0.05);
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            text-align: center;
            width: 100%;
            justify-items: center;
        }

        .user-info p {
            margin: 10px 0;
            word-break: break-word;
        }

        .user-info p:first-child {
            color: var(--primary);
            font-weight: 600;
        }

        .user-email {
            font-size: 14px;
            color: var(--dark);
            background: rgba(255,255,255,0.7);
            padding: 8px;
            border-radius: 8px;
            display: inline-block;
        }

        .reservation-count {
            font-weight: 600;
            color: var(--primary);
        }

        .navbar {
            height: 80px;
            padding: 0 30px;
            display: flex;
            align-items: center;
            justify-content: flex-end;
        }

        .nav-links {
            display: flex;
            gap: 25px;
            list-style: none;
            margin: 0;
            padding: 0;
        }

        .nav-links li a {
            color: white;
            font-weight: 600;
            font-size: 18px;
            text-decoration: none;
            padding: 8px 12px;
            border-radius: 8px;
            transition: all 0.3s ease;
            position: relative;
        } 

        .nav-links li a:hover {
            background: rgba(255,255,255,0.2);
        }

        .nav-links li a::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            width: 0;
            height: 2px;
            background: white;
            transition: all 0.3s;
            transform: translateX(-50%);
        }

        .nav-links li a:hover::after {
            width: 70%;
        }
 
        .content {
            display: flex;
            align-items: center;
            flex-direction: column;
            width: 100%;
            margin-top: 120px;
            padding: 20px;
            animation: fadeIn 0.6s ease-out;
        }
 
        .logo {
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .logo img {
            width: min(100%, 450px);
            height: auto;
            transition: transform 0.3s;
        }

        .logo:hover img {
            transform: scale(1.03);
        }
 
        .buttons {
            list-style: none;
            display: flex;
            gap: 30px;
            padding: 0;
            margin: 30px 0;
        }
 
        .button {
            display: inline-block;
            text-decoration: none;
            background: var(--accent);
            color: white;
            padding: 15px 30px;
            border-radius: 12px;
            font-size: 18px;
            font-weight: 600;
            text-align: center;
            transition: all 0.4s ease;
            position: relative;
            overflow: hidden;
            z-index: 1;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            border: none;
            cursor: pointer;
        }

        .button::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: var(--secondary);
            z-index: -1;
            transform: scaleX(0);
            transform-origin: right;
            transition: transform 0.4s ease;
        }

        .button:hover {
            color: white;
            box-shadow: 0 6px 20px rgba(0,0,0,0.15);
        }

        .button:hover::after {
            transform: scaleX(1);
            transform-origin: left;
        }

        .label {
            position: fixed;
            top: 15px;
            left: 10%;
            font-size: 28px;
            color: white;
            font-weight: bold;
            padding: 8px 20px;
            border-radius: 12px;
            background: rgba(255,255,255,0.2);
            backdrop-filter: blur(5px);
            z-index: 999;
        }

        .userName {
            position: fixed;
            left: 45px;
            top: 115px;
            font-size: 12px;
            font-weight: 600;
            color: white;
            background: rgba(0,0,0,0.3);
            padding: 4px 10px;
            border-radius: 20px;
            z-index: 1001;
            transition: all 0.3s ease;
        }

        .reservationBox {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 600px;
            margin-top: 20px;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .reservationBox:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.15);
        }

        .reservationBox h2 {
            color: var(--primary);
            margin-bottom: 20px;
            text-align: center;
            font-size: 24px;
            position: relative;
            padding-bottom: 10px;
        }

        .reservationBox h2::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 3px;
            background: linear-gradient(to right, var(--accent), var(--secondary));
            border-radius: 3px;
        }

        .reservation-entry {
            cursor: pointer;
            transition: all 0.3s;
            padding: 15px;
            margin: 10px 0;
            border-radius: 10px;
            background: rgba(0,0,0,0.03);
            border-left: 4px solid var(--accent);
        }

        .reservation-entry:hover {
            background: rgba(0,0,0,0.05);
            transform: translateX(5px);
        }

        .reservation-entry .summary {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .reservation-entry .summary p {
            margin: 0;
            font-weight: 500;
        }

        .details {
            display: none;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px dashed rgba(0,0,0,0.1);
            animation: fadeIn 0.4s ease-out;
        }

        .details p {
            margin: 8px 0;
            font-size: 15px;
        }

        .no-reservations {
            text-align: center;
            padding: 20px;
            color: var(--dark);
            opacity: 0.7;
        }

        #overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 998;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
        }

        #loading {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: white;
            z-index: 9999;
            display: flex;
            justify-content: center;
            align-items: center;
            flex-direction: column;
        }

        #loading p {
            margin-top: 20px;
            font-weight: 500;
            color: var(--primary);
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @media (max-width: 768px) {
            .logo img {
                width: 280px;
            }
            
            .buttons {
                flex-direction: column;
                gap: 20px;
                width: 100%;
            }
            
            .button {
                width: 100%;
            }
            
            .nav-links {
                gap: 15px;
            }
            
            .nav-links li a {
                font-size: 16px;
                padding: 6px 10px;
            }
            
            .label {
                left: 100px;
                font-size: 22px;
                padding: 6px 15px;
            }
            
            .user {
                width: 50px;
                height: 50px;
            }
            
            .userName {
                left: 35px;
                top: 75px;
            }
            
            .reservationBox {
                padding: 20px 15px;
            }
            
            .reservation-entry .summary {
                flex-direction: column;
                align-items: flex-start;
                gap: 8px;
            }
        }

        .cancel-btn {
    background: var(--danger);
    color: white;
    border: none;
    padding: 8px 16px;
    border-radius: 8px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
}

.cancel-btn:hover {
    background: #d32f2f;
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.15);
}

.completed-section {
            margin-top: 20px;
            background: rgba(0,0,0,0.03);
            padding: 15px;
            border-radius: 12px;
            text-align: center;
        }

        .completed-count {
            font-weight: 600;
            color: var(--primary);
            margin-bottom: 10px;
        }

        .view-completed-btn {
            display: block;
            text-align: center;
            background: var(--success);
            color: white;
            padding: 10px;
            border-radius: 8px;
            text-decoration: none;
            margin-top: 10px;
            transition: all 0.3s;
            font-weight: 500;
        }

        .view-completed-btn:hover {
            background: #388e3c;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }

        /* Modal for completed reservations */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.7);
            z-index: 1001;
            overflow-y: auto;
        }

        .modal-content {
            background: white;
            margin: 5% auto;
            padding: 25px;
            border-radius: 15px;
            width: 90%;
            max-width: 700px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            animation: modalFadeIn 0.4s ease-out;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid rgba(0,0,0,0.1);
        }

        .modal-title {
            color: var(--primary);
            font-size: 22px;
        }

        .close-modal {
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: var(--dark);
        }

        .completed-reservation {
            background: rgba(0,0,0,0.02);
            padding: 15px;
            margin-bottom: 15px;
            border-radius: 10px;
            border-left: 4px solid var(--success);
        }

        .completed-reservation p {
            margin: 5px 0;
        }

        .no-completed {
            text-align: center;
            padding: 20px;
            color: var(--dark);
            opacity: 0.7;
        }

        @keyframes modalFadeIn {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>
    <div id="loading">
        <lord-icon
            src="https://cdn.lordicon.com/xjovhxra.json"
            trigger="loop"
            colors="primary:#ab52cd,secondary:#ee6cb9"
            style="width:100px;height:100px">
        </lord-icon>
        <p>Loading Pet Patch Clinic...</p>
    </div>

    <div id="overlay"></div>
    
    <header>
        <div class="user-side">
            <div class="userName">User</div>
            <div class="user" id="openSidebar">
                <lord-icon
                    src="https://cdn.lordicon.com/rzsnbiaw.json"
                    trigger="hover"
                    colors="primary:#e8308c,secondary:#6c16c7"
                    style="width:80px;height:80px">
                </lord-icon>
            </div>
        </div>
        <nav class="navbar">
            <ul class="nav-links">
                <li><a href="team_members.php">SPECIALISTS</a></li>
                <li><a href="logout.php">LOGOUT</a></li>
            </ul>
        </nav>
    </header>
    
    <div class="label">Dashboard</div>
    
    <div id="sidebar">
        <button id="closeSidebar"><i class="ri-close-large-fill"></i></button>
        <div style="text-align:center;margin-bottom:25px;">
            <lord-icon
                src="https://cdn.lordicon.com/rzsnbiaw.json"
                trigger="hover"
                colors="primary:#e8308c,secondary:#6c16c7"
                style="width:80px;height:80px">
            </lord-icon>
            <h3 style="margin-top:15px;color:var(--primary);"><?php echo $name; ?></h3>
        </div>
        
        <div class="user-info">
            <p>Email:</p>
            <span class="user-email"><?php echo $email; ?></span>
            <p><span class="reservation-count">Active Reservations:</span> <?php echo count($activeReservations); ?></p>
            <p><span class="reservation-count">Accepted Reservation: </span> <?php echo count($acceptedReservations); ?></p>
        </div>

        <div class="completed-section">
            <p><span class="completed-count">Completed Reservations:</span> <?php echo count($completedReservations); ?></p>
            <?php if(count($completedReservations) > 0): ?>
                <a href="#" id="viewCompletedBtn" class="view-completed-btn">
                    View Completed
                </a>
            <?php else: ?>
                <p class="no-completed">No completed reservations yet</p>
            <?php endif; ?>
        </div>

        <a href="reservation.php" style="display:block;text-align:center;background:var(--accent);color:white;padding:12px;border-radius:10px;text-decoration:none;margin-top:auto;transition:all 0.3s;font-weight:500;">
            Make New Reservation
        </a>
    </div>

    <!-- Completed Reservations Modal -->
    <div id="completedModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Completed Reservations</h3>
                <button class="close-modal">&times;</button>
            </div>
            
            <?php if(!empty($completedReservations)): ?>
                <?php foreach($completedReservations as $res): ?>
                    <div class="completed-reservation">
                        <p><strong>Service:</strong> <?= htmlspecialchars($res['service']) ?></p>
                        <p><strong>Date Completed:</strong> <?= htmlspecialchars($res['appointment_date']) ?></p>
                        <p><strong>Time:</strong> <?= htmlspecialchars($res['appointment_time']) ?></p>
                        <p><strong>Pet Name:</strong> <?= htmlspecialchars($res['pet_name'] ?? 'N/A') ?></p>
                        <p><strong>Fee:</strong> ₱<?= isset($res['fee']) ? number_format($res['fee'], 2) : 'Price not available' ?></p>
                        <?php if(isset($res['notes']) && !empty($res['notes'])): ?>
                            <p><strong>Notes:</strong> <?= htmlspecialchars($res['notes']) ?></p>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-completed">
                    <lord-icon
                        src="https://cdn.lordicon.com/wxnxiano.json"
                        trigger="hover"
                        colors="primary:#ab52cd,secondary:#ee6cb9"
                        style="width:80px;height:80px">
                    </lord-icon>
                    <p>No completed reservations found</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="content">
        <div class="logo">
            <img src="logo.png" alt="Pet Patch Clinic Logo">
        </div>
        
        <ul class="buttons">
            <li><a href="reservation.php" class="button">Make Reservation</a></li>
        </ul>
        
     <div class="reservationBox">
        <?php if(!empty($activeReservations)): ?>
            <h2>Your Active Reservations</h2>
            <?php foreach ($activeReservations as $index => $res): ?>
                <div class="reservation-entry" id="reservation-<?= $res['id'] ?>">
                    <div class="summary" onclick="toggleDetails(<?= $index ?>)">
                        <p><strong>Service:</strong> <?= htmlspecialchars($res['service']) ?></p>
                        <p><strong>Date:</strong> <?= htmlspecialchars($res['appointment_date']) ?></p>
                    </div>
                    <div class="details" id="details-<?= $index ?>">
                        <p><strong>Fee:</strong> ₱<?= isset($res['fee']) ? number_format($res['fee'], 2) : 'Price not available' ?></p>
                        <p><strong>Time:</strong> <?= htmlspecialchars($res['appointment_time']) ?></p>
                        <p><strong>Pet Name:</strong> <?= htmlspecialchars($res['pet_name'] ?? 'N/A') ?></p>
                        <p><strong>Status:</strong> 
                            <span style="color: 
                                <?= $res['status'] === 'Confirmed' ? 'var(--success)' : 
                                   ($res['status'] === 'Pending' ? 'var(--warning)' : 'var(--danger)') ?>">
                                <?= htmlspecialchars($res['status']) ?>
                            </span>
                        </p>
                        <?php if(isset($res['notes']) && !empty($res['notes'])): ?>
                            <p><strong>Notes:</strong> <?= htmlspecialchars($res['notes']) ?></p>
                        <?php endif; ?>
                        <div class="cancel-btn-container" style="margin-top: 15px; text-align: right;">
                            <button class="cancel-btn" onclick="cancelReservation(<?= $res['id'] ?>, event)">
                                Cancel Reservation
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="no-reservations">
                <lord-icon
                    src="https://cdn.lordicon.com/wxnxiano.json"
                    trigger="hover"
                    colors="primary:#ab52cd,secondary:#ee6cb9"
                    style="width:80px;height:80px">
                </lord-icon>
                <p>No active reservations found</p>
                <a href="reservation.php" class="button" style="margin-top:15px;display:inline-block;">Book Now</a>
            </div>
        <?php endif; ?>
    </div>

    <div id="notification" style="position:fixed;bottom:20px;right:20px;padding:15px 25px;background:var(--success);color:white;border-radius:12px;box-shadow:0 8px 20px rgba(0,0,0,0.15);display:none;z-index:1000;max-width:300px;transform:translateY(30px);opacity:0;transition:all 0.4s ease;"></div>

    <script>
        // Wait for window load
        window.addEventListener('load', function() {
            document.getElementById('loading').style.opacity = '0';
            setTimeout(() => {
                document.getElementById('loading').style.display = 'none';
            }, 500);
            
            // Show welcome notification if user is logged in
            if(<?= $userId ? 1 : 0 ?>) {
                showNotification('Welcome back, <?= $name ?>!', 'success');
            }
        });

        // Sidebar functionality
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('overlay');
        
        document.getElementById('openSidebar').addEventListener('click', () => {
            sidebar.classList.add('active');
            overlay.style.opacity = '1';
            overlay.style.visibility = 'visible';
            document.body.style.overflow = 'hidden';
        });

        document.getElementById('closeSidebar').addEventListener('click', () => {
            sidebar.classList.remove('active');
            overlay.style.opacity = '0';
            overlay.style.visibility = 'hidden';
            document.body.style.overflow = 'auto';
        });

        // Close sidebar when clicking on overlay
        overlay.addEventListener('click', () => {
            sidebar.classList.remove('active');
            overlay.style.opacity = '0';
            overlay.style.visibility = 'hidden';
            document.body.style.overflow = 'auto';
        });

        // Enhanced reservation details toggling
        function toggleDetails(index) {
            const detailBox = document.getElementById(`details-${index}`);
            const allDetails = document.querySelectorAll('.details');
            
            // Close all other open details first
            allDetails.forEach(detail => {
                if(detail !== detailBox && detail.style.display === "block") {
                    detail.style.maxHeight = '0';
                    setTimeout(() => {
                        detail.style.display = "none";
                    }, 300);
                }
            });
            
            // Toggle current
            if(detailBox.style.display === "block") {
                detailBox.style.maxHeight = '0';
                setTimeout(() => {
                    detailBox.style.display = "none";
                }, 300);
            } else {
                detailBox.style.display = "block";
                detailBox.style.maxHeight = '0';
                const scrollHeight = detailBox.scrollHeight;
                setTimeout(() => {
                    detailBox.style.maxHeight = `${scrollHeight}px`;
                }, 10);
            }
        }

        // Notification system
        function showNotification(message, type = 'success') {
            const notification = document.getElementById('notification');
            notification.textContent = message;
            notification.style.background = `var(--${type})`;
            
            // Show animation
            setTimeout(() => {
                notification.style.display = 'block';
                setTimeout(() => {
                    notification.style.transform = 'translateY(0)';
                    notification.style.opacity = '1';
                }, 10);
            }, 500);
            
            // Hide after 3 seconds
            setTimeout(() => {
                notification.style.transform = 'translateY(30px)';
                notification.style.opacity = '0';
                setTimeout(() => {
                    notification.style.display = 'none';
                }, 400);
            }, 3000);
        }

        // Completed reservations modal functionality
        const viewCompletedBtn = document.getElementById('viewCompletedBtn');
        const completedModal = document.getElementById('completedModal');
        const closeModal = document.querySelector('.close-modal');

        if(viewCompletedBtn) {
            viewCompletedBtn.addEventListener('click', function(e) {
                e.preventDefault();
                completedModal.style.display = 'block';
                document.body.style.overflow = 'hidden';
            });
        }

        closeModal.addEventListener('click', function() {
            completedModal.style.display = 'none';
            document.body.style.overflow = 'auto';
        });

        // Close modal when clicking outside content
        window.addEventListener('click', function(e) {
            if(e.target === completedModal) {
                completedModal.style.display = 'none';
                document.body.style.overflow = 'auto';
            }
        });

        // Cancel reservation function remains unchanged
        function cancelReservation(reservationId, event) {
            event.stopPropagation();
            
            if(confirm('Are you sure you want to cancel this reservation?')) {
                const reservationElement = document.getElementById(`reservation-${reservationId}`);
                reservationElement.style.opacity = '0.5';
                reservationElement.style.pointerEvents = 'none';
                
                const xhr = new XMLHttpRequest();
                xhr.open('POST', 'cancel_reservation.php', true);
                xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
                xhr.onload = function() {
                    if (this.status === 200) {
                        const response = JSON.parse(this.responseText);
                        if(response.success) {
                            reservationElement.style.transition = 'all 0.3s ease';
                            reservationElement.style.maxHeight = '0';
                            reservationElement.style.padding = '0';
                            reservationElement.style.margin = '0';
                            reservationElement.style.opacity = '0';
                            
                            setTimeout(() => {
                                reservationElement.remove();
                                showNotification('Reservation cancelled successfully', 'success');
                                
                                // Update active count in sidebar
                                const activeCount = document.querySelectorAll('.reservationBox .reservation-entry').length;
                                document.querySelector('#sidebar .reservation-count').textContent = activeCount;
                                
                                if(activeCount === 0) {
                                    document.querySelector('.reservationBox').innerHTML = `
                                        <div class="no-reservations">
                                            <lord-icon
                                                src="https://cdn.lordicon.com/wxnxiano.json"
                                                trigger="hover"
                                                colors="primary:#ab52cd,secondary:#ee6cb9"
                                                style="width:80px;height:80px">
                                            </lord-icon>
                                            <p>No active reservations found</p>
                                            <a href="reservation.php" class="button" style="margin-top:15px;display:inline-block;">Book Now</a>
                                        </div>
                                    `;
                                }
                            }, 300);
                        } else {
                            showNotification(response.message || 'Error cancelling reservation', 'danger');
                            reservationElement.style.opacity = '1';
                            reservationElement.style.pointerEvents = 'auto';
                        }
                    } else {
                        showNotification('Error cancelling reservation', 'danger');
                        reservationElement.style.opacity = '1';
                        reservationElement.style.pointerEvents = 'auto';
                    }
                };
                xhr.onerror = function() {
                    showNotification('Network error', 'danger');
                    reservationElement.style.opacity = '1';
                    reservationElement.style.pointerEvents = 'auto';
                };
                xhr.send(`reservation_id=${reservationId}`);
            }
        }

        // Function to check for completed reservations periodically
        function checkForCompletedReservations() {
            const xhr = new XMLHttpRequest();
            xhr.open('GET', 'check_reservations.php', true);
            xhr.onload = function() {
                if (this.status === 200) {
                    const response = JSON.parse(this.responseText);
                    if(response.completedCount > 0) {
                        // Refresh the page to show updated reservations
                        location.reload();
                    }
                }
            };
            xhr.send();
        }

        // Check every 30 seconds for completed reservations
        setInterval(checkForCompletedReservations, 30000);
    </script>
</body>
</html>