<?php
session_start();
include 'db.php'; // Include the database connection

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['username'] !== 'ziead') {
    header("Location: login.php");
    exit();
}

$start_date = $_GET['start_date'] ?? null;
$end_date = $_GET['end_date'] ?? null;

// Prepare and execute the query based on whether start and end dates are provided
$query = "SELECT order_id, customer_name, total_amount, created_at, user FROM orders_saved_srg WHERE status = 'Delivered'";

$params = [];
$types = "";

if ($start_date && $end_date) {
    $query .= " AND created_at BETWEEN ? AND ?";
    $params[] = $start_date;
    $params[] = $end_date;
    $types .= "ss"; // 's' is the type for string which includes dates
}

$query .= " ORDER BY created_at DESC";

$stmt = $conn->prepare($query);

// Dynamically bind parameters
if ($params) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$results = $stmt->get_result();

if (!$results) {
    die("Error fetching orders: " . $conn->error);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delivery Queue</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500&display=swap" rel="stylesheet">
    <!-- Include styles for body, header, table, etc. here -->

    <style>
        /* Body and global reset */
        body, *, *::before, *::after {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Roboto', sans-serif;
        }

        body {
            background-image: url('greet.jpg'); /* Ensure this image path is correct */
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            color: #333;
            padding-top: 70px; /* Adjusted for header */
        }

        /* Header styles */
        header {
            position: fixed;
            top: 0;
            width: 100%;
            background-color: rgba(52, 58, 64, 0.9); /* Semi-transparent background */
            color: white;
            padding: 10px 20px;
            text-align: center;
            z-index: 1000;
        }

        /* Table styles with glassmorphism effect */
        table {
            width: 100%;
            max-width: 96%; /* Prevent overflow */
            margin: 20px auto;
            border-collapse: collapse;
            backdrop-filter: blur(10px);
            background: rgba(255, 255, 255, 0.3); /* Semi-transparent with blur effect */
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
            border-radius: 12px;
        }

        th, td {
            padding: 12px 15px;
            border: 1px solid rgba(255, 255, 255, 0.7);
        }

        th {
            background-color: rgba(52, 58, 64, 0.9);
            color: white;
        }

        /* Responsive handling for small devices */
        @media (max-width: 768px) {
            table, thead, tbody, th, td, tr {
                display: block;
            }

            thead tr {
                position: absolute;
                top: -9999px;
                left: -9999px;
            }

            tr { border: 1px solid #ccc; }

            td {
                border: none;
                border-bottom: 1px solid #eee;
                position: relative;
                padding-left: 50%;
            }

            td:before {
                position: absolute;
                top: 6px;
                left: 6px;
                width: 45%;
                padding-right: 10px;
                white-space: nowrap;
                content: attr(data-label);
                color: #000;
                font-weight: bold;
            }
        }
    </style>
    </head>
    
    <body>
    <header>
        <h1>Delivery Queue</h1>
        <!-- Date Filter Form -->
        <form action="" method="GET">
            <label for="start_date">Start Date:</label>
            <input type="date" id="start_date" name="start_date" value="<?= htmlspecialchars($start_date) ?>">
            <label for="end_date">End Date:</label>
            <input type="date" id="end_date" name="end_date" value="<?= htmlspecialchars($end_date) ?>">
            <button type="submit">Filter</button>
        </form>
    </header>
    <table>
        <thead>
            <tr>
                <th>Order ID</th>
                <th>Customer Name</th>
                <th>Total Amount</th>
                <th>Created At</th>
                <th>Booked By</th>
                <th>Details</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($row = $results->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($row['order_id']) ?></td>
                    <td><?= htmlspecialchars($row['customer_name']) ?></td>
                    <td><?= number_format($row['total_amount'], 2) ?> Tk</td>
                    <td><?= htmlspecialchars(date('Y-m-d H:i:s', strtotime($row['created_at']))) ?></td>
                    <td><?= htmlspecialchars($row['user']) ?></td>
                    <td><a href="delivery_que.php?order_id=<?= $row['order_id'] ?>">View Details</a></td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</body>
</html>