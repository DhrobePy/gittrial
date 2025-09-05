<?php
session_start();
include 'db.php'; // Include the database connection

// Ensure the user is logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

// Handle logout action
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_destroy();
    header("Location: login.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports</title>

    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500&display=swap" rel="stylesheet">
    
    <!-- Font Awesome CDN Link (If needed) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    
    <style>
        /* Global reset */
        *,
        *::before,
        *::after {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Roboto', sans-serif;
        }

        /* Body styling */
        body {
            background-image: url('greet.jpg');
            color: #333;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 20px;
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
        }

        /* Header styling */
        header {
            width: 100%;
            padding: 20px;
            background-color: rgba(52, 58, 64, 0.9);
            color: #ffffff;
            display: flex;
            justify-content: center;
            align-items: center;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            position: fixed;
            top: 0;
            left: 0;
            z-index: 1000;
        }

        /* Add padding to body to prevent overlap with header */
        body {
            padding-top: 80px;
        }

        /* Header elements */
        header h1 {
            font-size: 28px;
        }

        header .home-icon,
        header .logout-icon {
            position: absolute;
            background: none;
            border: none;
            color: white;
            cursor: pointer;
            font-size: 24px;
        }

        header .home-icon {
            left: 20px;
        }

        header .logout-icon {
            right: 20px;
        }

        /* Container for the button */
        .button-container {
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto;
            width: 100%;
            max-width: 900px;
        }

        /* Glassmorphism button styles */
        .button-container button {
            background: rgba(255, 255, 255, 0.3);
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.7);
            padding: 15px 30px;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 500;
            cursor: pointer;
            backdrop-filter: blur(8px);
            transition: all 0.3s ease;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
            text-align: center;
            margin-top: 20px;
        }

        /* Adding icon with button label */
        .button-container button i {
            display: block;
            margin-bottom: 10px;
            font-size: 20px;
        }

        .button-container button:hover {
            background-color: #0056b3;
        }

        /* Responsive design for mobile */
        @media (max-width: 768px) {
            header h1 {
                font-size: 24px;
            }

            header .home-icon, 
            header .logout-icon {
                font-size: 20px;
            }
        }

    </style>
</head>
<body>

<!-- Header with title, home icon, and logout button -->
<header>
    <!-- Home Icon -->
    <button class="home-icon" onclick="window.location.href='user_dashboard.php'"><i class="fas fa-home"></i></button>
    <h1><i class="fas fa-chart-line"></i> Reports</h1>
    <!-- Logout Icon -->
    <button class="logout-icon" onclick="window.location.href='?action=logout'"><i class="fas fa-sign-out-alt"></i></button>
</header>

<!-- Single Button for Daily Sales Report -->
<div class="button-container">
    <button onclick="window.location.href='user_daily_sales_report.php'"><i class="fas fa-calendar-day"></i>User Daily Sales Report</button>
</div>

</body>
</html>
