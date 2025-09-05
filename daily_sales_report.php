<?php
session_start();
include 'db.php'; // Include the database connection

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Ensure the user is logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

// Set default values for current date
$selected_date = date('Y-m-d');

// Fetch date from user input if available
if (isset($_GET['date'])) {
    $selected_date = $_GET['date'];
}

// Prepare the SQL query to fetch orders for the selected date
$query = "
    SELECT 
        os.order_id, os.order_date, os.payment_option, os.advance_payment, os.total_amount, 
        os.customer_name, os.previous_due, os.customer_contact, 
        os.product_name, os.quantity, os.product_price, os.cost, 
        os.discount_type, os.discount_amount
    FROM orders_saved_srg os
    WHERE DATE(os.order_date) = ?
    ORDER BY os.order_date ASC
";

// Prepare the query
$stmt = $conn->prepare($query);

// Check if query preparation was successful
if ($stmt === false) {
    die("Error preparing query: " . $conn->error); // Output the SQL error
}

$stmt->bind_param("s", $selected_date);

// Execute the query
$stmt->execute();
$result = $stmt->get_result();

// Initialize grand total variables
$grand_total_price = 0;
$grand_total_discount = 0;
$grand_total_due = 0;
$grand_total_cost = 0;
$grand_total_profit = 0;

$orders = [];
while ($row = $result->fetch_assoc()) {
    $orders[$row['order_id']]['details'] = [
        'order_id' => $row['order_id'],
        'customer_name' => $row['customer_name'],
        'previous_due' => $row['previous_due'],
        'payment_option' => $row['payment_option'],
        'advance_payment' => $row['advance_payment'],
        'total_amount' => $row['total_amount'],
        'discount_type' => $row['discount_type'],
        'discount_amount' => $row['discount_amount'],
    ];
    $orders[$row['order_id']]['items'][] = $row;
}

$stmt->close();
$conn->close();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daily Sales Report</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Roboto', sans-serif;
            background-color: #f4f4f4;
            color: #333;
            margin: 0;
            padding: 20px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        h1 {
            font-weight: 700;
            text-align: center;
            color: #4a4a4a;
            margin-bottom: 30px;
        }

        form {
            margin-bottom: 30px;
            text-align: center;
        }

        form label {
            font-weight: 500;
            margin-right: 10px;
        }

        form input[type="date"] {
            padding: 5px;
            border-radius: 5px;
            border: 1px solid #ccc;
        }

        form button {
            padding: 8px 15px;
            background-color: #007bff;
            color: #fff;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s;
        }

        form button:hover {
            background-color: #0056b3;
        }

        table {
            width: 100%;
            max-width: 1200px;
            border-collapse: collapse;
            margin-bottom: 20px;
            background-color: #ffffff;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            border-radius: 10px;
            overflow: hidden;
        }

        th, td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        th {
            background-color: #007bff;
            color: #ffffff;
            font-weight: 500;
        }

        td {
            color: #555;
        }

        .right-align {
            text-align: right;
        }

        .bold {
            font-weight: 700;
            background-color: #f9f9f9;
        }

        .subtotal-row {
            background-color: #f1f1f1;
        }

        tr:hover td {
            background-color: #f5f5f5;
        }

        .center-align {
            text-align: center;
        }

        .sales-summary {
            width: 100%;
            max-width: 1200px;
            background-color: #ffffff;
            padding: 20px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            border-radius: 10px;
            margin-bottom: 30px;
            text-align: center;
        }

        .sales-summary h3 {
            font-weight: 700;
            margin-bottom: 20px;
            color: #4a4a4a;
        }

        .sales-summary p {
            font-size: 1.1em;
            font-weight: 500;
            color: #555;
            margin: 5px 0;
        }
    </style>
