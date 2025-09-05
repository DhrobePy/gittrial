<?php
session_start();
include 'db.php'; // Include the database connection

// Ensure the user is logged in and is an admin
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['username'] !== 'ziead') {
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
    <title>User Management</title>

    <!-- Font Awesome CDN Link -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">

    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500&display=swap" rel="stylesheet">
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
            background-color: rgba(52, 58, 64, 0.9); /* Slight transparency */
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

        /* Grid container styling for buttons */
        .button-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); /* Responsive grid */
            gap: 20px;
            width: 100%;
            max-width: 900px;
            margin: 0 auto;
        }

        /* Glassmorphism button styles */
        .button-container button {
            background: rgba(255, 255, 255, 0.3); /* Darker background with 85% opacity */
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.7); /* Lighter border to keep a glass effect */
            padding: 15px 30px;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 500;
            cursor: pointer;
            backdrop-filter: blur(8px); /* Slight blur for a glass effect */
            transition: all 0.3s ease;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1); /* Soft shadow for depth */
            text-align: center;
        }

        /* Adding icons with button labels */
        .button-container button i {
            display: block;
            margin-bottom: 10px;
            font-size: 20px; /* Icon size */
        }

        .button-container button:hover {
            background-color: #0056b3; /* Enhanced shadow for hover */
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
    <button class="home-icon" onclick="window.location.href='admin.php'"><i class="fas fa-home"></i></button>
    <h1><i class="fas fa-users-cog"></i> User Management</h1>
    <!-- Logout Icon -->
    <button class="logout-icon" onclick="window.location.href='?action=logout'"><i class="fas fa-sign-out-alt"></i></button>
</header>

<!-- Grid Button Options -->
<div class="button-container">
    <button onclick="window.location.href='add_user.php'"><i class="fas fa-user-plus"></i>Add User</button>
    <button onclick="window.location.href='edit_user.php'"><i class="fas fa-user-edit"></i>Edit User</button>
</div>

</body>
</html>