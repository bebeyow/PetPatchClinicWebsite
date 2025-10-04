<?php
include "connect.php";

$result = mysqli_query($connect, "SELECT * FROM services WHERE status = 'available'");
$services = mysqli_fetch_all($result, MYSQLI_ASSOC);

// Check if today is unavailable
$today = date("Y-m-d");
$checkDate = $connect->prepare("SELECT * FROM unavailable_dates WHERE date = ?");
$checkDate->bind_param("s", $today);
$checkDate->execute();
$result = $checkDate->get_result();
$isUnavailable = ($result->num_rows > 0);
$checkDate->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pet Patch Clinic - Services & Login</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/boxicons@latest/css/boxicons.min.css">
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
            font-family: 'Poppins', sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #f8f8f8 100%);
            color: var(--dark);
            min-height: 100vh;
            position: relative;
        }

        /* Logo Background */
        .logo-background {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            z-index: -1;
            opacity: 0.1;
            width: 80vw;
            max-width: 800px;
            height: auto;
            pointer-events: none;
        }

        /* Services Section */
        .services-section {
            padding: 120px 20px 50px;
            max-width: 1200px;
            margin: 0 auto;
            text-align: center;
            position: relative;
            animation: fadeIn 0.6s ease-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .service-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.7);
            z-index: 2000;
            justify-content: center;
            align-items: center;
            animation: fadeIn 0.3s ease-out;
        }
        
        .service-modal-content {
            background-color: white;
            border-radius: 15px;
            width: 90%;
            max-width: 800px;
            max-height: 90vh;
            overflow-y: auto;
            padding: 30px;
            position: relative;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }

        .cta-button.disabled {
            background: #cccccc !important;
            cursor: not-allowed;
            pointer-events: none;
            opacity: 0.7;
        }   

        .availability-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: 500;
            margin-left: 10px;
        }
        
        .available {
            background-color: rgba(76, 175, 80, 0.1);
            color: #0a5c15;
        }
        
        .unavailable {
            background-color: rgba(244, 67, 54, 0.1);
            color: #8a1c1c;
        }
        
        .service-header h3 {
            display: flex;
            align-items: center;
        }
        
        .close-modal {
            position: absolute;
            top: 15px;
            right: 15px;
            font-size: 1.5rem;
            color: var(--dark);
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .close-modal:hover {
            color: var(--accent);
            transform: rotate(90deg);
        }
        
        .service-modal-header {
            background: linear-gradient(to right, var(--accent), var(--secondary));
            color: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        
        .service-modal-header h3 {
            font-size: 1.8rem;
            margin-bottom: 5px;
        }
        
        .service-modal-body {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        .service-details {
            margin-bottom: 20px;
        }
        
        .service-price-large {
            font-size: 2.2rem;
            font-weight: 700;
            color: var(--primary);
            margin: 15px 0;
        }
        
        .service-duration {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 15px;
            font-size: 1.1rem;
        }
        
        .service-duration i {
            color: var(--accent);
        }
        
        .service-features-modal {
            list-style: none;
            margin: 20px 0;
        }
        
        .service-features-modal li {
            padding: 10px 0;
            border-bottom: 1px dashed rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
        }
        
        .service-features-modal li:last-child {
            border-bottom: none;
        }
        
        .service-features-modal li i {
            margin-right: 10px;
            color: var(--accent);
        }
        
        .requirements-section {
            background-color: rgba(171, 82, 205, 0.05);
            padding: 20px;
            border-radius: 10px;
            margin-top: 20px;
        }
        
        .requirements-section h4 {
            color: var(--primary);
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .requirements-list {
            list-style-type: disc;
            padding-left: 20px;
        }
        
        .requirements-list li {
            margin-bottom: 8px;
        }
        
        .service-image {
            width: 100%;
            height: 300px;
            object-fit: cover;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        
        .modal-action-buttons {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }
        
        .modal-action-buttons .book-btn {
            flex: 1;
        }
        
        @media (max-width: 768px) {
            .service-modal-body {
                grid-template-columns: 1fr;
            }
            
            .service-modal-content {
                padding: 20px;
            }
            
            .service-modal-header h3 {
                font-size: 1.5rem;
            }
            
            .service-price-large {
                font-size: 1.8rem;
            }
        }

        .page-title {
            margin-bottom: 40px;
            text-align: center;
        }

        .page-title h1 {
            color: var(--primary);
            font-size: 2.5rem;
            margin-bottom: 15px;
            background: linear-gradient(to right, var(--primary), var(--secondary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            display: inline-block;
            margin: 0;
        }

        .page-title img {
            display: inline-block;
            vertical-align: middle;
        }

        .page-title p {
            color: var(--dark);
            font-size: 1.1rem;
            max-width: 600px;
            margin: 0 auto;
            line-height: 1.6;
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

        .cta-button {
            display: inline-block;
            padding: 12px 30px;
            background: var(--accent);
            color: white;
            text-decoration: none;
            border-radius: 30px;
            font-weight: 500;
            margin-top: 20px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(108, 99, 255, 0.3);
            margin-left: 10px;
        }
        
        .cta-button:hover {
            background: var(--secondary);
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(108, 99, 255, 0.4);
        }

        /* Login/Signup Container */
        .auth-container {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.7);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }
        
        .auth-box {
            background-color: white;
            border-radius: 20px;
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.2);
            width: 90%;
            max-width: 1000px;
            min-height: 600px;
            overflow: hidden;
            position: relative;
        }
        
        /* Form containers */
        .form-container {
            position: absolute;
            top: 0;
            height: 100%;
            padding: 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            transition: all 0.6s ease-in-out;
            width: 50%;
        }
        
        .sign-in {
            left: 0;
            width: 50%;
            z-index: 2;
        }
        
        .sign-up {
            left: 0;
            width: 50%;
            opacity: 0;
            z-index: 1;
        }
        
        .auth-box.active .sign-in {
            transform: translateX(100%);
            opacity: 0;
        }
        
        .auth-box.active .sign-up {
            transform: translateX(100%);
            opacity: 1;
            z-index: 5;
        }
        
        /* Toggle container */
        .toggle-container {
            position: absolute;
            top: 0;
            left: 50%;
            width: 50%;
            height: 100%;
            overflow: hidden;
            transition: all 0.6s ease-in-out;
            z-index: 10;
        }
        
        .auth-box.active .toggle-container {
            transform: translateX(-100%);
        }
        
        .toggle {
            background: linear-gradient(to right, var(--accent), var(--secondary));
            height: 100%;
            color: white;
            position: relative;
            left: -100%;
            width: 200%;
            transform: translateX(0);
            transition: all 0.6s ease-in-out;
        }
        
        .auth-box.active .toggle {
            transform: translateX(50%);
        }
        
        .toggle-panel {
            position: absolute;
            width: 50%;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 0 40px;
            text-align: center;
            top: 0;
            transform: translateX(0);
            transition: all 0.6s ease-in-out;
        }
        
        .toggle-left {
            transform: translateX(-200%);
        }
        
        .auth-box.active .toggle-left {
            transform: translateX(0);
        }
        
        .toggle-right {
            right: 0;
            transform: translateX(0);
        }
        
        .auth-box.active .toggle-right {
            transform: translateX(200%);
        }
        
        /* Form elements */
        .auth-box h1 {
            font-size: 2rem;
            margin-bottom: 20px;
            color: var(--dark);
        }
        
        .social-icons {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .social-icons a {
            color: var(--dark);
            font-size: 1.5rem;
            transition: color 0.3s ease;
        }
        
        .social-icons a:hover {
            color: var(--accent);
        }
        
        .mail {
            display: block;
            text-align: center;
            margin-bottom: 20px;
            color: var(--dark);
            font-size: 0.9rem;
            opacity: 0.7;
        }
        
        .auth-box input, 
        .auth-box select {
            width: 100%;
            padding: 12px 15px;
            margin-bottom: 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }
        
        .auth-box input:focus, 
        .auth-box select:focus {
            border-color: var(--accent);
            outline: none;
            box-shadow: 0 0 0 2px rgba(171, 82, 205, 0.2);
        }
        
        .password-wrapper {
            position: relative;
            margin-bottom: 15px;
        }
        
        .password-wrapper input {
            margin-bottom: 0;
            padding-right: 40px;
        }
        
        .eye-icon {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: var(--dark);
            font-size: 1.2rem;
            opacity: 0.7;
        }
        
        .auth-box button {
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
            margin-top: 10px;
        }
        
        .auth-box button:hover {
            opacity: 0.9;
            transform: translateY(-2px);
        }
        
        .toggle-btn {
            background-color: transparent;
            border: 2px solid white;
            margin-top: 20px;
            width: 150px;
        }
        
        .toggle-btn:hover {
            background-color: white;
            color: var(--accent);
        }
        
        .login-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .remember-me {
            display: flex;
            align-items: center;
            font-size: 0.85rem;
            color: var(--dark);
            opacity: 0.7;
        }
        
        .remember-me input {
            width: auto;
            margin-right: 8px;
        }
        
        .forgot-password {
            font-size: 0.85rem;
            color: var(--accent);
            text-decoration: none;
        }
        
        .forgot-password:hover {
            text-decoration: underline;
        }
        
        .error-message {
            color: var(--danger);
            font-size: 0.9rem;
            margin-top: 10px;
            text-align: center;
        }
        
        .close-auth {
            position: absolute;
            top: 20px;
            right: 20px;
            font-size: 1.5rem;
            color: var(--dark);
            cursor: pointer;
            z-index: 20;
            opacity: 0.7;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .services-grid {
                grid-template-columns: 1fr;
            }
            
            .auth-box {
                min-height: 100vh;
                border-radius: 0;
            }
            
            .form-container {
                width: 100%;
                height: auto;
                position: relative;
                padding: 30px 20px;
            }
            
            .sign-in {
                top: 0;
            }
            
            .sign-up {
                top: 100%;
            }
            
            .auth-box.active .sign-up {
                top: 0;
                transform: translateX(0);
            }
            
            .auth-box.active .sign-in {
                transform: translateX(0);
            }
            
            .toggle-container {
                display: none;
            }
        }
    </style>
</head>
<body>
    <!-- Large Background Logo -->
    <img src="logo.png" alt="Pet Patch Clinic Logo" class="logo-background">

    <!-- Services Section -->
<section class="services-section">
    <div class="page-title">
    <div style="display: flex; justify-content: center; align-items: center; gap: 15px; margin-bottom: 10px;">
        <img src="pets.png" alt="pets" style="width: 3.5rem; height: 3.5rem;">
        <h1 style="margin: 0;">Pet Patch Clinic</h1>
    </div>
    <p>Professional care for your beloved pets with our comprehensive range of services</p>
</div>
    
     <div class="services-grid">
        <?php foreach($services as $service): ?>
            <div class="service-card" 
                 onmouseover="this.style.transform='translateY(-10px)'; this.style.boxShadow='0 15px 35px rgba(0, 0, 0, 0.15)'" 
                 onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 10px 30px rgba(0, 0, 0, 0.08)'">
                <div class="service-header">
                    <h3>
                        <?= htmlspecialchars($service['name']) ?>
                        <span class="availability-badge <?= $service['status'] === 'available' ? 'available' : 'unavailable' ?>">
                            <lord-icon
                                src="https://cdn.lordicon.com/rxgzsafd.json"
                                trigger="none"
                                colors="primary:<?= $service['status'] === 'available' ? '#0a5c15' : '#8a1c1c' ?>"
                                style="width:16px;height:16px">
                            </lord-icon>
                            <?= ucfirst($service['status']) ?>
                        </span>
                    </h3>
                    <p><?= htmlspecialchars($service['description']) ?></p>
                </div>
                <div class="service-content">
                    <button class="book-btn" onclick="showServiceDetails(<?= htmlspecialchars(json_encode($service), ENT_QUOTES, 'UTF-8') ?>)" <?= $service['status'] !== 'available' ? 'disabled' : '' ?>>
                        <?= $service['status'] === 'available' ? 'See Details' : 'Unavailable' ?>
                    </button>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
        <?php if ($isUnavailable): ?>
            <div class="closure-notice" style="background: #fff3f3; padding: 15px; border-radius: 30px; margin-top: 20px; display: inline-block;">
                <i class="fas fa-calendar-times"></i> Our clinic is closed today
            </div>
        <?php else: ?>
            <a href="#" class="cta-button show-auth">
                <i class="fas fa-calendar-check"></i> Book an Appointment
            </a>
        <?php endif; ?>

        <a href="admin.php" class="cta-button">
            <i class="fa-solid fa-screwdriver-wrench"></i> Admin
        </a>
        <a href="about.php" class="cta-button">
            <i class="fa-solid fa-users"></i> About Us
        </a>
</section>

<!-- Service Details Modal -->
    <div class="service-modal" id="service-modal">
        <div class="service-modal-content">
            <span class="close-modal" onclick="hideServiceDetails()">&times;</span>
            <div class="service-modal-header">
                <h3 id="modal-service-name"></h3>
                <p id="modal-service-description"></p>
            </div>
            
            <div class="service-modal-body">
                <div>
                    <h4 style="color: var(--primary); margin-bottom: 15px;">Service Details</h4>
                    <div class="service-details">
                        <div class="availability-service">
                            <h4><lord-icon
                                    src="https://cdn.lordicon.com/rxgzsafd.json"
                                    trigger="none"
                                    colors="primary:#0a5c15"
                                    style="width:30px;height:30px">
                            </lord-icon></h4>
                        </div>

                        <div class="service-price-large" id="modal-service-price"></div>
                        
                        <div class="service-duration">
                            <i class="fas fa-clock"></i>
                            <span id="modal-service-duration"></span>
                        </div>
                        
                        <div class="requirements-section">
                            <h4><i class="fas fa-clipboard-list"></i> Requirements</h4>
                            <ul class="requirements-list" id="modal-service-requirements">
                                <!-- Requirements will be added here by JavaScript -->
                            </ul>
                        </div>
                    </div>
                </div>
                
                <div>
                    
                    <div class="modal-action-buttons">
                        <button class="book-btn" onclick="hideServiceDetails()">
                            <i class="fas fa-arrow-left"></i> Back to Services
                        </button>
                        <a href="#" class="book-btn show-auth" id="book-this-service">
                            <i class="fas fa-calendar-check"></i> Book Now
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Login/Signup Container -->
    <div class="auth-container" id="auth-container">
        <div class="auth-box" id="auth-box">
            <span class="close-auth" onclick="hideAuth()">&times;</span>
            
            <!-- Sign In Form -->
            <div class="form-container sign-in">
                <form action="login.php" method="POST" onsubmit="return validateLoginForm()">
                    <h1>Log in</h1>
                    <div class="social-icons">
                        <a href="#"><i class='bx bxl-facebook-circle'></i></a>
                        <a href="#"><i class='bx bxl-instagram-alt'></i></a>
                        <a href="#"><i class='bx bxl-linkedin'></i></a>
                    </div>
                    <span class="mail">or use your account</span>
                    
                    <input type="text" name="username" placeholder="Username" required>
                    
                    <div class="password-wrapper">
                        <input type="password" id="login-password" name="password" placeholder="Password" required>
                        <i class='bx bx-hide eye-icon'></i>
                    </div>
                    
                    <div class="login-options">
                        <label class="remember-me">
                            <input type="checkbox" name="remember"> Remember me
                        </label>
                        <a href="#" class="forgot-password" onclick="toggleForgotModal()">Forgot password?</a>
                    </div>
                    
                    <button type="submit">Log in</button>
                    <?php if (isset($_GET['error'])): ?>
                        <p class="error-message"><?= htmlspecialchars($_GET['error']) ?></p>
                    <?php endif; ?>
                </form>
            </div>
            
            <!-- Sign Up Form -->
<div class="form-container sign-up">
    <form id="signup-form" onsubmit="return handleSignup(event)">
        <h1>Create Account</h1>
        <div class="social-icons">
            <a href="#"><i class='bx bxl-facebook-circle'></i></a>
            <a href="#"><i class='bx bxl-instagram-alt'></i></a>
            <a href="#"><i class='bx bxl-linkedin'></i></a>
        </div>
        <span class="mail">or use your email for registration</span>
        
        <input type="text" name="username" placeholder="Username" required>
        <input type="email" name="email" placeholder="Email" required>
        
        <div class="password-wrapper">
            <input type="password" id="signup-password" name="password" placeholder="Password" required>
            <i class='bx bx-hide eye-icon'></i>
        </div>
        
        <div class="password-wrapper">
            <input type="password" id="confirm-password" name="c_password" placeholder="Confirm Password" required>
            <i class='bx bx-hide eye-icon'></i>
        </div>
        
        <button type="submit">Sign Up</button>
        <div id="signup-message" style="margin-top: 10px; text-align: center;"></div>
    </form>
</div>
            
            <!-- Toggle Container -->
            <div class="toggle-container">
                <div class="toggle">
                    <div class="toggle-panel toggle-left">
                        <h1>Welcome Back!</h1>
                        <p>Enter your personal details to access your pet care account</p>
                        <button class="toggle-btn" id="login">Sign In</button>
                    </div>
                    <div class="toggle-panel toggle-right">
                        <h1>Hello, Pet Lover!</h1>
                        <p>Register with your personal details to start booking appointments</p>
                        <button class="toggle-btn" id="register">Sign Up</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Forgot Password Modal -->
    <div class="modal" id="forgot-modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.7); z-index: 2000; justify-content: center; align-items: center;">
        <div style="background-color: white; padding: 30px; border-radius: 10px; width: 90%; max-width: 400px; position: relative;">
            <span style="position: absolute; top: 10px; right: 15px; font-size: 1.5rem; cursor: pointer;" onclick="toggleForgotModal()">&times;</span>
            <h2 style="margin-bottom: 20px; text-align: center;">Reset Password</h2>
            <input type="email" id="forgot-email" placeholder="Enter your email" style="width: 100%; padding: 12px; margin-bottom: 15px; border: 1px solid #ddd; border-radius: 8px;">
            <button onclick="sendReset()" style="width: 100%; padding: 12px; background: linear-gradient(to right, var(--accent), var(--secondary)); color: white; border: none; border-radius: 8px; cursor: pointer;">Send Reset Link</button>
            <p id="forgot-message" style="margin-top: 15px; text-align: center;"></p>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
    const bookButton = document.querySelector('.show-auth.cta-button');
    <?php if ($isUnavailable): ?>
        bookButton.onclick = function(e) {
            e.preventDefault();
            alert('Our clinic is closed today. Please choose another date.');
            return false;
        };
    <?php endif; ?>
});

        function showServiceDetails(service) {
            const modal = document.getElementById('service-modal');
            document.getElementById('modal-service-name').textContent = service.name;
            document.getElementById('modal-service-description').textContent = service.description;
            document.getElementById('modal-service-price').textContent = '₱' + parseFloat(service.fee).toFixed(2);
            document.getElementById('modal-service-duration').textContent = service.duration || 'Approx. 1 hour';
            
            // Set requirements
            const requirementsList = document.getElementById('modal-service-requirements');
            requirementsList.innerHTML = '';
            if (service.requirements) {
                const requirements = service.requirements.split('\n');
                requirements.forEach(req => {
                    if (req.trim()) {
                        const li = document.createElement('li');
                        li.textContent = req.trim();
                        requirementsList.appendChild(li);
                    }
                });
            } else {
                requirementsList.innerHTML = '<li>No special requirements</li>';
            }
            
            // Set the service name in the book button
            document.getElementById('book-this-service').dataset.service = service.name;
            
            // Show modal
            modal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }
        
        function hideServiceDetails() {
            document.getElementById('service-modal').style.display = 'none';
            document.body.style.overflow = 'auto';
        }
        
        // Close modal when clicking outside
        window.addEventListener('click', (e) => {
            const modal = document.getElementById('service-modal');
            if (e.target === modal) {
                hideServiceDetails();
            }
        });

        // Enhanced hover effect for service cards
        document.querySelectorAll('.service-card').forEach(card => {
            // Add event listeners for smoother hover effects
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-10px)';
                this.style.boxShadow = '0 15px 35px rgba(0, 0, 0, 0.15)';
            });
            
            card.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0)';
                this.style.boxShadow = '0 10px 30px rgba(0, 0, 0, 0.08)';
            });
        });

        // Show/hide auth container
        const authContainer = document.getElementById('auth-container');
        const authBox = document.getElementById('auth-box');
        
        // Handle all book buttons
        document.querySelectorAll('.show-auth').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                const service = this.dataset.service;
                if(service) {
                    localStorage.setItem('selectedService', service);
                }
                authContainer.style.display = 'flex';
                document.body.style.overflow = 'hidden';
            });
        });
        
        function hideAuth() {
            authContainer.style.display = 'none';
            document.body.style.overflow = 'auto';
        }
        
        // Toggle between login/signup
        const registerBtn = document.getElementById('register');
        const loginBtn = document.getElementById('login');
        
        registerBtn.addEventListener('click', () => {
            authBox.classList.add("active");
        });
        
        loginBtn.addEventListener('click', () => {
            authBox.classList.remove("active");
        });
        
        // Password visibility toggle
        document.querySelectorAll('.eye-icon').forEach(icon => {
            icon.addEventListener('click', function() {
                const input = this.parentElement.querySelector('input');
                const isPassword = input.type === 'password';
                
                input.type = isPassword ? 'text' : 'password';
                this.classList.toggle('bx-hide');
                this.classList.toggle('bx-show');
            });
        });
        
        // Form validation
        function validateLoginForm() {
            return true;
        }
        
        function validateSignupForm() {
    // Clear previous errors
    document.querySelectorAll('.error-text').forEach(el => el.remove());
    
    const formData = new FormData(document.querySelector('.sign-up form'));
    
    fetch('signup.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            window.location.href = data.redirect;
        } else {
            // Display general message
            if (data.message) {
                const errorDiv = document.createElement('div');
                errorDiv.className = 'error-message';
                errorDiv.textContent = data.message;
                document.querySelector('.sign-up').prepend(errorDiv);
            }
            
            // Display field-specific errors
            if (data.errors) {
                for (const [field, error] of Object.entries(data.errors)) {
                    const input = document.querySelector(`[name="${field}"]`);
                    if (input) {
                        const errorText = document.createElement('p');
                        errorText.className = 'error-text';
                        errorText.style.color = 'var(--danger)';
                        errorText.style.marginTop = '-10px';
                        errorText.style.marginBottom = '15px';
                        errorText.style.fontSize = '0.8rem';
                        errorText.textContent = error;
                        input.parentNode.insertBefore(errorText, input.nextSibling);
                    }
                }
            }
        }
    })
    .catch(error => {
        console.error('Error:', error);
    });
    
    return false; // Prevent default form submission
}
        
        // Forgot password modal
        function toggleForgotModal() {
            const modal = document.getElementById('forgot-modal');
            modal.style.display = modal.style.display === 'flex' ? 'none' : 'flex';
            
            if (modal.style.display === 'flex') {
                document.getElementById('forgot-message').textContent = '';
                document.getElementById('forgot-email').value = '';
            }
        }
        
        async function sendReset() {
            const email = document.getElementById('forgot-email').value;
            const message = document.getElementById('forgot-message');
            
            if (!email) {
                message.textContent = 'Please enter your email';
                message.style.color = 'red';
                return;
            }
            
            try {
                const formData = new FormData();
                formData.append('email', email);
                
                const response = await fetch('forgot-password.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.text();
                message.textContent = result;
                message.style.color = 'green';
                
                document.getElementById('forgot-email').value = '';
            } catch (error) {
                message.textContent = 'An error occurred. Please try again.';
                message.style.color = 'red';
            }
        }
        
        // Close modals when clicking outside
        window.addEventListener('click', (e) => {
            if (e.target === authContainer) {
                hideAuth();
            }
            
            const forgotModal = document.getElementById('forgot-modal');
            if (e.target === forgotModal) {
                toggleForgotModal();
            }
        });

        function handleSignup(event) {
    event.preventDefault();
    
    const form = event.target;
    const formData = new FormData(form);
    const messageDiv = document.getElementById('signup-message');
    
    // Clear previous message
    messageDiv.textContent = '';
    messageDiv.style.color = '';
    
    // Simple client-side validation
    if (formData.get('password') !== formData.get('c_password')) {
        messageDiv.textContent = 'Passwords do not match!';
        messageDiv.style.color = 'var(--danger)';
        return false;
    }
    
    fetch('signup.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Show success message
            messageDiv.textContent = data.message;
            messageDiv.style.color = 'var(--success)';
            
            // Switch to login form after 1 second
            setTimeout(() => {
                document.getElementById('auth-box').classList.remove("active");
                form.reset();
            }, 1000);
        } else {
            // Show error message
            messageDiv.textContent = data.message;
            messageDiv.style.color = 'var(--danger)';
        }
    })
    .catch(error => {
        messageDiv.textContent = 'An error occurred. Please try again.';
        messageDiv.style.color = 'var(--danger)';
    });
    
    return false;
}
    </script>
</body>
</html>