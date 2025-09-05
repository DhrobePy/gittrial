<?php
session_start();
include 'db.php'; // Include the database connection

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Get the order ID from the URL or session
$order_id = $_GET['order_id'] ?? null;

if (!$order_id) {
    die("Order ID is missing.");
}

// Fetch the order details
$stmt = $conn->prepare("SELECT * FROM orders WHERE id = ?");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$order) {
    die("Order not found.");
}

// Fetch customer details
$customer_id = $order['customer_id'];
$stmt = $conn->prepare("SELECT * FROM customer_info WHERE id = ?");
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$customer = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$customer) {
    die("Customer not found.");
}

// Fetch cart items for this order
$stmt = $conn->prepare("SELECT * FROM cart_items WHERE customer_id = ?");
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$cart_items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POS Thermal Print - Ujjal Flour Mills</title>
    <style>
        /* Thermal Print Styles */
        body {
            font-family: 'Courier New', Courier, monospace;
            font-size: 12px;
            width: 300px; /* Typical thermal printer width */
            margin: 0;
            padding: 0;
        }

        .thermal-container {
            padding: 10px;
            border: 1px solid #000;
        }

        .header, .footer {
            text-align: center;
            border-bottom: 1px dashed #000;
            margin-bottom: 5px;
            padding-bottom: 5px;
        }

        .footer {
            border-top: 1px dashed #000;
            padding-top: 5px;
        }

        .section {
            margin-bottom: 10px;
        }

        .section h3 {
            font-size: 14px;
            text-align: center;
            margin-bottom: 5px;
        }

        .content {
            display: flex;
            justify-content: space-between;
        }

        .content p {
            margin: 2px 0;
        }

        .cart-items, .order-summary {
            width: 100%;
            margin-bottom: 10px;
        }

        .cart-items th, .cart-items td {
            padding: 2px;
            border-bottom: 1px dashed #000;
            text-align: left;
        }

        .total {
            text-align: right;
            font-weight: bold;
        }

        @media print {
            body {
                width: auto;
            }
        }
    </style>
</head>
<body>
    <div class="thermal-container">
        <!-- Header -->
        <div class="header">
            <h2>Ujjal Flour Mills</h2>
            <p>123 Street, City, Country</p>
            <p>Phone: +880123456789</p>
        </div>

        <!-- Customer Information -->
        <div class="section">
            <h3>Customer Info</h3>
            <p><strong>Name:</strong> <?= htmlspecialchars($customer['name']) ?></p>
            <p><strong>Contact:</strong> <?= htmlspecialchars($customer['contact']) ?></p>
            <?php if (!empty($customer['business_name'])): ?>
                <p><strong>Business:</strong> <?= htmlspecialchars($customer['business_name']) ?></p>
            <?php endif; ?>
        </div>

        <!-- Cart Details -->
        <div class="section">
            <h3>Items</h3>
            <table class="cart-items">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Qty</th>
                        <th>Price</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $cart_total = 0;
                    foreach ($cart_items as $item):
                        $item_total = $item['quantity'] * $item['price'];
                        $cart_total += $item_total;
                    ?>
                    <tr>
                        <td><?= htmlspecialchars($item['product_name']) ?></td>
                        <td><?= htmlspecialchars($item['quantity']) ?></td>
                        <td><?= htmlspecialchars(number_format($item['price'], 2)) ?> Tk</td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Order Details -->
        <div class="section order-summary">
            <p class="total">Subtotal: <?= htmlspecialchars(number_format($cart_total, 2)) ?> Tk</p>
            <p class="total">Discount (<?= htmlspecialchars($order['discount_type']) ?>): <?= htmlspecialchars(number_format($order['discount_amount'], 2)) ?> Tk</p>
            <p class="total">Total: <?= htmlspecialchars(number_format($order['total_amount'], 2)) ?> Tk</p>
            <p class="total">Payment: <?= htmlspecialchars(ucfirst($order['payment_option'])) ?></p>
        </div>

        <!-- Footer -->
        <div class="footer">
            <p>Thank you for your purchase!</p>
            <p>Visit Again!</p>
        </div>
    </div>
    <script>
        window.print();
    </script>
</body>
</html>