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

if($userId) {
    // Use prepared statement for security
    $stmt = $connect->prepare("SELECT username, email FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $name = htmlspecialchars($row['username'], ENT_QUOTES, 'UTF-8');
        $email = htmlspecialchars($row['email'], ENT_QUOTES, 'UTF-8');
    }
}

// Get all AVAILABLE services from database (only show available services to users)
$services = [];
$serviceQuery = mysqli_query($connect, "SELECT * FROM services WHERE status = 'available' ORDER BY name ASC");
if ($serviceQuery && mysqli_num_rows($serviceQuery) > 0) {
    while ($service = mysqli_fetch_assoc($serviceQuery)) {
        $services[] = $service;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Our Services | Pet Patch Clinic</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.6.0/remixicon.css">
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
            background: linear-gradient(135deg, #f5f7fa 0%, #f8f8f8 100%);
            color: var(--dark);
            min-height: 100vh;
        }

        header {
            width: 100%;
            position: fixed;
            top: 0;
            left: 0;
            background: var(--primary);
            z-index: 100;
        }

        .navbar {
            background: radial-gradient(circle, rgba(171,82,205,1) 0%, rgba(238,108,185,1) 77%);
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
        }

        .nav-links li a:hover {
            background: rgba(255,255,255,0.2);
        }

        .user {
            position: fixed;
            left: 20px;
            top: 20px;
            width: 60px;
            height: 60px;
            background-color: white;
            border: 3px solid var(--secondary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1000;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            cursor: pointer;
        }

        .userName {
            position: fixed;
            left: 40px;
            top: 85px;
            font-size: 12px;
            font-weight: 600;
            color: white;
            background: rgba(0,0,0,0.3);
            padding: 4px 10px;
            border-radius: 20px;
            z-index: 1001;
        }

        .label {
            position: fixed;
            top: 15px;
            left: 120px;
            font-size: 28px;
            color: white;
            font-weight: bold;
            padding: 8px 20px;
            border-radius: 12px;
            background: rgba(255,255,255,0.2);
            backdrop-filter: blur(5px);
            z-index: 999;
        }

        .content {
            padding: 120px 20px 50px;
            max-width: 1200px;
            margin: 0 auto;
            animation: fadeIn 0.6s ease-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .page-title {
            text-align: center;
            margin-bottom: 40px;
        }

        .page-title h1 {
            color: var(--primary);
            font-size: 2.5rem;
            margin-bottom: 15px;
            background: linear-gradient(to right, var(--primary), var(--secondary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .page-title p {
            color: var(--dark);
            font-size: 1.1rem;
            max-width: 600px;
            margin: 0 auto;
        }

        .services-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 30px;
            margin-top: 30px;
        }

        .service-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
        }

        .service-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.12);
        }

        .service-header {
            padding: 20px;
            color: white;
            background: linear-gradient(to right, var(--accent), var(--secondary));
            position: relative;
        }

        .service-header h3 {
            font-size: 1.5rem;
            margin-bottom: 5px;
            position: relative;
            z-index: 1;
        }

        .service-header p {
            font-size: 1rem;
            opacity: 0.9;
            position: relative;
            z-index: 1;
        }

        .service-content {
            padding: 25px;
        }

        .service-price {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--primary);
            margin: 15px 0;
        }

        .service-features {
            list-style: none;
            margin: 20px 0;
        }

        .service-features li {
            padding: 8px 0;
            border-bottom: 1px dashed rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
        }

        .service-features li:last-child {
            border-bottom: none;
        }

        .service-features li i {
            margin-right: 10px;
            color: var(--accent);
        }

        .book-btn {
            display: inline-block;
            width: 100%;
            padding: 12px;
            background: linear-gradient(to right, var(--accent), var(--secondary));
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-align: center;
            text-decoration: none;
        }

        .book-btn:hover {
            background: linear-gradient(to right, #9c4dcc, #d45fa8);
            box-shadow: 0 4px 15px rgba(171, 82, 205, 0.3);
        }

        .cta-section {
            text-align: center;
            margin-top: 50px;
            padding: 30px;
            background: linear-gradient(135deg, rgba(171,82,205,0.1) 0%, rgba(238,108,185,0.1) 100%);
            border-radius: 15px;
        }

        .cta-section h2 {
            color: var(--primary);
            margin-bottom: 20px;
        }

        .service-duration {
            font-size: 0.9rem;
            color: var(--primary);
            font-weight: 600;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .service-duration i {
            font-size: 1.1rem;
        }

        .requirements-section {
            margin-top: 20px;
            padding: 15px;
            background-color: rgba(171, 82, 205, 0.05);
            border-radius: 8px;
        }

        .requirements-section h4 {
            color: var(--primary);
            margin-bottom: 10px;
            font-size: 1rem;
        }

        .requirements-list {
            list-style-type: disc;
            padding-left: 20px;
            color: var(--dark);
        }

        .requirements-list li {
            margin-bottom: 5px;
            font-size: 0.9rem;
        }

        @media (max-width: 768px) {
            .services-grid {
                grid-template-columns: 1fr;
            }
            
            .page-title h1 {
                font-size: 2rem;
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
        }
    </style>
</head>
<body>
    <header>
        <div class="userName"><?php echo $name; ?></div>
        <div class="user">
            <lord-icon
                src="https://cdn.lordicon.com/rzsnbiaw.json"
                trigger="hover"
                colors="primary:#e8308c,secondary:#6c16c7"
                style="width:50px;height:50px">
            </lord-icon>
        </div>
        <div class="label">Our Services</div>
        <nav class="navbar">
            <ul class="nav-links">
                <li><a href="index.php">HOME</a></li>
                <li><a href="about.php">ABOUT US</a></li>
                <?php if($userId): ?>
                    <li><a href="logout.php">LOGOUT</a></li>
                <?php else: ?>
                    <li><a href="login.php">LOGIN</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </header>
    
    <div class="content">
        <div class="page-title">
            <h1><i class="fas fa-paw"></i> Our Services</h1>
            <p>Professional care for your beloved pets with our comprehensive range of services</p>
        </div>
        
        <?php if (empty($services)): ?>
            <div style="text-align: center; padding: 50px 20px; background: white; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.05);">
                <lord-icon
                    src="https://cdn.lordicon.com/hbvyhtse.json"
                    trigger="loop"
                    colors="primary:#ab52cd,secondary:#ee6cb9"
                    style="width:100px;height:100px">
                </lord-icon>
                <h3 style="color: var(--primary); margin-top: 20px;">No Services Available at the Moment</h3>
                <p style="color: var(--dark); margin-top: 10px;">Please check back later or contact our clinic for more information.</p>
            </div>
        <?php else: ?>
            <div class="services-grid">
                <?php foreach ($services as $service): ?>
                    <div class="service-card">
                        <div class="service-header">
                            <h3><?php echo htmlspecialchars($service['name']); ?></h3>
                            <p><?php echo htmlspecialchars($service['description']); ?></p>
                        </div>
                        <div class="service-content">
                            <div class="service-price">₱<?php echo number_format($service['fee'], 2); ?></div>
                            
                            <div class="service-duration">
                                <i class="ri-time-line"></i>
                                <span>Duration: <?php echo htmlspecialchars($service['duration']); ?></span>
                            </div>
                            
                            <ul class="service-features">
                                <?php 
                                // Split features by newline
                                $features = explode("\n", $service['feature'] ?? '');
                                foreach ($features as $feature): 
                                    if (!empty(trim($feature))): ?>
                                        <li><i class="ri-check-line"></i> <?php echo htmlspecialchars(trim($feature)); ?></li>
                                    <?php endif;
                                endforeach; ?>
                            </ul>
                            
                            <?php if (!empty($service['requirements'])): ?>
                                <div class="requirements-section">
                                    <h4><i class="ri-clipboard-line"></i> Requirements:</h4>
                                    <ul class="requirements-list">
                                        <?php 
                                        // Split requirements by newline
                                        $requirements = explode("\n", $service['requirements'] ?? '');
                                        foreach ($requirements as $requirement): 
                                            if (!empty(trim($requirement))): ?>
                                                <li><?php echo htmlspecialchars(trim($requirement)); ?></li>
                                            <?php endif;
                                        endforeach; ?>
                                    </ul>
                                </div>
                            <?php endif; ?>
                        
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <div class="cta-section">
            <h2>Ready to book an appointment?</h2>
            <a href="reservation.php" class="book-btn" style="max-width: 300px; margin: 0 auto;">
                Make a Reservation Now
            </a>
        </div>
    </div>

    <script>
        // Wait for window load
        window.addEventListener('load', function() {
            // Show welcome notification if user is logged in
            if(<?= $userId ? 1 : 0 ?>) {
                const notification = document.createElement('div');
                notification.style.position = 'fixed';
                notification.style.bottom = '20px';
                notification.style.right = '20px';
                notification.style.padding = '15px 25px';
                notification.style.background = 'var(--success)';
                notification.style.color = 'white';
                notification.style.borderRadius = '12px';
                notification.style.boxShadow = '0 8px 20px rgba(0,0,0,0.15)';
                notification.style.zIndex = '1000';
                notification.style.maxWidth = '300px';
                notification.style.transform = 'translateY(30px)';
                notification.style.opacity = '0';
                notification.style.transition = 'all 0.4s ease';
                notification.textContent = 'Welcome back, <?= $name ?>!';
                
                document.body.appendChild(notification);
                
                setTimeout(() => {
                    notification.style.transform = 'translateY(0)';
                    notification.style.opacity = '1';
                    
                    setTimeout(() => {
                        notification.style.transform = 'translateY(30px)';
                        notification.style.opacity = '0';
                        setTimeout(() => {
                            notification.remove();
                        }, 400);
                    }, 3000);
                }, 500);
            }
        });
    </script>
</body>
</html>