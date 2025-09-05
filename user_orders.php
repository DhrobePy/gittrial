<?php
session_start();
include 'db.php'; // Include the database connection

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Ensure the user is logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php?logged_in=false");
    exit();
}

// Fetch orders with optional filtering
$filter = "";
if (isset($_POST['search'])) {
    $filter = htmlspecialchars($_POST['filter']);
    $query = "
        SELECT orders_srg.id AS order_id, orders_srg.created_at, orders_srg.total_amount, orders_srg.payment_option,
               customer_info_srg.name AS customer_name, customer_info_srg.contact AS customer_contact
        FROM orders_srg
        JOIN customer_info_srg ON orders_srg.customer_id = customer_info_srg.id
        WHERE orders_srg.id LIKE '%$filter%'
        OR customer_info_srg.name LIKE '%$filter%'
        OR customer_info_srg.contact LIKE '%$filter%'
        OR orders_srg.created_at LIKE '%$filter%'
        ORDER BY orders_srg.created_at DESC
    ";
} else {
    $query = "
        SELECT orders_srg.id AS order_id, orders_srg.created_at, orders_srg.total_amount, orders_srg.payment_option,
               customer_info_srg.name AS customer_name, customer_info_srg.contact AS customer_contact
        FROM orders_srg
        JOIN customer_info_srg ON orders_srg.customer_id = customer_info_srg.id
        ORDER BY orders_srg.created_at DESC
    ";
}

$result = $conn->query($query);

if (!$result) {
    die("Error fetching orders: " . $conn->error);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orders - Ujjal Flour Mills</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500&display=swap" rel="stylesheet">
    <style>
        body {
            background-color: #f4f4f4;
            font-family: 'Roboto', sans-serif;
            margin: 0;
            padding: 20px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .header h1 {
            margin: 0;
            font-size: 24px;
        }

        .button-group {
            display: flex;
            gap: 10px;
        }

        .button-group button {
            background-color: #007bff;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 4px;
            cursor: pointer;
        }

        .button-group button:hover {
            background-color: #0056b3;
        }

        .search-bar {
            width: calc(100% - 110px);
            padding: 10px;
            border-radius: 4px;
            border: 1px solid #ddd;
            margin-right: 10px;
        }

        .search-button {
            padding: 10px;
            border-radius: 4px;
            border: none;
            background-color: #007bff;
            color: white;
            cursor: pointer;
        }

        .search-button:hover {
            background-color: #0056b3;
        }

        .order-row {
            padding: 15px;
            border: 1px solid #ddd;
            margin-bottom: 10px;
            cursor: pointer;
            transition: all 0.3s;
        }

        .order-row:hover {
            background-color: #f0f0f0;
        }

        .order-details {
            display: none;
            margin-top: 10px;
            padding: 15px;
            background-color: #f8f8f8;
            border: 1px solid #ddd;
        }

        .btn {
            padding: 5px 10px;
            background-color: #007bff;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
        }

        .btn:hover {
            background-color: #0056b3;
        }

        .delete-button {
            background-color: #dc3545;
            margin-left: 10px;
        }

        .delete-button:hover {
            background-color: #c82333;
        }

        .print-button {
            background-color: #28a745;
            margin-left: 10px;
        }

        .print-button:hover {
            background-color: #218838;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Orders</h1>
            <div class="button-group">
                <button onclick="location.href='user_dashboard.php';">Home</button>
                <button onclick="location.href='login.php?logged_in=false';">Logout</button>
            </div>
        </div>

        <form method="POST">
            <input type="text" name="filter" id="search-bar" class="search-bar" placeholder="Search by Order ID, Customer Name, Contact, or Date...">
            <button type="submit" name="search" class="search-button">Search</button>
        </form>

        <div id="orders-list">
            <?php while ($order = $result->fetch_assoc()): ?>
                <div class="order-row" onclick="toggleOrderDetails(<?= htmlspecialchars($order['order_id']) ?>)">
                    <strong>Order ID:</strong> <?= htmlspecialchars($order['order_id']) ?> | 
                    <strong>Customer:</strong> <?= htmlspecialchars($order['customer_name']) ?> | 
                    <strong>Date:</strong> <?= date("d-m-Y", strtotime($order['created_at'])) ?> | 
                    <strong>Total:</strong> <?= htmlspecialchars(number_format($order['total_amount'], 2)) ?> Tk
                </div>
                <div class="order-details" id="order-details-<?= htmlspecialchars($order['order_id']) ?>">
                    <!-- Order details will be loaded here dynamically -->
                    <div id="order-content-<?= htmlspecialchars($order['order_id']) ?>"></div>
                    <!-- Print Receipt Button -->
                    <a href="print_receipt.php?order_id=<?= htmlspecialchars($order['order_id']) ?>" target="_blank" class="btn print-button">Print Receipt</a>
                </div>
            <?php endwhile; ?>
        </div>
    </div>

    <script>
        function toggleOrderDetails(orderId) {
            const details = document.getElementById('order-details-' + orderId);
            if (details.style.display === 'none' || details.style.display === '') {
                details.style.display = 'block';

                // Fetch and display the order details dynamically
                fetch('fetch_order_details.php?order_id=' + orderId)
                    .then(response => response.text())
                    .then(data => {
                        document.getElementById('order-content-' + orderId).innerHTML = data;
                    });
            } else {
                details.style.display = 'none';
            }
        }
    </script>
</body>
</html>
