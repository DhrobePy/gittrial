<?php
session_start();
include 'db.php'; // Include the database connection

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Get the order ID from the URL
$order_id = $_GET['order_id'] ?? null;

if (!$order_id) {
    die("Order ID is missing.");
}

// Fetch the order details from `orders_saved_srg`
$stmt = $conn->prepare("SELECT * FROM orders_saved_srg WHERE order_id = ?");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$order) {
    die("Order not found.");
}

// Handle status change requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $order['status'] !== 'Delivered') {
    $status = 'Delivered';
    $delivery_user = $_SESSION['username'] ?? 'Unknown User';

    $stmt_update = $conn->prepare("UPDATE orders_saved_srg SET status = ?, delivery_user = ? WHERE order_id = ?");
    $stmt_update->bind_param("ssi", $status, $delivery_user, $order_id);
    if ($stmt_update->execute()) {
        echo "<script>alert('Order status updated successfully.'); window.location.href = 'delivery_que.php?order_id={$order_id}';</script>";
    } else {
        echo "Error: Could not update the order status.";
    }
    $stmt_update->close();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delivery Queue - Order Summary</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Roboto', sans-serif;
            background-color: #f9f9f9;
            color: #333;
            margin: 0;
            padding: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            height: 100vh;
        }

        .container {
            background: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            width: 90%;
            max-width: 500px;
        }

        h2 {
            text-align: center;
            margin-bottom: 20px;
            color: #007bff;
        }

        .order-details {
            margin-bottom: 20px;
        }

        .order-details p {
            margin: 5px 0;
        }

        .button-container {
            display: flex;
            justify-content: center;
            margin-top: 20px;
        }

        button {
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            background-color: #28a745;
            color: #fff;
        }

        button:hover {
            background-color: #218838;
        }

        @media screen and (max-width: 600px) {
            button {
                font-size: 14px;
                padding: 8px 16px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Order Summary</h2>
        <div class="order-details">
            <p><strong>Order ID:</strong> <?= htmlspecialchars($order['order_id']) ?></p>
            <p><strong>Customer:</strong> <?= htmlspecialchars($order['customer_name']) ?></p>
            <p><strong>Address:</strong> <?= htmlspecialchars($order['customer_address']) ?></p>
            <p><strong>Contact:</strong> <?= htmlspecialchars($order['customer_contact']) ?></p>
            <p><strong>Total Amount:</strong> <?= number_format($order['total_amount'], 2) ?> Tk</p>
            <p><strong>Status:</strong> <?= htmlspecialchars($order['status']) ?></p>
        </div>
        <?php if ($order['status'] !== 'Delivered'): ?>
        <form action="" method="POST" class="button-container">
            <button type="submit" name="status" value="Delivered">Deliver Now</button>
        </form>
        <?php else: ?>
        <p class="button-container">Already Delivered</p>
        <?php endif; ?>
    </div>
</body>
</html>