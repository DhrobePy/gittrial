<?php
session_start();
include 'header.php'; // Include the common header
include 'db.php'; // Include the database connection

// Ensure the user is logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POS Page - Ujjal Flour Mills</title>
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500&display=swap" rel="stylesheet">
    
    <!-- Font Awesome CDN Link (If needed) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">

    <style>
        /* Global Reset */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Roboto', sans-serif;
        }

        body {
            background-image: url('greet.jpg'); /* Ensure the path to your background image is correct */
            background-size: cover;
            background-position: center;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            justify-content: flex-start;
            align-items: center;
            color: #ffffff;
            margin: 0;
        }

        .header {
            width: 100%;
            padding: 15px;
            background-color: rgba(31, 31, 31, 0.9);
            color: white;
            display: flex;
            justify-content: center;
            align-items: center;
            position: fixed; /* Fixed at the top */
            top: 0;
            left: 0;
            z-index: 1000; /* Ensures header is on top of other elements */
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.5);
        }

        .header h1 {
            font-size: 28px;
            text-shadow: 2px 2px 5px rgba(0, 0, 0, 0.5);
        }

        .header .home-icon,
        .header .logout-icon {
            position: absolute;
            background: none;
            border: none;
            color: white;
            cursor: pointer;
            font-size: 24px;
        }

        .header .home-icon {
            left: 20px;
        }

        .header .logout-icon {
            right: 20px;
        }

        /* Add padding to body to avoid overlap with fixed header */
        body {
            padding-top: 80px; /* Adjust according to header height */
        }

        /* Glassmorphism effect */
        .container {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            padding: 30px;
            max-width: 800px;
            width: 90%; /* Adjusted width for better responsiveness */
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.37);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.18);
            display: flex;
            justify-content: center;
            align-items: center;
            margin-top: 30px;
        }

        /* Buttons */
        .button-container {
            display: flex;
            flex-wrap: wrap; /* Allow wrapping on smaller screens */
            gap: 20px;
            justify-content: center;
        }

        .button-container button {
            background: rgba(255, 255, 255, 0.3); /* Transparent white with glass effect */
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.7);
            padding: 15px 30px;
            border-radius: 12px;
            font-size: 16px;
            cursor: pointer;
            backdrop-filter: blur(8px); /* Glassmorphism blur */
            transition: all 0.3s ease;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
            min-width: 200px; /* Ensure buttons have a minimum width on smaller screens */
        }

        .button-container button:hover {
            background-color: #0056b3;
            transform: scale(1.05); /* Hover effect with slight scale */
        }

        .button-container button i {
            display: block;
            margin-bottom: 8px;
            font-size: 20px;
        }

        /* Responsive Design for Small Screens */
        @media (max-width: 768px) {
            .container {
                padding: 20px; /* Reduce padding on smaller screens */
                width: 95%; /* Increase width for smaller screens */
            }

            .button-container button {
                font-size: 14px; /* Reduce font size for buttons on smaller screens */
                padding: 12px 20px; /* Reduce padding for buttons on smaller screens */
                min-width: 150px; /* Adjust the minimum width */
            }

            .button-container {
                gap: 10px; /* Reduce gap between buttons on smaller screens */
            }
        }
    </style>
</head>
<body>

<!-- Header with title, home icon, and logout button -->
<div class="header">
    <!-- Home Icon to route to user dashboard -->
    <button class="home-icon" onclick="window.location.href='user_dashboard.php'"><i class="fas fa-home"></i></button>
    <h1>POS Dashboard</h1>
    <!-- Logout Icon -->
    <button class="logout-icon" onclick="window.location.href='greet.php'"><i class="fas fa-sign-out-alt"></i></button>
</div>

<!-- POS Container with Walk-In and Existing Customer Buttons -->
<div class="container">
    <div class="button-container">
        <button onclick="window.location.href='pos_walkin.php'"><i class="fas fa-walking"></i> Walk-In Customer</button>
        <button onclick="window.location.href='pos_existing.php'"><i class="fas fa-user"></i> Existing Customer</button>
    </div>
</div>

</body>
</html>