</head>
<body>

    <h1>Daily Sales Report</h1>

    <form method="GET" action="">
        <label for="date">Select Date:</label>
        <input type="date" name="date" id="date" value="<?= htmlspecialchars($selected_date) ?>">
        <button type="submit">Show Report</button>
    </form>

    <!-- Detailed Report Table -->
    <table>
        <thead>
            <tr>
                <th>Order Number</th>
                <th>Customer Name</th>
                <th>Product Name</th>
                <th>Quantity</th>
                <th>Unit Price (Tk)</th>
                <th>Total Price (Tk)</th>
                <th>Costing Price (Tk)</th>
                <th>Total Product Cost (Tk)</th>
                <th>Discount (Tk)</th>
                <th>Previous Due (Tk)</th>
                <th>Cash Paid / Total Due (Tk)</th>
                <th>Profit (Tk)</th>
            </tr>
        </thead>
        <tbody>
            <?php
            foreach ($orders as $order_id => $order) {
                $total_price = 0;
                $total_discount = 0;
                $total_cost = 0;
                $previous_due = $order['details']['previous_due'] ?? 0;
                $total_due_or_cash = 0;
                $profit = 0;
                $discount_applied = false;

                foreach ($order['items'] as $index => $item) {
                    $item_total_price = $item['quantity'] * $item['product_price'];
                    $item_total_cost = $item['quantity'] * $item['cost'];
                    $total_price += $item_total_price;
                    $total_cost += $item_total_cost;

                    if (!$discount_applied && $order['details']['discount_type'] === 'per_bag') {
                        $total_discount = $order['details']['discount_amount'];
                        $discount_applied = true;
                    } elseif (!$discount_applied && $order['details']['discount_type'] === 'overall') {
                        $total_discount = $order['details']['discount_amount'];
                        $discount_applied = true;
                    }

                    echo "<tr>";
                    echo "<td>" . ($index === 0 ? htmlspecialchars($order_id) : "") . "</td>";
                    echo "<td>" . ($index === 0 ? htmlspecialchars($order['details']['customer_name']) : "") . "</td>";
                    echo "<td>" . htmlspecialchars($item['product_name']) . "</td>";
                    echo "<td>" . htmlspecialchars($item['quantity']) . "</td>";
                    echo "<td class='right-align'>" . number_format((float)$item['product_price'] ?? 0, 2) . " Tk</td>";
                    echo "<td class='right-align'>" . number_format((float)$item_total_price ?? 0, 2) . " Tk</td>";
                    echo "<td class='right-align'>" . number_format((float)$item['cost'] ?? 0, 2) . " Tk</td>";
                    echo "<td class='right-align'>" . number_format((float)$item_total_cost ?? 0, 2) . " Tk</td>";
                    echo "<td class='right-align'>" . ($index === 0 ? number_format((float)$total_discount ?? 0, 2) . " Tk" : "") . "</td>";
                    echo "<td class='right-align'>" . ($index === 0 ? number_format((float)$previous_due ?? 0, 2) . " Tk" : "") . "</td>";
                    echo "<td class='right-align'>" . ($index === 0 ? number_format((float)$total_due_or_cash ?? 0, 2) . " Tk" : "") . "</td>";
                    echo "<td class='right-align'>" . number_format((float)$profit ?? 0, 2) . " Tk</td>";
                    echo "</tr>";
                }

                if ($order['details']['payment_option'] === 'cash') {
                    $total_due_or_cash = $total_price - $total_discount - $previous_due;
                } else {
                    $total_due_or_cash = $total_price - $total_discount + $previous_due - $order['details']['advance_payment'];
                }

                $profit = $total_price - $total_cost - $total_discount;

                echo "<tr class='subtotal-row bold'>";
                echo "<td colspan='5'>Subtotal</td>";
                echo "<td class='right-align'>" . number_format((float)$total_price ?? 0, 2) . " Tk</td>";
                echo "<td></td>";
                echo "<td class='right-align'>" . number_format((float)$total_cost ?? 0, 2) . " Tk</td>";
                echo "<td class='right-align'>" . number_format((float)$total_discount ?? 0, 2) . " Tk</td>";
                echo "<td class='right-align'>" . number_format((float)$previous_due ?? 0, 2) . " Tk</td>";
                echo "<td class='right-align'>" . number_format((float)$total_due_or_cash ?? 0, 2) . " Tk</td>";
                echo "<td class='right-align'>" . number_format((float)$profit ?? 0, 2) . " Tk</td>";
                echo "</tr>";

                $grand_total_price += $total_price;
                $grand_total_discount += $total_discount;
                $grand_total_due += $total_due_or_cash;
                $grand_total_cost += $total_cost;
                $grand_total_profit += $profit;
            }
            ?>
        </tbody>
        <tfoot>
            <tr class="bold">
                <td colspan="5">Grand Totals</td>
                <td class="right-align"><?= number_format((float)$grand_total_price ?? 0, 2) ?> Tk</td>
                <td></td>
                <td class="right-align"><?= number_format((float)$grand_total_cost ?? 0, 2) ?> Tk</td>
                <td class="right-align"><?= number_format((float)$grand_total_discount ?? 0, 2) ?> Tk</td>
                <td></td>
                <td class="right-align"><?= number_format((float)$grand_total_due ?? 0, 2) ?> Tk</td>
                <td class="right-align"><?= number_format((float)$grand_total_profit ?? 0, 2) ?> Tk</td>
            </tr>
        </tfoot>
    </table>

    <!-- Sales Summary Section -->
    <div class="sales-summary">
        <h3>Daily Sales Summary</h3>
        <p><strong>Total Sales:</strong> <?= number_format((float)$grand_total_price ?? 0, 2) ?> Tk</p>
        <p><strong>Total Discount:</strong> <?= number_format((float)$grand_total_discount ?? 0, 2) ?> Tk</p>
        <p><strong>Total Profit:</strong> <?= number_format((float)$grand_total_profit ?? 0, 2) ?> Tk</p>
    </div>

</body>
</html>
