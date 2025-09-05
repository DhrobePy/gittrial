<?php
//echo "this is a fucking test line2";
session_start();

include 'db.php'; // Include the database connection

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Get the customer ID from the session
$customer_id = $_SESSION['customer_id'] ?? null;

if (!$customer_id) {
    die("Customer ID is missing. Please complete the customer info form.");
}

// Fetch customer info including previous due
$stmt = $conn->prepare("SELECT * FROM customer_info_srg WHERE id = ?");
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$customer = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$customer) {
    die("Customer information not found.");
}

$previous_due = $customer['previous_due'] ?? 0;

// Fetch cart items for the customer from the database
$stmt = $conn->prepare("SELECT * FROM cart_items_srg WHERE customer_id = ?");
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$cart_items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$total_quantity = 0;
$total_price = 0;
foreach ($cart_items as $item) {
    $total_quantity += $item['quantity'];
    $total_price += $item['quantity'] * $item['price'];
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Extract data from POST request and sanitize inputs
    $delivery_type = htmlspecialchars($_POST['delivery_type']);
    $delivery_address = ($delivery_type === 'delivery') ? htmlspecialchars($_POST['delivery_address']) : null;
    $discount_type = htmlspecialchars($_POST['discount_type']);
    $payment_option = htmlspecialchars($_POST['payment_option']);
    $card_bank = ($payment_option === 'card') ? htmlspecialchars($_POST['card_bank']) : null;
    $advance_payment = ($payment_option === 'credit') ? floatval($_POST['advance_payment']) : 0.00;

    // Calculate discount
    $discount_amount = 0.0;
    if ($discount_type === 'per_bag') {
        $discount_per_bag = floatval($_POST['discount_per_bag']);
        $discount_amount = $discount_per_bag * $total_quantity; // Discount per bag calculation
    } elseif ($discount_type === 'overall') {
        $discount_amount = floatval($_POST['overall_discount']);
    }

    // Calculate total amount after discount
    $total_amount = $total_price - $discount_amount;

    // Insert the order details into the `orders_srg` table
    // Insert the order details into the `orders_srg` table
// Insert each product as a separate row in orders_saved_srg

// Insert the order details into the `orders_srg` table
$stmt = $conn->prepare("INSERT INTO orders_srg (customer_id, delivery_type, delivery_address, discount_type, discount_amount, payment_option, card_bank, advance_payment, total_amount) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");

if ($stmt) {
    $stmt->bind_param(
        "issssdssd",
        $customer_id, $delivery_type, $delivery_address, $discount_type, $discount_amount, $payment_option, $card_bank, $advance_payment, $total_amount
    );

    if ($stmt->execute()) {
        // Get the generated order_id
        $order_id = $stmt->insert_id;

        // Save each product separately into `orders_saved_srg`
        $customer_name = $customer['name'];
        $customer_contact = $customer['contact'];
        $customer_address = $customer['address'];
        $order_date = date('Y-m-d H:i:s');
        $total_payable = $total_amount + $previous_due - $advance_payment;
        $user = !empty($_SESSION['username']) ? $_SESSION['username'] : 'Unknown'; // Get the logged-in username from session or default to 'Unknown'
        $status = 'Pending'; // Default status for the order
        $delivery_user = ($delivery_type === 'delivery') ? $user : null;

        foreach ($cart_items as $item) {
            $product_name = $item['product_name'];
            $quantity = $item['quantity'];

            // Fetch product price and cost from admin_product_srg table
            $stmt_product = $conn->prepare("SELECT price, costing_price FROM admin_product_srg WHERE product_name = ?");
            $stmt_product->bind_param("s", $product_name);
            $stmt_product->execute();
            $product_data = $stmt_product->get_result()->fetch_assoc();
            $stmt_product->close();

            if (!$product_data) {
                echo "Error: Product information for '$product_name' not found in admin_product_srg.";
                continue; // Skip to the next product if no data is found
            }

            $product_price = $product_data['price'];             // Price of the product at the time of order
            $costing_price = $product_data['costing_price'];     // Cost of the product at the time of order

            // Debug Output - Ensure all variables have been set correctly before inserting into orders_saved_srg
            echo "<pre>DEBUG: Preparing to bind the following values for orders_saved_srg:\n";
            print_r([
                'order_id' => $order_id,
                'customer_id' => $customer_id,
                'customer_name' => $customer_name,
                'customer_contact' => $customer_contact,
                'customer_address' => $customer_address,
                'order_date' => $order_date,
                'product_name' => $product_name,
                'quantity' => $quantity,
                'product_price' => $product_price,
                'cost' => $costing_price,
                'delivery_address' => $delivery_address,
                'total_amount' => $total_amount,
                'discount_amount' => $discount_amount,
                'payment_option' => $payment_option,
                'advance_payment' => $advance_payment,
                'previous_due' => $previous_due,
                'total_payable' => $total_payable,
                'user' => $user,
                'status' => $status,
                'delivery_user' => $delivery_user,
                'discount_type' => $discount_type
            ]);
            echo "</pre>";

            // Insert each product as a separate row in orders_saved_srg
            $stmt_saved = $conn->prepare("
                INSERT INTO orders_saved_srg (
                    order_id, customer_id, customer_name, customer_contact, customer_address,
                    order_date, product_name, quantity, product_price, cost, delivery_address,
                    total_amount, discount_amount, payment_option, advance_payment, previous_due,
                    total_payable, user, status, delivery_user, discount_type
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");

            if ($stmt_saved) {
                // Bind parameters for orders_saved_srg
                $stmt_saved->bind_param(
                    "iisssssiddssdssdsssss",
                    $order_id, $customer_id, $customer_name, $customer_contact, $customer_address,
                    $order_date, $product_name, $quantity, $product_price, $costing_price, $delivery_address,
                    $total_amount, $discount_amount, $payment_option, $advance_payment, $previous_due,
                    $total_payable, $user, $status, $delivery_user, $discount_type
                );

                if (!$stmt_saved->execute()) {
                    echo "<pre>ERROR: Failed to execute statement for product '$product_name'. Error: " . $stmt_saved->error . "</pre>";
                } else {
                    echo "<pre>DEBUG: Successfully saved product '$product_name' with order ID: $order_id</pre>";
                }

                $stmt_saved->close();
            } else {
                echo "Error: Could not prepare the SQL statement for orders_saved_srg.";
            }
        }

        echo "<script>alert('Order placed and saved successfully!'); window.location.href='print_receipt.php?order_id={$order_id}';</script>";
    } else {
        echo "<pre>ERROR: Failed to execute statement for orders_srg. Error: " . $stmt->error . "</pre>";
    }
    $stmt->close();
} else {
    echo "Error: Could not prepare the SQL statement for orders_srg.";
}

$conn->close();


}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Post Order - Ujjal Flour Mills</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500&display=swap" rel="stylesheet">
    <style>
        /* CSS Styles */
        body {
            background-color: #121212;
            color: #ffffff;
            font-family: 'Roboto', sans-serif;
            margin: 0;
            padding: 20px;
            display: flex;
            flex-direction: column;
            align-items: center;
            min-height: 100vh;
        }
        .container {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            padding: 20px;
            width: 90%;
            max-width: 600px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.37);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.18);
            margin-top: 20px;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
        }
        .form-group input, .form-group select {
            width: calc(100% - 20px);
            padding: 10px;
            border-radius: 5px;
            border: none;
            background-color: #2c2c2c;
            color: #ffffff;
        }
        .checkout-button {
            background-color: #007bff;
            color: white;
            border: none;
            padding: 10px 20px;
            margin-top: 15px;
            border-radius: 4px;
            cursor: pointer;
        }
        .checkout-button:hover {
            background-color: #0056b3;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Post Order Options</h2>
        <form action="post_order.php" method="POST">
            <!-- Form Fields -->
            <div class="form-group">
                <label for="delivery_type">Pick Up or Delivery:</label>
                <select id="delivery_type" name="delivery_type" onchange="toggleDeliveryAddress()">
                    <option value="pickup">Pick Up</option>
                    <option value="delivery">Delivery</option>
                </select>
            </div>
            <div class="form-group" id="delivery_address_group" style="display: none;">
                <label for="delivery_address">Delivery Address:</label>
                <input type="text" id="delivery_address" name="delivery_address">
            </div>
            <!-- Discount Option -->
            <div class="form-group">
                <label for="discount_type">Discount Option:</label>
                <select id="discount_type" name="discount_type" onchange="toggleDiscountInput()">
                    <option value="per_bag">Discount Per Bag</option>
                    <option value="overall">Overall Discount</option>
                </select>
            </div>
            <div class="form-group" id="discount_per_bag_group">
                <label for="discount_per_bag">Discount Per Bag Amount:</label>
                <input type="number" id="discount_per_bag" name="discount_per_bag">
            </div>
            <div class="form-group" id="overall_discount_group" style="display: none;">
                <label for="overall_discount">Overall Discount Amount:</label>
                <input type="number" id="overall_discount" name="overall_discount">
            </div>
            <!-- Payment Option -->
            <div class="form-group">
                <label for="payment_option">Payment Option:</label>
                <select id="payment_option" name="payment_option" onchange="togglePaymentOption()">
                    <option value="cash">Cash</option>
                    <option value="card">Card</option>
                    <option value="credit">Credit</option>
                </select>
            </div>
            <div class="form-group" id="card_option_group" style="display: none;">
                <label for="card_bank">Choose Bank:</label>
                <select id="card_bank" name="card_bank">
                    <option value="bank1">Bank 1</option>
                    <option value="bank2">Bank 2</option>
                    <option value="bank3">Bank 3</option>
                </select>
            </div>
            <div class="form-group" id="credit_option_group" style="display: none;">
                <p>Previous Due: <span id="previous_due"><?= $previous_due ?> Tk</span></p>
                <label for="advance_payment">Advance Payment:</label>
                <input type="number" id="advance_payment" name="advance_payment" oninput="calculateDue()">
                <p>Total Due after Payment: <span id="total_due"><?= $previous_due ?> Tk</span></p>
            </div>
            <!-- Checkout Button -->
            <button type="submit" class="checkout-button">Save Order</button>
        </form>
    </div>

<script>
    function toggleDeliveryAddress() {
        const deliveryType = document.getElementById('delivery_type').value;
        const deliveryAddressGroup = document.getElementById('delivery_address_group');
        deliveryAddressGroup.style.display = deliveryType === 'delivery' ? 'block' : 'none';
    }

    function toggleDiscountInput() {
        const discountType = document.getElementById('discount_type').value;
        const discountPerBagGroup = document.getElementById('discount_per_bag_group');
        const overallDiscountGroup = document.getElementById('overall_discount_group');
        if (discountType === 'per_bag') {
            discountPerBagGroup.style.display = 'block';
            overallDiscountGroup.style.display = 'none';
        } else {
            discountPerBagGroup.style.display = 'none';
            overallDiscountGroup.style.display = 'block';
        }
    }

    function togglePaymentOption() {
        const paymentOption = document.getElementById('payment_option').value;
        const cardOptionGroup = document.getElementById('card_option_group');
        const creditOptionGroup = document.getElementById('credit_option_group');
        cardOptionGroup.style.display = paymentOption === 'card' ? 'block' : 'none';
        creditOptionGroup.style.display = paymentOption === 'credit' ? 'block' : 'none';
    }

    function calculateDue() {
        const previousDue = parseFloat(document.getElementById('previous_due').innerText) || 0;
        const advancePayment = parseFloat(document.getElementById('advance_payment').value) || 0;
        const totalDue = previousDue - advancePayment;
        document.getElementById('total_due').innerText = totalDue + ' Tk';
    }
</script>

</body>
</html>