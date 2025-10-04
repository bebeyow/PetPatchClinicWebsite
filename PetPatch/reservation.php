<?php
include "connect.php";

session_start();

// Secure way to get user ID
$userId = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 0;

// Get user details if logged in
$userName = 'Guest';
$userEmail = '';

if($userId) {
    $stmt = $connect->prepare("SELECT username, email FROM user WHERE user_id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();

    if($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $userName = htmlspecialchars($row['username'], ENT_QUOTES, 'UTF-8');
        $userEmail = htmlspecialchars($row['email'], ENT_QUOTES, 'UTF-8');
    }
}

// Pet types data
$pet_types = [
    'Mammals' => ['Dog', 'Cat', 'Rabbit/Bunny', 'Guinea Pigs', 'Hamster', 'Ferrets', 'Mice', 'Pig'],
    'Birds' => ['Parakeet', 'Cockatiel', 'Dove', 'Finch', 'Parrot'],
    'Reptiles' => ['Bearded Dragon', 'Gecko', 'Python', 'Cobra', 'Chameleon'],
    'Amphibians' => ['Axolotl', 'Salamander', 'Frog', 'Newt']
];

// Get unavailable dates
$unavailableDates = [];
$result = mysqli_query($connect, "SELECT date FROM unavailable_dates");
if($result) {
    while($row = mysqli_fetch_assoc($result)) {
        $unavailableDates[] = $row['date'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pet Patch Clinic - Reservation</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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
            --text: #444;
            --border: #e0e0e0;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            background-color: #f8f0ff;
            background-image: linear-gradient(135deg, #f8f9ff 0%, #f8f0ff 100%);
            color: var(--text);
            line-height: 1.6;
            min-height: 100vh;
        }

        .container {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        /* Header Styles */
        .reservation-header {
            background-image: linear-gradient(to right, var(--primary), var(--accent));
            padding: 0 0;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
            height: 100px;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            height: 110px;
            padding: 0 20px;
        }

        .logo {
    display: flex;
    align-items: center; /* Vertically centers the logo */
    height: 100%; /* Takes full header height */
}

.logo img {
    height: 200px; /* Adjust this to make the logo taller */
    width: auto; /* Maintains aspect ratio */
    max-width: 200px; /* Optional: Prevents excessive width */
    object-fit: contain; /* Ensures proper scaling */
    transition: transform 0.3s;
}

        .logo:hover img {
            transform: scale(1.05);
        }

        .nav-links {
            display: flex;
            list-style: none;
            gap: 15px;
        }

        .nav-button {
            color: white;
            text-decoration: none;
            font-weight: 600;
            padding: 8px 16px;
            border-radius: 6px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .nav-button:hover {
            background-color: rgba(255, 255, 255, 0.2);
            transform: translateY(-2px);
        }

        /* Main Content Styles */
        .main-content {
            padding: 30px 0 50px;
            animation: fadeIn 0.6s ease-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .form-title {
            text-align: center;
            margin-bottom: 40px;
        }

        .form-title h1 {
            color: var(--primary);
            font-size: 2.5rem;
            margin-bottom: 10px;
            font-weight: 700;
            background: linear-gradient(to right, var(--primary), var(--secondary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .form-title p {
            color: var(--text);
            font-size: 1.1rem;
            max-width: 600px;
            margin: 0 auto;
        }

        /* Form Container */
        .form-container {
            display: flex;
            flex-wrap: wrap;
            gap: 30px;
            margin-bottom: 30px;
            justify-content: center;
        }

        /* Card Styles */
        .details-card {
            flex: 1;
            min-width: 350px;
            max-width: 500px;
            background-color: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            position: relative;
        }

        .details-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.12);
        }

        .card-header {
            padding: 20px;
            color: white;
            position: relative;
            overflow: hidden;
        }

        .card-header::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(45deg, rgba(255,255,255,0.1), rgba(255,255,255,0.05));
        }

        .client-details .card-header {
            background-image: linear-gradient(to right, #ff6b9c, #ff8e9c);
        }

        .appointment-details .card-header {
            background-image: linear-gradient(to right, var(--accent), var(--secondary));
        }

        .card-header h2 {
            font-size: 1.5rem;
            font-weight: 600;
            position: relative;
            z-index: 1;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .card-header h2 i {
            font-size: 1.3rem;
        }

        .card-content {
            padding: 25px;
        }

        /* Form Group Styles */
        .form-group {
            margin-bottom: 25px;
            position: relative;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--text);
            font-size: 0.95rem;
        }

        .input-row {
            display: flex;
            gap: 15px;
        }

        .input-row .form-group {
            flex: 1;
            margin-bottom: 0;
        }

        input,
        select {
            width: 100%;
            padding: 14px;
            border: 1px solid var(--border);
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background-color: #fafafa;
        }

        input:focus,
        select:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(171, 82, 205, 0.2);
            background-color: white;
        }

        /* Button Styles */
        .btn {
            padding: 14px 24px;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .check-btn {
            background-image: linear-gradient(to right, var(--secondary), var(--accent));
            color: white;
            width: 100%;
            margin-bottom: 15px;
        }

        .check-btn:hover {
            background-image: linear-gradient(to right, #e55b8c, #b651ce);
            box-shadow: 0 4px 15px rgba(201, 97, 222, 0.3);
            transform: translateY(-2px);
        }

        .submit-btn {
            background-image: linear-gradient(to right, var(--accent), var(--secondary));
            color: white;
            padding: 16px 40px;
            font-size: 1.1rem;
            box-shadow: 0 4px 15px rgba(171, 82, 205, 0.3);
        }

        .submit-btn:hover {
            background-image: linear-gradient(to right, #9c4dcc, #d45fa8);
            box-shadow: 0 6px 20px rgba(171, 82, 205, 0.4);
            transform: translateY(-2px);
        }

        .submit-container {
            display: flex;
            justify-content: center;
            margin-top: 40px;
        }

        /* Availability Result Styles */
        .availability-result {
            padding: 12px;
            border-radius: 8px;
            text-align: center;
            margin-bottom: 15px;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .success {
            background-color: rgba(76, 175, 80, 0.1);
            color: var(--success);
            border: 1px solid rgba(76, 175, 80, 0.3);
        }

        .error {
            background-color: rgba(244, 67, 54, 0.1);
            color: var(--danger);
            border: 1px solid rgba(244, 67, 54, 0.3);
        }

        .warning {
            background-color: rgba(255, 152, 0, 0.1);
            color: var(--warning);
            border: 1px solid rgba(255, 152, 0, 0.3);
        }

        /* Utility Classes */
        .hidden {
            display: none !important;
        }

        /* Responsive Styles */
        @media (max-width: 768px) {
            .form-container {
                flex-direction: column;
            }

            .details-card {
                width: 100%;
                min-width: auto;
            }

            .input-row {
                flex-direction: column;
                gap: 15px;
            }

            .nav-links {
                gap: 10px;
            }

            .nav-button {
                padding: 6px 10px;
                font-size: 0.9rem;
            }

            .form-title h1 {
                font-size: 2rem;
            }

            .form-title p {
                font-size: 1rem;
            }
        }

        /* Flatpickr Calendar Customization */
        .flatpickr-calendar {
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15) !important;
            border-radius: 12px !important;
            font-family: 'Poppins', sans-serif !important;
        }

        .flatpickr-day.selected {
            background: var(--accent) !important;
            border-color: var(--accent) !important;
        }

        .flatpickr-day.today {
            border-color: var(--secondary) !important;
        }

        .flatpickr-day:hover {
            background: #f8f0ff !important;
        }

        /* SweetAlert Customization */
        .swal2-popup {
            font-family: 'Poppins', sans-serif !important;
            border-radius: 12px !important;
        }

        .swal2-styled.swal2-confirm {
            background-color: var(--accent) !important;
            transition: all 0.3s !important;
        }

        .swal2-styled.swal2-confirm:hover {
            background-color: var(--secondary) !important;
        }

        /* Floating notification */
        .notification {
            position: fixed;
            bottom: 20px;
            right: 20px;
            padding: 15px 25px;
            background: var(--accent);
            color: white;
            border-radius: 10px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
            display: flex;
            align-items: center;
            gap: 10px;
            z-index: 1000;
            transform: translateY(100px);
            opacity: 0;
            transition: all 0.4s ease;
        }

        .notification.show {
            transform: translateY(0);
            opacity: 1;
        }

        /* Loading overlay */
        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(255,255,255,0.8);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
        }

        .loading-overlay.active {
            opacity: 1;
            visibility: visible;
        }

        .loading-spinner {
            width: 50px;
            height: 50px;
            border: 4px solid rgba(171, 82, 205, 0.2);
            border-radius: 50%;
            border-top-color: var(--accent);
            animation: spin 1s linear infinite;
            margin-bottom: 15px;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* Pet type indicator */
        .pet-indicator {
            display: inline-block;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            margin-right: 8px;
        }

        .mammal { background-color: #ff6b9c; }
        .bird { background-color: #9c6bff; }
        .reptile { background-color: #6bff9c; }
        .amphibian { background-color: #ff9c6b; }
    </style>
</head>
<body>
    <!-- Loading Overlay -->
    <div class="loading-overlay" id="loadingOverlay">
        <div class="loading-spinner"></div>
        <p>Processing your reservation...</p>
    </div>

    <!-- Notification -->
    <div class="notification" id="notification">
        <i class="fas fa-check-circle"></i>
        <span id="notificationText"></span>
    </div>

    <nav class="reservation-header">
        <div class="container">
            <div class="header">
                <a href="index.php" class="logo">
                    <img src="logo.png" alt="Pet Patch Clinic Logo">
                </a>
                <ul class="nav-links">
                    <li><a href="index.php" class="nav-button"><i class="fas fa-home"></i> HOME</a></li>
                    <li><a href="about.php" class="nav-button"><i class="fas fa-info-circle"></i> ABOUT</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container main-content">
        <div class="form-title">
            <h1><i class="fas fa-paw"></i> Pet Reservation <i class="fas fa-paw"></i></h1>
            <p>Schedule an appointment for your beloved pet with our expert care team</p>
        </div>

        <form action="submit_reservation.php" method="POST" id="reservationForm">
            <div class="form-container">
                <!-- CLIENT DETAILS -->
                <div class="details-card client-details">
                    <div class="card-header">
                        <h2><i class="fas fa-user"></i> Client Details</h2>
                    </div>
                    <div class="card-content">
                            <div class="form-group name-group">
                                <label>Full Name:</label>
                                <div class="input-row">
                                    <div class="form-group">
                                        <input type="text" name="fname" placeholder="First name" required>
                                    </div>
                                    <div class="form-group">
                                        <input type="text" name="lname" placeholder="Last name" required>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group">
                                <label>Email:</label>
                                <input type="email" name="email" value="<?php echo $userEmail; ?>" <?php echo $userId ? 'readonly style="background-color: #f0f0f0;"' : 'required'; ?>>
                            </div>

                        <div class="form-group">
                            <label>Contact Number:</label>
                            <input type="tel" name="phone" placeholder="0912-345-6789" pattern="[0-9]{4}-[0-9]{3}-[0-9]{4}" required>
                            <small style="display:block; margin-top:5px; color:#666;">Format: 0912-345-6789</small>
                        </div>

                        <div class="form-group">
                            <label>Pet Group:</label>
                            <select id="petGroup" name="pet_group" required>
                                <option value="">Select Pet Group:</option>
                                <option value="Mammals">Mammals</option>
                                <option value="Birds">Birds</option>
                                <option value="Reptiles">Reptiles</option>
                                <option value="Amphibians">Amphibians</option>
                            </select>
                        </div>

                        <div id="petTypeContainer" class="form-group hidden">
                            <label>Pet Type:</label>
                            <select name="pet_type" id="petType" required>
                                <!-- Options will be populated by JavaScript -->
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Pet Name:</label>
                            <input type="text" name="pet_name" placeholder="Ex. Brownie" required>
                        </div>

                        <div class="form-group">
                            <label>Pet Breed:</label>
                            <input type="text" name="pet_breed" placeholder="Siberian Husky or N/A" required>
                        </div>
                    </div>
                </div>

                <!-- APPOINTMENT DETAILS -->
                <div class="details-card appointment-details">
                    <div class="card-header">
                        <h2><i class="fas fa-calendar-alt"></i> Appointment Details</h2>
                    </div>
                    <div class="card-content">
                        <div class="form-group">
                            <label>Type of Service:</label>
                            <select name="service" id="service" required>
                                <option value="">Select Service:</option>
                                <?php
                                $sql = "SELECT * FROM `services` ORDER BY name ASC";
                                $result = mysqli_query($connect, $sql);

                                if ($result && mysqli_num_rows($result) > 0) {
                                    while($row = mysqli_fetch_assoc($result)) {
                                        echo '<option value="' . htmlspecialchars($row['name']). '">'. htmlspecialchars($row['name']) . ' - ₱' . htmlspecialchars($row['fee']) .'</option>';
                                    }
                                } else {
                                    echo '<option disabled>No Services Available</option>';
                                }
                                ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="datePicker">Appointment Date:</label>
                            <input type="text" id="datePicker" name="appointment_date" placeholder="Select date" required>
                        </div>

                        <button type="button" id="checkAvailability" class="btn check-btn">
                            <i class="fas fa-calendar-check"></i> Check Availability
                        </button>

                        <div id="resultContainer">
                            <p id="result" class="availability-result hidden"></p>
                        </div>

                        <div id="teamAvailability" class="hidden" style="margin-top: 15px; padding: 15px; background-color: #f8f8f8; border-radius: 8px;">
                            <h3 style="margin-top: 0; color: var(--primary);">Team Availability</h3>
                            <div id="teamAvailabilityContent"></div>
                            <p style="margin-top: 15px; font-size: 0.9em; color: #666;">
                                <i class="fas fa-info-circle"></i> If your preferred specialist is unavailable,
                                you can still make a reservation and we'll assign the best available team member.
                            </p>
                        </div>

                        <div id="timeSelection" class="hidden">
                            <div class="form-group">
                                <label for="timeOption">Time Preference:</label>
                                <select id="timeOption" name="appointment_time" required>
                                    <option value="">Select Option</option>
                                    <option value="morning">Morning (9AM-12PM)</option>
                                    <option value="afternoon">Afternoon (1PM-5PM)</option>
                                    <option value="specific">Specific Time</option>
                                </select>
                            </div>

                            <div class="form-group hidden" id="specificTimeGroup">
                                <label>Preferred Time:</label>
                                <input type="time" id="specificTime" name="specific_time" min="09:00" max="17:00" step="1800">
                                <small style="display:block; margin-top:5px; color:#666;">Clinic hours: 9AM - 5PM</small>
                            </div>

                            <div class="form-group">
                                <label>Special Requests:</label>
                                <textarea name="requests" placeholder="Any special instructions for our team..." style="width:100%; padding:12px; border-radius:8px; border:1px solid var(--border);"></textarea>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="submit-container">
                <button type="submit" name="save" id="confirmButton" class="btn submit-btn hidden">
                    <i class="fas fa-check-circle"></i> Confirm Appointment
                </button>
            </div>
        </form>
    </div>

    <script>
        // Pet types data
        const petTypes = <?php echo json_encode($pet_types); ?>;

        // Unavailable dates from PHP
        const unavailableDates = <?php echo json_encode($unavailableDates); ?>;

        // DOM elements
        const petGroupSelect = document.getElementById('petGroup');
        const petTypeContainer = document.getElementById('petTypeContainer');
        const petTypeSelect = document.getElementById('petType');
        const datePicker = document.getElementById('datePicker');
        const checkAvailabilityBtn = document.getElementById('checkAvailability');
        const resultContainer = document.getElementById('result');
        const timeSelection = document.getElementById('timeSelection');
        const timeOptionSelect = document.getElementById('timeOption');
        const specificTimeGroup = document.getElementById('specificTimeGroup');
        const specificTimeInput = document.getElementById('specificTime');
        const confirmButton = document.getElementById('confirmButton');
        const reservationForm = document.getElementById('reservationForm');
        const loadingOverlay = document.getElementById('loadingOverlay');
        const notification = document.getElementById('notification');
        const notificationText = document.getElementById('notificationText');

        // Initialize date picker with config
        flatpickr(datePicker, {
            dateFormat: "Y-m-d",
            minDate: "today",
            disable: unavailableDates,
            onOpen: function() {
                // Show notification if dates are disabled
                if(unavailableDates.length > 0) {
                    showNotification(`${unavailableDates.length} dates unavailable for booking`, 'warning');
                }
            }
        });

        // Handle pet group selection
        petGroupSelect.addEventListener('change', function() {
            const selectedGroup = this.value;

            if (selectedGroup) {
                // Clear previous options
                petTypeSelect.innerHTML = '<option value="">Select Pet Type</option>';

                // Add new options based on selected group
                petTypes[selectedGroup].forEach(type => {
                    const option = document.createElement('option');
                    option.value = type;
                    option.textContent = type;

                    // Add indicator based on pet group
                    const indicator = document.createElement('span');
                    indicator.className = 'pet-indicator ' + selectedGroup.toLowerCase();
                    option.prepend(indicator);

                    petTypeSelect.appendChild(option);
                });

                // Show pet type selection
                petTypeContainer.classList.remove('hidden');
            } else {
                petTypeContainer.classList.add('hidden');
            }
        });

        // Handle time option selection
        timeOptionSelect.addEventListener('change', function() {
            if (this.value === 'specific') {
                specificTimeGroup.classList.remove('hidden');
                specificTimeInput.required = true;
            } else {
                specificTimeGroup.classList.add('hidden');
                specificTimeInput.required = false;
            }
        });

        // Check availability
        checkAvailabilityBtn.addEventListener('click', function() {
            const selectedDate = datePicker.value;
            const selectedService = document.getElementById('service').value;

            if(!selectedDate) {
                showResult('Please select a date first.', 'warning');
                return;
            }

            // Show loading
            loadingOverlay.classList.add('active');

            // First check if date is unavailable
            if(unavailableDates.includes(selectedDate)) {
                loadingOverlay.classList.remove('active');
                showResult('This date is not available. Please choose another.', 'error');
                timeSelection.classList.add('hidden');
                confirmButton.classList.add('hidden');
                document.getElementById('teamAvailability').classList.add('hidden');
                return;
            }

            // Fetch team availability for the selected date
            fetch(`get_team_availability.php?date=${selectedDate}&service=${encodeURIComponent(selectedService)}`)
                .then(response => response.json())
                .then(data => {
                    loadingOverlay.classList.remove('active');

                    // Show availability result
                    showResult('This date is available! Please select your time preference.', 'success');
                    timeSelection.classList.remove('hidden');
                    confirmButton.classList.remove('hidden');

                    // Reset time selection
                    timeOptionSelect.value = '';
                    specificTimeGroup.classList.add('hidden');

                    // Display team availability
                    const teamAvailability = document.getElementById('teamAvailability');
                    const teamAvailabilityContent = document.getElementById('teamAvailabilityContent');

                    let html = '';

                    // Display available team members
                    if (data.team_members && data.team_members.length > 0) {
                        html += '<div style="margin-bottom: 10px; font-weight: 600;">Specialists available for this service:</div>';
                        html += '<ul style="list-style-type: none; padding: 0;">';

                        data.team_members.forEach(member => {
                            const availabilityClass = member.available ? 'success' : 'error';
                            const availabilityText = member.available ? 'Available' : 'Booked';
                            const isSpecialist = member.is_specialist ? '<span style="background-color: #e6f7ff; color: #0066cc; padding: 2px 6px; border-radius: 4px; font-size: 0.8em; margin-left: 5px;">Specialist</span>' : '';

                            html += `<li style="margin-bottom: 8px; padding: 8px; background-color: ${member.available ? '#f0fff0' : '#fff0f0'}; border-radius: 4px;">
                                <strong>${member.name}</strong> - ${member.specialization} ${isSpecialist}
                                <span style="float: right; font-weight: bold; color: ${member.available ? 'green' : 'red'};">
                                    ${availabilityText}
                                </span>
                            </li>`;
                        });

                        html += '</ul>';
                    } else {
                        html += '<p>No available team members found for this date.</p>';
                    }

                    // Display unavailable team members
                    if (data.unavailable_team_members && data.unavailable_team_members.length > 0) {
                        html += '<div style="margin: 15px 0 10px 0; font-weight: 600;">Team members unavailable on this date:</div>';
                        html += '<ul style="list-style-type: none; padding: 0;">';

                        data.unavailable_team_members.forEach(member => {
                            const reason = member.reason ? ` - <span style="font-style: italic; color: #666;">${member.reason}</span>` : '';

                            html += `<li style="margin-bottom: 8px; padding: 8px; background-color: #fff0f0; border-radius: 4px;">
                                <strong>${member.name}</strong> - ${member.specialization}${reason}
                                <span style="float: right; font-weight: bold; color: red;">
                                    Unavailable
                                </span>
                            </li>`;
                        });

                        html += '</ul>';
                    }

                    if (html) {
                        teamAvailabilityContent.innerHTML = html;
                        teamAvailability.classList.remove('hidden');
                    } else {
                        teamAvailabilityContent.innerHTML = '<p>No team member information available.</p>';
                        teamAvailability.classList.remove('hidden');
                    }
                })
                .catch(error => {
                    console.error('Error fetching team availability:', error);
                    loadingOverlay.classList.remove('active');

                    // Still show the time selection even if team availability fetch fails
                    showResult('This date is available! Please select your time preference.', 'success');
                    timeSelection.classList.remove('hidden');
                    confirmButton.classList.remove('hidden');

                    // Reset time selection
                    timeOptionSelect.value = '';
                    specificTimeGroup.classList.add('hidden');
                });
        });
        // Form submission
reservationForm.addEventListener('submit', function(event) {
    event.preventDefault();

    // Basic validation
    const emailInput = reservationForm.querySelector('input[name="email"]');
    if (!emailInput.value) {
        showNotification('Email is required', 'error');
        emailInput.focus();
        return;
    }

    // Show loading
    loadingOverlay.classList.add('active');

    // Collect form data
    const formData = new FormData(reservationForm);
    formData.append('save', 'true');

    // Debug - log form data
    console.log("Form data being sent:");
    for (let pair of formData.entries()) {
        console.log(pair[0] + ': ' + pair[1]);
    }

    // Send data to server
    fetch('submit_reservation.php', {
        method: 'POST',
        body: formData
    })
    .then(async response => {
        // First clone the response so we can read it multiple times if needed
        const responseClone = response.clone();

        try {
            // First try to parse as JSON
            const data = await response.json();
            console.log("Raw response data:", data);

            if (!response.ok) {
                // If response wasn't OK, use the error message from JSON
                throw new Error(data.message || 'Request failed');
            }

            return data;
        } catch (jsonError) {
            console.error("JSON parsing error:", jsonError);
            // If JSON parsing fails, try reading as text
            try {
                const text = await responseClone.text();
                console.error("Raw response text:", text);
                throw new Error(`Invalid JSON response: ${text}`);
            } catch (textError) {
                throw new Error('Failed to read response: ' + textError.message);
            }
        }
    })
    .then(data => {
        console.log('Server response:', data);
        loadingOverlay.classList.remove('active');

        if(data.success) {
            // Show success message with team assignment info
            let successTitle = "Appointment Booked!";
            let successFooter = 'A confirmation has been sent to your email';

            // Check if a team member was assigned
            if (data.team_assigned === false) {
                successTitle = "Appointment Booked - Pending Assignment";
                successFooter = 'Your appointment is pending team member assignment';
            }

            Swal.fire({
                title: successTitle,
                html: `
                    <div style="text-align:left; margin-top:20px;">
                        <p><strong>Reservation ID:</strong> ${data.id}</p>
                        <p><strong>Date:</strong> ${datePicker.value}</p>
                        <p><strong>Time:</strong> ${timeOptionSelect.options[timeOptionSelect.selectedIndex].text}</p>
                        <p><strong>Pet:</strong> ${petTypeSelect.value} named ${reservationForm.pet_name.value}</p>
                    </div>
                `,
                icon: "success",
                confirmButtonText: "Done",
                confirmButtonColor: "#ab52cd",
                footer: successFooter
            }).then(() => {
                // Reset form
                reservationForm.reset();
                resultContainer.classList.add('hidden');
                timeSelection.classList.add('hidden');
                confirmButton.classList.add('hidden');
                petTypeContainer.classList.add('hidden');

                // Show notification
                showNotification('Appointment booked successfully!', 'success');
            });
        } else {
            // Show error message
            Swal.fire({
                title: "Error",
                text: data.message || "Failed to book appointment",
                icon: "error",
                confirmButtonColor: "#ab52cd"
            });
        }
    })
    .catch(error => {
        console.error('Fetch error:', error);
        loadingOverlay.classList.remove('active');
        Swal.fire({
            title: "Error",
            text: "An error occurred while processing your request: " + error.message,
            icon: "error",
            confirmButtonColor: "#ab52cd"
        });
    });
});

        // Helper function to show result message
        function showResult(message, type) {
            resultContainer.textContent = message;
            resultContainer.className = 'availability-result ' + type;
            resultContainer.classList.remove('hidden');

            // Add appropriate icon
            const icon = type === 'success' ? 'fa-check-circle' :
                         type === 'error' ? 'fa-times-circle' : 'fa-exclamation-circle';

            resultContainer.innerHTML = `<i class="fas ${icon}"></i> ${message}`;
        }

        // Notification system
        function showNotification(message, type = 'success') {
            notificationText.textContent = message;

            // Set color based on type
            if(type === 'success') {
                notification.style.background = 'linear-gradient(to right, var(--success), #6bbf59)';
            } else if(type === 'error') {
                notification.style.background = 'linear-gradient(to right, var(--danger), #e53935)';
            } else if(type === 'warning') {
                notification.style.background = 'linear-gradient(to right, var(--warning), #fb8c00)';
            } else {
                notification.style.background = 'linear-gradient(to right, var(--accent), var(--secondary))';
            }

            notification.classList.add('show');

            // Hide after 3 seconds
            setTimeout(() => {
                notification.classList.remove('show');
            }, 3000);
        }
        // Email validation is now handled in the main form submission handler
    </script>
</body>
</html>