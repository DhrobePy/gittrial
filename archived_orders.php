<?php
session_start();
include 'db.php'; // Include the database connection

// Ensure the user is logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php?logged_in=false");
    exit();
}

// Fetch archived orders
$query = "
    SELECT archived_orders_srg.*, customer_info_srg.name AS customer_name, customer_info_srg.contact AS customer_contact
    FROM archived_orders_srg
    JOIN customer_info_srg ON archived_orders_srg.customer_id = customer_info_srg.id
    ORDER BY archived_orders_srg.archived_at DESC
";

$result = $conn->query($query);

if (!$result) {
    die("Error fetching archived orders: " . $conn->error);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Archived Orders</title>
    <style>
        body {
            font-family: 'Roboto', sans-serif;
            padding: 20px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 10px;
            border: 1px solid #ddd;
        }
        th {
            background-color: #f4f4f4;
        }
        .print-button {
            padding: 5px 10px;
            background-color: #28a745;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
        }
        .print-button:hover {
            background-color: #218838;
        }
    </style>
</head>
<body>
    <h1>Archived Orders</h1>
    <table>
        <thead>
            <tr>
                <th>Order ID</th>
                <th>Customer Name</th>
                <th>Contact</th>
                <th>Total Amount</th>
                <th>Paid</th>
                <th>Created At</th>
                <th>Archived At</th>
                <th>Reason for Archive</th>
                <th>Print Receipt</th> <!-- Added Print Receipt column -->
            </tr>
        </thead>
        <tbody>
            <?php while ($order = $result->fetch_assoc()): ?>
            <tr>
                <td><?= htmlspecialchars($order['original_order_id']) ?></td>
                <td><?= htmlspecialchars($order['customer_name']) ?></td>
                <td><?= htmlspecialchars($order['customer_contact']) ?></td>
                <td><?= htmlspecialchars(number_format($order['total_amount'], 2)) ?> Tk</td>
                <td><?= htmlspecialchars(number_format($order['paid'], 2)) ?> Tk</td>
                <td><?= htmlspecialchars(date("d-m-Y", strtotime($order['created_at']))) ?></td>
                <td><?= htmlspecialchars(date("d-m-Y", strtotime($order['archived_at']))) ?></td>
                <td><?= htmlspecialchars($order['reason_for_archive']) ?></td>
                <td>
                    <!-- Print Receipt Button -->
                    <a href="print_receipt.php?order_id=<?= htmlspecialchars($order['original_order_id']) ?>" target="_blank" class="print-button">
                        Print Receipt
                    </a>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</body>
</html>
