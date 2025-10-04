<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us | Pet Patch Clinic</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.6.0/remixicon.css">
    <style>
        :root {
            --primary: #6f325d;
            --secondary: #ee6cb9;
            --accent: #ab52cd;
            --light: #f8f8f8;
            --dark: #333;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--light);
            color: var(--dark);
            overflow-x: hidden;
        }

        .about-container {
            display: flex;
            min-height: 100vh;
            width: 100%;
        }

        .left-half {
            width: 50%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            background-color: white;
            padding: 40px;
            position: relative;
        }

        .logo-container {
            width: 100%;
            display: flex;
            justify-content: center;
            margin-bottom: 100px;
        }

        .logo-container img {
            max-width: 400px;
            height: auto;
            transition: transform 0.3s;
        }

        .logo-container img:hover {
            transform: scale(1.03);
        }

        .clinic-image {
            width: 90%;
            max-width: 600px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }

        .right-half {
            width: 50%;
            background: linear-gradient(135deg, #ee6cb9, #ab52cd);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            color: white;
            padding: 40px;
        }

        .clinic-info {
            max-width: 600px;
            text-align: center;
        }

        .clinic-info h1 {
            font-size: 2.5rem;
            margin-bottom: 20px;
            color: white;
            text-shadow: 1px 1px 3px rgba(0,0,0,0.2);
        }

        .clinic-info p {
            font-size: 1.1rem;
            line-height: 1.8;
            margin-bottom: 20px;
        }

        .features {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 20px;
            margin: 30px 0;
        }

        .feature {
            background: rgba(255,255,255,0.15);
            backdrop-filter: blur(5px);
            padding: 20px;
            border-radius: 10px;
            width: 200px;
            text-align: center;
            transition: transform 0.3s;
        }

        .feature:hover {
            transform: translateY(-5px);
        }

        .feature i {
            font-size: 2rem;
            margin-bottom: 10px;
            color: white;
        }

        .creators {
            width: 100%;
            padding: 40px 0;
            background: white;
            color: var(--dark);
        }

        .creators-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
            text-align: center;
        }

        .creators-container h2 {
            font-size: 2rem;
            margin-bottom: 30px;
            color: var(--primary);
            position: relative;
        }

        .creators-container h2::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 3px;
            background: linear-gradient(to right, var(--accent), var(--secondary));
        }

        .creator-cards {
            display: flex;
            justify-content: center;
            gap: 30px;
            flex-wrap: wrap;
        }

        .creator-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            width: 300px;
            transition: all 0.3s ease;
        }

        .creator-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.15);
        }

        .creator-image {
            width: 100%;
            height: 350px;
            object-fit: cover;
            border-bottom: 3px solid var(--secondary);
        }

        .creator-info {
            padding: 20px;
            text-align: center;
        }

        .creator-name {
            font-size: 1.3rem;
            font-weight: 600;
            color: var(--primary);
            margin-bottom: 5px;
        }

        .creator-role {
            color: var(--accent);
            font-weight: 500;
            margin-bottom: 15px;
        }

        .creator-bio {
            color: #555;
            line-height: 1.6;
            font-size: 0.95rem;
        }

        @media (max-width: 768px) {
            .about-container {
                flex-direction: column;
            }
            
            .left-half, .right-half {
                width: 100%;
                padding: 30px 20px;
            }
            
            .logo-container img {
                max-width: 250px;
            }
            
            .creator-cards {
                flex-direction: column;
                align-items: center;
            }
        }
    </style>
</head>
<body>
    <div class="about-container">
        <div class="left-half">
            <div class="logo-container">
                <a href="form.php">
                    <img src="logo.png" alt="Pet Patch Clinic Logo">
                </a>
            </div>
            
            <div class="creators">
                <div class="creators-container">
                    <h2>Meet The Creators</h2>
                    <div class="creator-cards">
                        <!-- Creator 1 -->
                        <div class="creator-card">
                            <img src="victor.jpg" alt="Creator Name" class="creator-image">
                            <div class="creator-info">
                                <h3 class="creator-name">Victor Angelo Diaz</h3>
                                <p class="creator-role">Backend Developer</p>
                            </div>
                        </div>
                        
                        <!-- Creator 2 -->
                        <div class="creator-card">
                            <img src="sabel (2).jpg" alt="Creator Name" class="creator-image">
                            <div class="creator-info">
                                <h3 class="creator-name">Jezebel Madanglog</h3>
                                <p class="creator-role">Web Designer</p>
                            </div>
                        </div>
                        
                        <!-- Creator 3 -->
                        <div class="creator-card">
                            <img src="bebe(2).png" alt="Creator Name" class="creator-image">
                            <div class="creator-info">
                                <h3 class="creator-name">Jovelyn Adante</h3>
                                <p class="creator-role">Frontend Developer</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="right-half">
            <div class="clinic-info">
                <h1>Welcome to Pet Patch Clinic</h1>
                <img src="PET PATCH CLINIC.png" alt="Our Clinic" class="clinic-image">
                <p>At Pet Patch Clinic, we believe every pet deserves exceptional care in a comfortable and loving environment. Founded in 2024, our clinic has grown to become a trusted name in veterinary services, offering comprehensive care for your beloved companions.</p>
                
                <div class="features">
                    <div class="feature">
                        <i class="ri-heart-line"></i>
                        <h3>Compassionate Care</h3>
                        <p>We treat your pets like family with personalized attention</p>
                    </div>
                    
                    <div class="feature">
                        <i class="ri-flask-line"></i>
                        <h3>Advanced Technology</h3>
                        <p>State-of-the-art equipment for accurate diagnostics</p>
                    </div>
                    
                    <div class="feature">
                        <i class="ri-team-line"></i>
                        <h3>Expert Team</h3>
                        <p>Highly trained veterinarians and staff</p>
                    </div>
                    
                    <div class="feature">
                        <i class="ri-24-hours-line"></i>
                        <h3>Emergency Services</h3>
                        <p>24/7 emergency care available</p>
                    </div>
                </div>
                
                <p>Our mission is to provide the highest standard of veterinary care while creating a stress-free experience for both pets and their owners. We're proud to serve our community and look forward to welcoming you and your pet to our clinic family.</p>
                
                <p><strong>Hours:</strong> Monday-Friday: 8am-8pm | Saturday: 9am-5pm | Sunday: Emergency only</p>
                <p><strong>Location:</strong> 123 Pet Care Avenue, Animal City, AC 12345</p>
                <p><strong>Phone:</strong> (555) 123-4567</p>
            </div>
        </div>
    </div>
</body>
</html>