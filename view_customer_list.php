<?php
session_start();
include 'db.php'; // Include the database connection

// Ensure the user is logged in and is an admin
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['username'] !== 'ziead') {
    header("Location: login.php");
    exit();
}

// Initialize variables for the search
$search_query = "";
$search_conditions = ["previous_due > 0"];  // Ensure only customers with non-zero previous due are shown
$params = [];

// Handle search form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!empty($_POST['customer_name'])) {
        $search_conditions[] = "name LIKE ?";
        $params[] = "%" . $_POST['customer_name'] . "%";
    }
    if (!empty($_POST['contact'])) {
        $search_conditions[] = "contact LIKE ?";
        $params[] = "%" . $_POST['contact'] . "%";
    }
    if (!empty($_POST['business_name'])) {
        $search_conditions[] = "business_name LIKE ?";
        $params[] = "%" . $_POST['business_name'] . "%";
    }
    
    // Construct the search query
    $search_query = "SELECT id, name, business_name, contact, previous_due, credit_limit, last_order_date 
                     FROM customer_info";
    if (!empty($search_conditions)) {
        $search_query .= " WHERE " . implode(' AND ', $search_conditions);
    }
    $search_query .= " ORDER BY previous_due DESC";
}

// Fetch customer list with or without search filter
$stmt = $conn->prepare($search_query ?: "SELECT id, name, business_name, contact, previous_due, credit_limit, last_order_date 
                                         FROM customer_info_srg WHERE previous_due > 0 ORDER BY previous_due DESC");
if (!empty($params)) {
    $stmt->bind_param(str_repeat('s', count($params)), ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Customer List</title>

    <!-- Font Awesome CDN Link -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500&display=swap" rel="stylesheet">

    <style>
        /* Same styling as admin.php for consistency */
        body {
            background-image: url('greet.jpg');
            color: #ffffff;
            font-family: 'Roboto', sans-serif;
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

        header {
            width: 100%;
            padding: 20px;
            background-color: rgba(52, 58, 64, 0.9);
            color: #ffffff;
            display: flex;
            justify-content: center;
            align-items: center;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 1000;
        }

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
            right: 50px;
        }

        .container {
            margin-top: 100px;
            width: 100%;
            max-width: 900px;
            padding: 20px;
            background-color: rgba(255, 255, 255, 0.2);
            border-radius: 10px;
            backdrop-filter: blur(10px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }

        form {
            display: flex;
            justify-content: space-between;
            margin-bottom: 20px;
        }

        input {
            padding: 10px;
            border-radius: 5px;
            border: 1px solid #ddd;
            width: 30%;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        th, td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
        }

        th {
            background-color: rgba(52, 58, 64, 0.8);
            color: white;
        }

        tr:nth-child(even) {
            background-color: rgba(255, 255, 255, 0.1);
        }
    </style>
</head>
<body>

<header>
    <button class="home-icon" onclick="window.location.href='admin.php'"><i class="fas fa-home"></i></button>
    <h1><i class="fas fa-users"></i> View Customer List</h1>
    <button class="logout-icon" onclick="window.location.href='?action=logout'"><i class="fas fa-sign-out-alt"></i></button>
</header>

<div class="container">
    <!-- Search Form -->
    <form action="view_customer_list.php" method="POST">
        <input type="text" name="customer_name" placeholder="Customer Name">
        <input type="text" name="contact" placeholder="Contact">
        <input type="text" name="business_name" placeholder="Business Name">
        <button type="submit">Search</button>
    </form>

    <!-- Customer List Table -->
    <table>
        <thead>
            <tr>
                <th>Customer ID</th>
                <th>Name</th>
                <th>Business Name</th>
                <th>Contact</th>
                <th>Previous Due</th>
                <th>Credit Limit</th>
                <th>Last Order Date</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($row = $result->fetch_assoc()): ?>
            <tr onclick="window.open('customer_profile.php?id=<?= $row['id'] ?>', '_blank')">
                <td><?= htmlspecialchars($row['id']) ?></td>
                <td><?= htmlspecialchars($row['name']) ?></td>
                <td><?= htmlspecialchars($row['business_name']) ?></td>
                <td><?= htmlspecialchars($row['contact']) ?></td>
                <td><?= htmlspecialchars($row['previous_due']) ?></td>
                <td><?= htmlspecialchars($row['credit_limit']) ?></td>
                <td><?= htmlspecialchars($row['last_order_date']) ?></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

</body>
</html>
