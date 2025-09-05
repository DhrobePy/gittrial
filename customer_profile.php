<?php
session_start();
include 'db.php'; // Include the database connection

// Enable error reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Ensure the customer ID is passed in the URL
if (!isset($_GET['id'])) {
    die("Invalid customer ID");
}

$customer_id = $_GET['id'];

// Fetch customer details from the database
$stmt = $conn->prepare("SELECT * FROM customer_info_srg WHERE id = ?");
if (!$stmt) {
    die("Prepare failed: " . $conn->error);
}
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$customer = $stmt->get_result()->fetch_assoc();

if (!$customer) {
    die("Customer not found.");
}

// Fetch order history for the customer
$order_query = $conn->prepare("SELECT * FROM orders_srg WHERE customer_id = ? ORDER BY created_at ASC");
$order_query->bind_param("i", $customer_id);
$order_query->execute();
$orders = $order_query->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Profile (Sirajgonj)</title>

    <style>
        body {
            font-family: 'Times New Roman', serif;
            padding: 20px;
            margin: 0;
        }

        h1 {
            text-align: center;
            font-size: 32px;
            letter-spacing: 1px;
            color: #333;
            margin-bottom: 10px;
        }

        h2 {
            text-align: center;
            font-size: 22px;
            margin: 5px 0 20px;
            font-weight: 400;
            color: #555;
        }

        /* Landscape mode for printing */
        @page {
            size: A4 landscape;
            margin: 20mm;
        }

        /* Float-based layout for left and right tables */
        .table-left {
            float: left;
            border-collapse: collapse;
            margin-right: 20px;
            width: auto;
        }

        .table-left td {
            padding: 5px 8px;
            border: 1px solid #ddd;
            font-size: 14px;
        }

        .table-left .label {
            font-weight: bold;
            background-color: #f4f4f4;
            text-align: left;
        }

        .table-right {
            float: right;
            border-collapse: collapse;
            margin-left: 20px;
            width: auto;
        }

        .table-right td {
            padding: 5px 8px;
            border: 1px solid #ddd;
            font-size: 14px;
        }

        .table-right .label {
            font-weight: bold;
            background-color: #f4f4f4;
            text-align: left;
        }

        /* Clear floats after the tables */
        .clearfix::after {
            content: "";
            display: table;
            clear: both;
        }

        /* Compact Table for Order History */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            table-layout: fixed;
        }

        th, td {
            padding: 6px 8px;
            text-align: center;
            border: 1px solid #ddd;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        th {
            background-color: #f4f4f4;
        }

        .total-row td {
            font-weight: bold;
            background-color: #f4f4f4;
        }
    </style>
</head>
<body>

<h1>Ujjal Flour Mills</h1>
<h2>Sarghat, Hossenpur, Sirajgonj</h2>

<div class="clearfix">
    <!-- Left-aligned table for customer details (2x6) -->
    <table class="table-left">
        <tr>
            <td class="label">Customer ID</td>
            <td><?= htmlspecialchars($customer['id']) ?></td>
        </tr>
        <tr>
            <td class="label">Name</td>
            <td>Mr. <?= htmlspecialchars($customer['name']) ?></td>
        </tr>
        <tr>
            <td class="label">Business</td>
            <td><?= htmlspecialchars($customer['business_name']) ?></td>
        </tr>
        <tr>
            <td class="label">Address</td>
            <td><?= htmlspecialchars($customer['address']) ?></td>
        </tr>
        <tr>
            <td class="label">Contact</td>
            <td><?= htmlspecialchars($customer['contact']) ?></td>
        </tr>
        <tr>
            <td class="label">Alternative Contact</td>
            <td><?= htmlspecialchars($customer['contact_2']) ?></td>
        </tr>
    </table>

    <!-- Right-aligned table for place, limit, and present due (3x3) -->
    <table class="table-right">
        <tr>
            <td class="label">Place</td>
            <td>Sarghat, Sirajgonj</td>
        </tr>
        <tr>
            <td class="label">Total Limit</td>
            <td><?= htmlspecialchars($customer['credit_limit']) ?> Tk.</td>
        </tr>
        <tr>
            <td class="label">Present Due</td>
            <td><?= htmlspecialchars($customer['previous_due']) ?> Tk.</td>
        </tr>
    </table>
</div>

<!-- Order History Table -->
<h3>Order History</h3>
<?php if ($orders->num_rows > 0): ?>
<table>
    <thead>
        <tr>
            <th>Order Serial</th>
            <th>Order Date</th>
            <th>Ordered Products</th>
            <th>Total Order Value</th>
            <th>Paid</th>
            <th>Total Due</th>
            <th>Balance</th>
        </tr>
    </thead>
    <tbody>
        <?php 
        $total_order_value_sum = 0;
        $total_paid_sum = 0;
        $total_latest_balance_sum = 0;

        // Initialize variables for calculations
        $current_due = (float)$customer['previous_due'];
        $credit_limit = (float)$customer['credit_limit'];

        while ($order = $orders->fetch_assoc()): 
            // Fetch ordered products for each order
            $product_query = $conn->prepare("SELECT product_name, quantity FROM cart_items_srg WHERE id = ?");
            if (!$product_query) {
                die("Product query prepare failed: " . $conn->error);
            }
            $product_query->bind_param("i", $order['id']);
            $product_query->execute();
            $products = $product_query->get_result();

            // Format the ordered products
            $product_list = "";
            while ($product = $products->fetch_assoc()) {
                $product_list .= htmlspecialchars($product['product_name']) . " (" . htmlspecialchars($product['quantity']) . ")<br>";
            }

            $total_order_value = (float)$order['total_amount']; // Ensure total_amount is numeric
            $paid = (float)$order['payment_option']; // Ensure paid is numeric

            // Update the current due based on the new order
            $current_due += $total_order_value - $paid; // Adjust due based on payment and new order

            // Update available credit limit
            $available_credit = $credit_limit - $current_due;

            // Calculate latest balance
            $latest_balance = $current_due;

            // Accumulate totals for summary row
            $total_order_value_sum += $total_order_value;
            $total_paid_sum += $paid;
            $total_latest_balance_sum += $latest_balance;
        ?>
        <tr>
            <td><?= htmlspecialchars($order['id']) ?></td>
            <td><?= htmlspecialchars(date("d-m-Y", strtotime($order['created_at']))) ?></td>
            <td><?= $product_list ?></td>
            <td><?= htmlspecialchars(number_format($total_order_value, 2)) ?> Tk.</td>
            <td><?= htmlspecialchars(number_format($paid, 2)) ?> Tk.</td>
            <td><?= htmlspecialchars(number_format($current_due, 2)) ?> Tk.</td>
            <td><?= htmlspecialchars(number_format($available_credit, 2)) ?> Tk.</td>
        </tr>
        <?php endwhile; ?>
    </tbody>

    <!-- Total Row -->
    <tfoot>
        <tr class="total-row">
            <td colspan="3">Totals</td>
            <td><?= number_format($total_order_value_sum, 2) ?> Tk.</td>
            <td><?= number_format($total_paid_sum, 2) ?> Tk.</td>
            <td></td>
            <td><?= number_format($total_latest_balance_sum, 2) ?> Tk.</td>
        </tr>
    </tfoot>
</table>
<?php else: ?>
<p>No order history available.</p>
<?php endif; ?>

</body>
</html>
