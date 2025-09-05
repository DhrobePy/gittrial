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
    <title>Admin Reports</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500&display=swap" rel="stylesheet">
    <style>
        body {
            background-color: #121212;
            color: #ffffff;
            font-family: 'Roboto', sans-serif;
            margin: 0;
            padding: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            min-height: 100vh;
        }

        .header {
            width: 100%;
            padding: 15px;
            background-color: #1f1f1f;
            color: white;
            display: flex;
            justify-content: center;
            align-items: center;
            position: relative;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
        }

        .header h1 {
            font-size: 24px;
            margin: 0;
        }

        .header .home-icon, .header .logout-icon {
            position: absolute;
            background: none;
            border: none;
            color: white;
            cursor: pointer;
            font-size: 20px;
        }

        .header .home-icon {
            left: 20px;
        }

        .header .logout-icon {
            right: 20px;
        }

        .button-container {
            display: flex;
            justify-content: space-around;
            flex-wrap: wrap;
            gap: 15px;
            margin: 20px 0;
        }

        .button-container button {
            background-color: #007bff;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            transition: background-color 0.3s;
        }

        .button-container button:hover {
            background-color: #0056b3;
        }
    </style>
</head>
<body>

<!-- Header with title, home icon, and logout button -->
<div class="header">
    <!-- Home Icon -->
    <button class="home-icon" onclick="window.location.href='admin.php'">&#x1F3E0;</button>
    <h1>Admin Reports</h1>
    <!-- Logout Icon -->
    <button class="logout-icon" onclick="window.location.href='?action=logout'">&#x1F511;</button>
</div>

<!-- Button Options for Reports -->
<div class="button-container">
    <button onclick="window.location.href='daily_sales_report.php'">Daily Sales Report</button>
    <button onclick="window.location.href='monthly_sales_report.php'">Monthly Sales Report</button>
    <button onclick="window.location.href='yearly_sales_report.php'">Yearly Sales Report</button> <!-- New Yearly Sales Report Button -->
</div>

</body>
</html>
