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

// Update order details if the form is submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Sanitize and collect input data
    $delivery_type = htmlspecialchars($_POST['delivery_type']);
    $delivery_address = ($delivery_type === 'delivery') ? htmlspecialchars($_POST['delivery_address']) : null;
    $discount_type = htmlspecialchars($_POST['discount_type']);
    $discount_amount = ($discount_type === 'per_bag') ? floatval($_POST['discount_per_bag']) : floatval($_POST['overall_discount']);
    $payment_option = htmlspecialchars($_POST['payment_option']);
    $card_bank = ($payment_option === 'card') ? htmlspecialchars($_POST['card_bank']) : null;
    $advance_payment = ($payment_option === 'credit') ? floatval($_POST['advance_payment']) : 0.00;

    // Update the order details in the database
    $stmt = $conn->prepare("UPDATE orders SET delivery_type = ?, delivery_address = ?, discount_type = ?, discount_amount = ?, payment_option = ?, card_bank = ?, advance_payment = ? WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param("ssssdssi", $delivery_type, $delivery_address, $discount_type, $discount_amount, $payment_option, $card_bank, $advance_payment, $order_id);
        if ($stmt->execute()) {
            echo "<script>alert('Order updated successfully!'); window.location.href='orders.php';</script>";
        } else {
            echo "Error: " . $stmt->error;
        }
        $stmt->close();
    } else {
        echo "Error: Could not prepare the SQL statement.";
    }

    $conn->close();
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Order - Ujjal Flour Mills</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500&display=swap" rel="stylesheet">
    <style>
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
        <h2>Edit Order</h2>
        <form action="edit_order.php?order_id=<?= $order_id ?>" method="POST">
            <!-- Delivery or Pickup Option -->
            <div class="form-group">
                <label for="delivery_type">Pick Up or Delivery:</label>
                <select id="delivery_type" name="delivery_type" onchange="toggleDeliveryAddress()">
                    <option value="pickup" <?= $order['delivery_type'] === 'pickup' ? 'selected' : '' ?>>Pick Up</option>
                    <option value="delivery" <?= $order['delivery_type'] === 'delivery' ? 'selected' : '' ?>>Delivery</option>
                </select>
            </div>

            <!-- Delivery Address -->
            <div class="form-group" id="delivery_address_group" style="display: <?= $order['delivery_type'] === 'delivery' ? 'block' : 'none' ?>;">
                <label for="delivery_address">Delivery Address:</label>
                <input type="text" id="delivery_address" name="delivery_address" value="<?= htmlspecialchars($order['delivery_address']) ?>">
            </div>

            <!-- Discount Option -->
            <div class="form-group">
                <label for="discount_type">Discount Option:</label>
                <select id="discount_type" name="discount_type" onchange="toggleDiscountInput()">
                    <option value="per_bag" <?= $order['discount_type'] === 'per_bag' ? 'selected' : '' ?>>Discount Per Bag</option>
                    <option value="overall" <?= $order['discount_type'] === 'overall' ? 'selected' : '' ?>>Overall Discount</option>
                </select>
            </div>

            <!-- Discount Per Bag -->
            <div class="form-group" id="discount_per_bag_group" style="display: <?= $order['discount_type'] === 'per_bag' ? 'block' : 'none' ?>;">
                <label for="discount_per_bag">Discount Per Bag Amount:</label>
                <input type="number" id="discount_per_bag" name="discount_per_bag" value="<?= htmlspecialchars($order['discount_amount']) ?>">
            </div>

            <!-- Overall Discount -->
            <div class="form-group" id="overall_discount_group" style="display: <?= $order['discount_type'] === 'overall' ? 'block' : 'none' ?>;">
                <label for="overall_discount">Overall Discount Amount:</label>
                <input type="number" id="overall_discount" name="overall_discount" value="<?= htmlspecialchars($order['discount_amount']) ?>">
            </div>

            <!-- Payment Option -->
            <div class="form-group">
                <label for="payment_option">Payment Option:</label>
                <select id="payment_option" name="payment_option" onchange="togglePaymentOption()">
                    <option value="cash" <?= $order['payment_option'] === 'cash' ? 'selected' : '' ?>>Cash</option>
                    <option value="card" <?= $order['payment_option'] === 'card' ? 'selected' : '' ?>>Card</option>
                    <option value="credit" <?= $order['payment_option'] === 'credit' ? 'selected' : '' ?>>Credit</option>
                </select>
            </div>

            <!-- Card Payment Option -->
            <div class="form-group" id="card_option_group" style="display: <?= $order['payment_option'] === 'card' ? 'block' : 'none' ?>;">
                <label for="card_bank">Choose Bank:</label>
                <select id="card_bank" name="card_bank">
                    <option value="bank1" <?= $order['card_bank'] === 'bank1' ? 'selected' : '' ?>>Bank 1</option>
                    <option value="bank2" <?= $order['card_bank'] === 'bank2' ? 'selected' : '' ?>>Bank 2</option>
                    <option value="bank3" <?= $order['card_bank'] === 'bank3' ? 'selected' : '' ?>>Bank 3</option>
                </select>
            </div>

            <!-- Credit Payment Option -->
            <div class="form-group" id="credit_option_group" style="display: <?= $order['payment_option'] === 'credit' ? 'block' : 'none' ?>;">
                <label for="advance_payment">Advance Payment:</label>
                <input type="number" id="advance_payment" name="advance_payment" value="<?= htmlspecialchars($order['advance_payment']) ?>">
            </div>

            <!-- Checkout Button -->
            <button type="submit" class="checkout-button">Save Changes</button>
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
</script>
</body>
</html>
