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

// Set default values for current month and year
$selected_month = date('m');
$selected_year = date('Y');

// Fetch month and year from user input if available
if (isset($_GET['month']) && isset($_GET['year'])) {
    $selected_month = $_GET['month'];
    $selected_year = $_GET['year'];
}

// Prepare the SQL query to fetch orders for the selected month and year
$query = "
    SELECT 
        o.id AS order_id, o.created_at, o.payment_option, o.advance_payment, o.total_amount, 
        ci.name AS customer_name, ci.previous_due, ci.contact, 
        c.product_id, c.product_name, c.quantity, c.price, 
        ap.costing_price,
        o.discount_type, o.discount_amount
    FROM orders_srg o
    JOIN customer_info_srg ci ON o.customer_id = ci.id
    JOIN cart_items_srg c ON o.customer_id = c.customer_id
    JOIN admin_product_srg ap ON c.product_id = ap.id
    WHERE MONTH(o.created_at) = ? AND YEAR(o.created_at) = ?
    ORDER BY o.created_at ASC
";

// Prepare the query
$stmt = $conn->prepare($query);

// Check if query preparation was successful
if ($stmt === false) {
    die("Error preparing query: " . $conn->error); // Output the SQL error
}

$stmt->bind_param("ii", $selected_month, $selected_year);

// Execute the query
$stmt->execute();
$result = $stmt->get_result();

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
    <title>Monthly Sales Report</title>
    <style>
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }
        th {
            background-color: #f2f2f2;
        }
        .right-align {
            text-align: right;
        }
        .bold {
            font-weight: bold;
        }
        .center-align {
            text-align: center;
        }
    </style>
</head>
<body>

<h1 class="center-align">Monthly Sales Report</h1>
<form method="GET" action="" class="center-align">
    <label for="month">Select Month:</label>
    <select name="month" id="month">
        <?php for ($i = 1; $i <= 12; $i++): ?>
            <option value="<?= $i ?>" <?= ($i == $selected_month) ? 'selected' : '' ?>>
                <?= date("F", mktime(0, 0, 0, $i, 1)) ?>
            </option>
        <?php endfor; ?>
    </select>

    <label for="year">Select Year:</label>
    <select name="year" id="year">
        <?php for ($i = 2020; $i <= date("Y"); $i++): ?>
            <option value="<?= $i ?>" <?= ($i == $selected_year) ? 'selected' : '' ?>>
                <?= $i ?>
            </option>
        <?php endfor; ?>
    </select>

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
            <th>Profit (Tk)</th> <!-- New Profit column -->
        </tr>
    </thead>
    <tbody>
        <?php
        $grand_total_price = 0;
        $grand_total_discount = 0;
        $grand_total_due = 0;
        $grand_total_cost = 0;
        $grand_total_profit = 0; // For monthly profit

        foreach ($orders as $order_id => $order) {
            $total_price = 0;
            $total_discount = 0;
            $total_cost = 0;
            $previous_due = $order['details']['previous_due'];
            $total_due_or_cash = 0;
            $profit = 0; // For individual order profit
            $discount_applied = false;

            foreach ($order['items'] as $index => $item) {
                $item_total_price = $item['quantity'] * $item['price'];
                $item_total_cost = $item['quantity'] * $item['costing_price'];
                $total_price += $item_total_price;
                $total_cost += $item_total_cost;

                // Apply discount only once per order
                if (!$discount_applied && $order['details']['discount_type'] === 'per_bag') {
                    $total_discount = $order['details']['discount_amount'];
                    $discount_applied = true;
                } elseif (!$discount_applied && $order['details']['discount_type'] === 'overall') {
                    $total_discount = $order['details']['discount_amount']; // Apply overall discount only once
                    $discount_applied = true;
                }

                echo "<tr>";
                echo "<td>" . ($index === 0 ? htmlspecialchars($order_id) : "") . "</td>";
                echo "<td>" . ($index === 0 ? htmlspecialchars($order['details']['customer_name']) : "") . "</td>";
                echo "<td>" . htmlspecialchars($item['product_name']) . "</td>";
                echo "<td>" . htmlspecialchars($item['quantity']) . "</td>";
                echo "<td class='right-align'>" . number_format($item['price'], 2) . " Tk</td>";
                echo "<td class='right-align'>" . number_format($item_total_price, 2) . " Tk</td>";
                echo "<td class='right-align'>" . number_format($item['costing_price'], 2) . " Tk</td>";
                echo "<td class='right-align'>" . number_format($item_total_cost, 2) . " Tk</td>";
                echo "<td class='right-align'>" . ($index === 0 ? number_format($total_discount, 2) . " Tk" : "") . "</td>";
                echo "<td class='right-align'>" . ($index === 0 ? number_format($previous_due, 2) . " Tk" : "") . "</td>";
                echo "<td></td>"; // Placeholder for cash/due calculation
                echo "</tr>";
            }

            // Calculate total cash/due for the order
            if ($order['details']['payment_option'] === 'cash') {
                $total_due_or_cash = $total_price - $total_discount - $previous_due;
            } else { // Credit
                $total_due_or_cash = $total_price - $total_discount + $previous_due - $order['details']['advance_payment'];
            }

            // Calculate profit for the order
            $profit = $total_price - $total_cost - $total_discount;

            echo "<tr class='bold'>";
            echo "<td colspan='5'>Subtotal</td>";
            echo "<td class='right-align'>" . number_format($total_price, 2) . " Tk</td>";
            echo "<td></td>"; // Costing Price not repeated here
            echo "<td class='right-align'>" . number_format($total_cost, 2) . " Tk</td>";
            echo "<td class='right-align'>" . number_format($total_discount, 2) . " Tk</td>";
            echo "<td class='right-align'>" . number_format($previous_due, 2) . " Tk</td>";
            echo "<td class='right-align'>" . number_format($total_due_or_cash, 2) . " Tk</td>";
            echo "<td class='right-align'>" . number_format($profit, 2) . " Tk</td>"; // Profit in subtotal row
            echo "</tr>";

            // Update grand totals
            $grand_total_price += $total_price;
            $grand_total_discount += $total_discount;
            $grand_total_due += $total_due_or_cash;
            $grand_total_cost += $total_cost;
            $grand_total_profit += $profit; // Update grand total profit
        }
        ?>
    </tbody>
    <tfoot>
        <tr class="bold">
            <td colspan="5">Grand Totals</td>
            <td class="right-align"><?= number_format($grand_total_price, 2) ?> Tk</td>
            <td></td>
            <td class="right-align"><?= number_format($grand_total_cost, 2) ?> Tk</td>
            <td class="right-align"><?= number_format($grand_total_discount, 2) ?> Tk</td>
            <td></td>
            <td class="right-align"><?= number_format($grand_total_due, 2) ?> Tk</td>
            <td class="right-align"><?= number_format($grand_total_profit, 2) ?> Tk</td> <!-- Grand Total Profit -->
        </tr>
    </tfoot>
</table>

<!-- Sales Summary Section -->
<div class="sales-summary">
    <h3>Monthly Sales Summary</h3>
    <p><strong>Total Sales:</strong> <?= number_format($grand_total_price, 2) ?> Tk</p>
    <p><strong>Total Discount:</strong> <?= number_format($grand_total_discount, 2) ?> Tk</p>
    <p><strong>Total Profit:</strong> <?= number_format($grand_total_profit, 2) ?> Tk</p>
</div>

</body>
</html>