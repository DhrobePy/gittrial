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

// Handle order archiving (instead of deleting)
if (isset($_GET['delete_order_id']) && isset($_GET['reason'])) {
    $delete_order_id = intval($_GET['delete_order_id']);
    $reason = htmlspecialchars($_GET['reason']);  // Get the reason from the query string

    // First, retrieve the order details before archiving
    $retrieve_query = "SELECT * FROM orders_saved_srg WHERE order_id = ?";
    $stmt = $conn->prepare($retrieve_query);
    $stmt->bind_param("i", $delete_order_id);
    $stmt->execute();
    $order = $stmt->get_result()->fetch_assoc();

    if ($order) {
        // Insert the order details into the archived_orders_srg table
        $archive_query = "
            INSERT INTO archived_orders_srg (original_order_id, customer_id, total_amount, paid, created_at, reason_for_archive)
            VALUES (?, ?, ?, ?, ?, ?)
        ";
        $archive_stmt = $conn->prepare($archive_query);
        $archive_stmt->bind_param("iidsss", 
            $order['order_id'], $order['customer_id'], $order['total_amount'], 
            $order['advance_payment'], $order['created_at'], $reason
        );
        $archive_stmt->execute();

        // Remove the order from orders_saved_srg after archiving
        $delete_query = "DELETE FROM orders_saved_srg WHERE order_id = ?";
        $stmt = $conn->prepare($delete_query);
        $stmt->bind_param("i", $delete_order_id);
        $stmt->execute();
    }

    header("Location: admin_order.php");
    exit();
}

// Fetch orders with optional filtering
$filter = "";
if (isset($_POST['search'])) {
    $filter = htmlspecialchars($_POST['filter']);
    $query = "
        SELECT orders_saved_srg.order_id, orders_saved_srg.order_date, orders_saved_srg.total_amount, orders_saved_srg.payment_option,
               orders_saved_srg.customer_name, orders_saved_srg.customer_contact, orders_saved_srg.status
        FROM orders_saved_srg
        WHERE orders_saved_srg.order_id LIKE '%$filter%'
        OR orders_saved_srg.customer_name LIKE '%$filter%'
        OR orders_saved_srg.customer_contact LIKE '%$filter%'
        OR orders_saved_srg.order_date LIKE '%$filter%'
        ORDER BY orders_saved_srg.order_date DESC
    ";
} else {
    $query = "
        SELECT orders_saved_srg.order_id, orders_saved_srg.order_date, orders_saved_srg.total_amount, orders_saved_srg.payment_option,
               orders_saved_srg.customer_name, orders_saved_srg.customer_contact, orders_saved_srg.status
        FROM orders_saved_srg
        ORDER BY orders_saved_srg.order_date DESC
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

        .status-button {
            background-color: #ffc107; /* Yellow color for status */
            margin-left: 10px;
        }

        .status-button:hover {
            background-color: #e0a800;
        }

        /* Hidden button for archived orders */
        .hidden-access {
            position: fixed;
            bottom: 10px;
            right: 10px;
            background-color: transparent;
            border: none;
            cursor: pointer;
            opacity: 0.2; /* Make it almost invisible */
        }

        .hidden-access:hover {
            opacity: 1; /* Show the button on hover */
        }

    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Orders</h1>
            <div class="button-group">
                <button onclick="location.href='admin.php';">Home</button>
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
                    <strong>Date:</strong> <?= date("d-m-Y", strtotime($order['order_date'])) ?> | 
                    <strong>Total:</strong> <?= htmlspecialchars(number_format($order['total_amount'], 2)) ?> Tk
                </div>
                <div class="order-details" id="order-details-<?= htmlspecialchars($order['order_id']) ?>">
                    <!-- Order details will be loaded here dynamically -->
                    <div id="order-content-<?= htmlspecialchars($order['order_id']) ?>"></div>
                    <button class="btn delete-button" onclick="deleteOrder(<?= htmlspecialchars($order['order_id']) ?>)">Delete</button>
                    <a href="print_receipt.php?order_id=<?= htmlspecialchars($order['order_id']) ?>" target="_blank" class="btn print-button">Print Receipt</a>
                    <button class="btn status-button">Status: <?= htmlspecialchars($order['status']) ?></button>
                </div>
            <?php endwhile; ?>
        </div>
    </div>

    <!-- Hidden button for archived orders, accessible via double-click -->
    <button class="hidden-access" id="hidden-access">
        <img src="hidden_icon.png" alt="hidden access" width="30" height="30">
    </button>

    <script>
        // Archive order with reason prompt
        function deleteOrder(orderId) {
            const reason = prompt("Please enter the reason for deleting this order:");
            if (reason) {
                window.location.href = 'admin_order.php?delete_order_id=' + orderId + '&reason=' + encodeURIComponent(reason);
            }
        }

        // Toggle order details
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

        // Handle double-click on the hidden access button
        document.getElementById('hidden-access').addEventListener('dblclick', function() {
            window.location.href = 'archived_orders.php';
        });
    </script>
</body>
</html>
