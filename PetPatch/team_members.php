<?php
include "connect.php";
session_start();

// Test connection
if ($connect->connect_error) {
    die("Connection failed: " . $connect->connect_error);
}

// Initialize array
$teamMembers = [];
$error = null;

try {
    // Query with error handling
    $sql = "SELECT id, first_name, last_name, image, specialization, bio, email, phone 
            FROM team_members 
            WHERE status = 'active' 
            ORDER BY join_date DESC";
    
    $teamQuery = $connect->query($sql);
    
    if (!$teamQuery) {
        throw new Exception("Query failed: " . $connect->error);
    }
    
    if ($teamQuery->num_rows > 0) {
        while($member = $teamQuery->fetch_assoc()) {
            // Sanitize member data
            $member['image'] = !empty($member['image']) ? htmlspecialchars($member['image']) : 'images/team_default.jpg';
            $member['first_name'] = htmlspecialchars($member['first_name']);
            $member['last_name'] = htmlspecialchars($member['last_name']);
            $member['specialization'] = !empty($member['specialization']) ? htmlspecialchars($member['specialization']) : '';
            $member['bio'] = !empty($member['bio']) ? htmlspecialchars($member['bio']) : '';
            $member['email'] = htmlspecialchars($member['email']);
            $member['phone'] = !empty($member['phone']) ? htmlspecialchars($member['phone']) : '';
            
            $teamMembers[] = $member;
        }
    }
} catch (Exception $e) {
    error_log($e->getMessage());
    $error = "We're experiencing technical difficulties. Please try again later.";
}

// Secure way to get user ID
$userId = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 0;

$name = 'Guest'; 
$email = 'Not Available';

if($userId) {
    try {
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
    } catch (Exception $e) {
        error_log("User data fetch error: " . $e->getMessage());
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Our Team | Pet Patch Clinic</title>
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
            left: 20px;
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
            margin-bottom: 30px;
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
            top: 110px;
            font-size: 12px;
            font-weight: 600;
            color: white;
            background: rgba(0,0,0,0.3);
            padding: 4px 10px;
            border-radius: 20px;
            z-index: 1001;
            transition: all 0.3s ease;
        }

        .team-container {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        .team-title {
            text-align: center;
            margin-bottom: 40px;
            color: var(--primary);
            position: relative;
            padding-bottom: 15px;
        }

        .team-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 100px;
            height: 3px;
            background: linear-gradient(to right, var(--accent), var(--secondary));
            border-radius: 3px;
        }

        .team-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 30px;
            margin-top: 30px;
        }

        .team-member {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            position: relative;
        }

        .team-member:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.15);
        }

        .member-image {
            width: 100%;
            height: 300px;
            object-fit: cover;
            border-bottom: 3px solid var(--secondary);
        }

        .member-info {
            padding: 20px;
            text-align: center;
        }

        .member-name {
            font-size: 22px;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 5px;
        }

        .member-position {
            color: var(--accent);
            font-weight: 600;
            margin-bottom: 15px;
            font-size: 16px;
        }

        .member-specialty {
            background: var(--primary);
            color: white;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 12px;
            display: inline-block;
            margin-bottom: 15px;
        }

        .member-bio {
            color: #555;
            line-height: 1.6;
            margin-bottom: 15px;
            font-size: 14px;
        }

        .member-contact {
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px dashed rgba(0,0,0,0.1);
        }

        .member-contact p {
            margin: 5px 0;
            font-size: 14px;
        }

        .member-social {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-top: 15px;
        }

        .social-icon {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            background: var(--light);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary);
            transition: all 0.3s ease;
        }

        .social-icon:hover {
            background: var(--accent);
            color: white;
            transform: scale(1.1);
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
            .team-grid {
                grid-template-columns: 1fr;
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
            
            .nav-links {
                gap: 15px;
            }
            
            .nav-links li a {
                font-size: 16px;
                padding: 6px 10px;
            }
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
        <div class="userName">User</div>
        <div class="user" id="openSidebar">
            <lord-icon
                src="https://cdn.lordicon.com/rzsnbiaw.json"
                trigger="hover"
                colors="primary:#e8308c,secondary:#6c16c7"
                style="width:80px;height:80px">
            </lord-icon>
        </div>
        <nav class="navbar">
            <ul class="nav-links">
                <li><a href="index.php">BACK</a></li>
                <li><a href="logout.php">LOGOUT</a></li>
            </ul>
        </nav>
    </header>

    <div class="label">Our Specialists</div>
    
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
        
        <div style="background:rgba(0,0,0,0.05);padding:20px;border-radius:12px;margin-bottom:25px;">
            <p style="margin-bottom:10px;"><strong style="color:var(--primary);">Email:</strong> <span style="font-size:14px;"><?php echo $email; ?></span></p>
            <?php if($userId): ?>
                <a href="index.php" style="display:block;text-align:center;background:var(--accent);color:white;padding:12px;border-radius:10px;text-decoration:none;margin-top:20px;transition:all 0.3s;font-weight:500;">
                    View Reservations
                </a>
            <?php endif; ?>
        </div>
        
        <a href="reservation.php" style="display:block;text-align:center;background:var(--accent);color:white;padding:12px;border-radius:10px;text-decoration:none;margin-top:20px;transition:all 0.3s;font-weight:500;">
            Make New Reservation
        </a>
    </div>
    
    <div class="content">
        
        <div class="team-container">
            <h1 class="team-title">Meet Our Veterinary Team</h1>
            
            <div class="team-grid">
                <?php if(!empty($teamMembers)): ?>
                    <?php foreach($teamMembers as $member): ?>
                        <div class="team-member">
                            <img src="<?php echo $member['image']; ?>" 
                                 alt="<?php echo $member['first_name'] . ' ' . $member['last_name']; ?>" 
                                 class="member-image"
                                 onerror="this.src='images/team_default.jpg'">
                            <div class="member-info">
                                <h3 class="member-name"><?php echo $member['first_name'] . ' ' . $member['last_name']; ?></h3>
                                <?php if(!empty($member['specialization'])): ?>
                                    <div class="member-specialty"><?php echo $member['specialization']; ?></div>
                                <?php endif; ?>
                                <?php if(!empty($member['bio'])): ?>
                                    <p class="member-bio"><?php echo $member['bio']; ?></p>
                                <?php endif; ?>
                                <div class="member-contact">
                                    <?php if(!empty($member['email'])): ?>
                                        <p><i class="ri-mail-line"></i> <?php echo $member['email']; ?></p>
                                    <?php endif; ?>
                                    <?php if(!empty($member['phone'])): ?>
                                        <p><i class="ri-phone-line"></i> <?php echo $member['phone']; ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div style="grid-column:1/-1;text-align:center;padding:40px;">
                        <p style="font-size:18px;color:var(--dark);">
                            <?php echo $error ?: "No team members found in the database. Please check back soon!"; ?>
                        </p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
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
            if(<?php echo $userId ? 'true' : 'false'; ?>) {
                showNotification('Welcome back, <?php echo addslashes($name); ?>!', 'success');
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
    </script>
</body>
</html>