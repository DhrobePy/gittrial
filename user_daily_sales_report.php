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

// Set default values for the current date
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
        os.product_name, os.quantity, os.product_price, 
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

// Bind the date parameter
$stmt->bind_param("s", $selected_date);

// Execute the query
$stmt->execute();
$result = $stmt->get_result();

// Initialize grand total variables
$grand_total_price = 0;
$grand_total_discount = 0;
$grand_total_due = 0;

// Initialize $orders as an empty array to avoid undefined variable errors
$orders = [];

// Populate the $orders array if there are results
if ($result->num_rows > 0) {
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
} else {
    // If there are no orders, set a message for the user
    $no_orders_message = "No orders found for the selected date.";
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
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100 text-gray-800 font-sans">

<div class="flex flex-col items-center p-8">
    <h1 class="text-4xl font-extrabold text-blue-700 mb-8">Daily Sales Report</h1>

    <form method="GET" action="" class="flex flex-col items-center bg-white p-6 rounded-lg shadow-md mb-8 w-full max-w-lg">
        <label for="date" class="text-lg font-medium text-gray-600 mb-2">Select Date:</label>
        <input type="date" name="date" id="date" value="<?= htmlspecialchars($selected_date) ?>" class="border border-gray-300 p-2 rounded-md mb-4 w-full max-w-xs">
        <button type="submit" class="px-6 py-2 bg-blue-600 text-white font-semibold rounded-lg hover:bg-blue-700 transition duration-300">Show Report</button>
    </form>

    <?php if (isset($no_orders_message)): ?>
        <div class="text-center text-gray-700 bg-white p-4 rounded-lg shadow-md w-full max-w-lg">
            <?= $no_orders_message ?>
        </div>
    <?php else: ?>
        <!-- Detailed Report Table -->
        <div class="w-full max-w-5xl overflow-x-auto shadow-lg rounded-lg">
            <table class="min-w-full bg-white rounded-lg overflow-hidden">
                <thead>
                    <tr class="bg-blue-600 text-white text-left text-sm uppercase tracking-wider">
                        <th class="py-3 px-6 font-semibold">Order Number</th>
                        <th class="py-3 px-6 font-semibold">Customer Name</th>
                        <th class="py-3 px-6 font-semibold">Product Name</th>
                        <th class="py-3 px-6 font-semibold">Quantity</th>
                        <th class="py-3 px-6 font-semibold">Unit Price (Tk)</th>
                        <th class="py-3 px-6 font-semibold">Total Price (Tk)</th>
                        <th class="py-3 px-6 font-semibold">Discount (Tk)</th>
                        <th class="py-3 px-6 font-semibold">Previous Due (Tk)</th>
                        <th class="py-3 px-6 font-semibold">Cash Paid / Total Due (Tk)</th>
                    </tr>
                </thead>
                <tbody class="text-gray-700">
                    <?php
                    foreach ($orders as $order_id => $order) {
                        $total_price = 0;
                        $total_discount = 0;
                        $previous_due = $order['details']['previous_due'] ?? 0;
                        $total_due_or_cash = 0;
                        $discount_applied = false;

                        foreach ($order['items'] as $index => $item) {
                            $item_total_price = $item['quantity'] * $item['product_price'];
                            $total_price += $item_total_price;

                            if (!$discount_applied && $order['details']['discount_type'] === 'per_bag') {
                                $total_discount = $order['details']['discount_amount'];
                                $discount_applied = true;
                            } elseif (!$discount_applied && $order['details']['discount_type'] === 'overall') {
                                $total_discount = $order['details']['discount_amount'];
                                $discount_applied = true;
                            }

                            echo "<tr class='" . ($index % 2 == 0 ? 'bg-gray-50' : 'bg-white') . "'>";
                            echo "<td class='py-4 px-6'>" . ($index === 0 ? htmlspecialchars($order_id) : "") . "</td>";
                            echo "<td class='py-4 px-6'>" . ($index === 0 ? htmlspecialchars($order['details']['customer_name']) : "") . "</td>";
                            echo "<td class='py-4 px-6'>" . htmlspecialchars($item['product_name']) . "</td>";
                            echo "<td class='py-4 px-6'>" . htmlspecialchars($item['quantity']) . "</td>";
                            echo "<td class='py-4 px-6 text-right'>" . number_format((float)$item['product_price'] ?? 0, 2) . " Tk</td>";
                            echo "<td class='py-4 px-6 text-right'>" . number_format((float)$item_total_price ?? 0, 2) . " Tk</td>";
                            echo "<td class='py-4 px-6 text-right'>" . ($index === 0 ? number_format((float)$total_discount ?? 0, 2) . " Tk" : "") . "</td>";
                            echo "<td class='py-4 px-6 text-right'>" . ($index === 0 ? number_format((float)$previous_due ?? 0, 2) . " Tk" : "") . "</td>";
                            echo "<td class='py-4 px-6 text-right'>" . ($index === 0 ? number_format((float)$total_due_or_cash ?? 0, 2) . " Tk" : "") . "</td>";
                            echo "</tr>";
                        }

                        if ($order['details']['payment_option'] === 'cash') {
                            $total_due_or_cash = $total_price - $total_discount - $previous_due;
                        } else {
                            $total_due_or_cash = $total_price - $total_discount + $previous_due - $order['details']['advance_payment'];
                        }

                        echo "<tr class='bg-gray-200 font-semibold text-gray-800'>";
                        echo "<td colspan='5' class='py-3 px-6'>Subtotal</td>";
                        echo "<td class='py-3 px-6 text-right'>" . number_format((float)$total_price ?? 0, 2) . " Tk</td>";
                        echo "<td class='py-3 px-6 text-right'>" . number_format((float)$total_discount ?? 0, 2) . " Tk</td>";
                        echo "<td class='py-3 px-6 text-right'>" . number_format((float)$previous_due ?? 0, 2) . " Tk</td>";
                        echo "<td class='py-3 px-6 text-right'>" . number_format((float)$total_due_or_cash ?? 0, 2) . " Tk</td>";
                        echo "</tr>";

                        $grand_total_price += $total_price;
                        $grand_total_discount += $total_discount;
                        $grand_total_due += $total_due_or_cash;
                    }
                    ?>
                </tbody>
                <tfoot>
                    <tr class="bg-blue-100 font-semibold text-gray-800">
                        <td colspan="5" class="py-3 px-6">Grand Totals</td>
                        <td class="py-3 px-6 text-right"><?= number_format((float)$grand_total_price ?? 0, 2) ?> Tk</td>
                        <td class="py-3 px-6 text-right"><?= number_format((float)$grand_total_discount ?? 0, 2) ?> Tk</td>
                        <td></td>
                        <td class="py-3 px-6 text-right"><?= number_format((float)$grand_total_due ?? 0, 2) ?> Tk</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <!-- Sales Summary Section -->
        <div class="w-full max-w-5xl bg-white p-6 mt-8 rounded-lg shadow-md text-center">
            <h3 class="text-2xl font-bold text-blue-700 mb-4">Daily Sales Summary</h3>
            <p class="text-lg text-gray-700 mb-2"><strong>Total Sales:</strong> <?= number_format((float)$grand_total_price ?? 0, 2) ?> Tk</p>
            <p class="text-lg text-gray-700"><strong>Total Discount:</strong> <?= number_format((float)$grand_total_discount ?? 0, 2) ?> Tk</p>
        </div>
    <?php endif; ?>
</div>

</body>
</html>