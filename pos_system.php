<?php
session_start();
include 'db.php'; // Include the database connection

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Initialize step
$step = $_SESSION['step'] ?? 'customer_info';
$order_summary = '';

// Handle the flow based on the current step
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($step === 'customer_info' && isset($_POST['save_customer_info'])) {
        // Step 1: Save Customer Info
        $name = htmlspecialchars(trim($_POST['name']));
        $business_name = htmlspecialchars(trim($_POST['business_name']));
        $address = htmlspecialchars(trim($_POST['address']));
        $region = htmlspecialchars(trim($_POST['region']));
        $contact = htmlspecialchars(trim($_POST['contact']));
        $contact_2 = htmlspecialchars(trim($_POST['contact_2']));
        $previous_due = !empty($_POST['previous_due']) ? floatval($_POST['previous_due']) : 0.00;
        $image_path = '';

        if (isset($_FILES['photo']) && $_FILES['photo']['error'] == UPLOAD_ERR_OK) {
            $target_dir = "uploads/";
            $target_file = $target_dir . basename($_FILES['photo']['name']);
            move_uploaded_file($_FILES['photo']['tmp_name'], $target_file);
            $image_path = $target_file;
        }

        $stmt = $conn->prepare("INSERT INTO customer_info (name, business_name, address, region, contact, contact_2, previous_due, image_path) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        if ($stmt) {
            $stmt->bind_param("ssssssds", $name, $business_name, $address, $region, $contact, $contact_2, $previous_due, $image_path);
            if ($stmt->execute()) {
                $_SESSION['customer_id'] = $stmt->insert_id;
                $_SESSION['step'] = 'cart';
            } else {
                echo "Error: " . $stmt->error;
            }
            $stmt->close();
        } else {
            echo "Error: Could not prepare the SQL statement.";
        }

    } elseif ($step === 'cart' && isset($_POST['cart'])) {
        // Step 2: Save Cart Items
        $customer_id = $_SESSION['customer_id'] ?? null;
        $cart_items = json_decode($_POST['cart'], true);

        if ($customer_id && !empty($cart_items)) {
            $stmt_clear = $conn->prepare("DELETE FROM cart_items WHERE customer_id = ?");
            $stmt_clear->bind_param("i", $customer_id);
            $stmt_clear->execute();
            $stmt_clear->close();

            foreach ($cart_items as $product_name => $item) {
                $quantity = $item['quantity'];
                $price = $item['price'];

                $stmt_insert = $conn->prepare("INSERT INTO cart_items (customer_id, product_name, quantity, price) VALUES (?, ?, ?, ?)");
                if ($stmt_insert) {
                    $stmt_insert->bind_param("isid", $customer_id, $product_name, $quantity, $price);
                    $stmt_insert->execute();
                    $stmt_insert->close();
                } else {
                    echo "Error: Unable to prepare SQL statement for cart items.";
                }
            }
            $_SESSION['step'] = 'post_order';
        } else {
            echo "<script>alert('Error: Cart is empty or customer ID is missing.');</script>";
        }
    } elseif ($step === 'post_order' && isset($_POST['save_post_order'])) {
        // Step 3: Save Post Order Information
        $customer_id = $_SESSION['customer_id'];
        $delivery_type = $_POST['delivery_type'];
        $delivery_address = $delivery_type === 'delivery' ? $_POST['delivery_address'] : null;
        $discount_type = $_POST['discount_type'];
        $discount_per_bag = $discount_type === 'per_bag' ? $_POST['discount_per_bag'] : null;
        $overall_discount = $discount_type === 'overall' ? $_POST['overall_discount'] : null;
        $payment_option = $_POST['payment_option'];
        $card_bank = $payment_option === 'card' ? $_POST['card_bank'] : null;
        $advance_payment = $payment_option === 'credit' ? $_POST['advance_payment'] : 0;

        $stmt = $conn->prepare("INSERT INTO pending_order (customer_id, delivery_type, delivery_address, discount_type, discount_per_bag, overall_discount, payment_option, card_bank, advance_payment) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        if ($stmt) {
            $stmt->bind_param("isssssssd", $customer_id, $delivery_type, $delivery_address, $discount_type, $discount_per_bag, $overall_discount, $payment_option, $card_bank, $advance_payment);
            if ($stmt->execute()) {
                $order_id = $stmt->insert_id;

                $cart_items = [];
                $cart_stmt = $conn->prepare("SELECT * FROM cart_items WHERE customer_id = ?");
                $cart_stmt->bind_param("i", $customer_id);
                $cart_stmt->execute();
                $cart_result = $cart_stmt->get_result();
                while ($row = $cart_result->fetch_assoc()) {
                    $cart_items[] = $row;
                }
                $cart_stmt->close();

                $order_summary = "<div class='order-summary'>";
                $order_summary .= "<h3>Order Summary</h3>";
                $order_summary .= "<p><strong>Order ID:</strong> " . htmlspecialchars($order_id) . "</p>";
                $order_summary .= "<p><strong>Customer Name:</strong> " . htmlspecialchars($name) . "</p>";
                foreach ($cart_items as $item) {
                    $order_summary .= "<p>" . htmlspecialchars($item['product_name']) . " - Quantity: " . htmlspecialchars($item['quantity']) . " - Price: " . htmlspecialchars($item['price']) . "</p>";
                }
                $order_summary .= "<button onclick='window.print()'>Print Receipt</button></div>";

                $_SESSION['step'] = 'completed';
            } else {
                echo "Error: " . $stmt->error;
            }
            $stmt->close();
        }
    }
}

// Determine which step to display
$step = $_SESSION['step'] ?? 'customer_info';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POS System - Ujjal Flour Mills</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500&display=swap" rel="stylesheet">
    <style>
        body { background-color: #121212; color: #ffffff; font-family: 'Roboto', sans-serif; margin: 0; padding: 0; display: flex; flex-direction: column; align-items: center; min-height: 100vh; }
        .header { width: 100%; padding: 15px; background-color: #1f1f1f; color: white; display: flex; justify-content: center; align-items: center; position: relative; box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2); }
        .header h1 { font-size: 24px; margin: 0; }
        .header .home-icon, .header .logout-icon { position: absolute; background: none; border: none; color: white; cursor: pointer; font-size: 20px; }
        .header .home-icon { left: 20px; }
        .header .logout-icon { right: 20px; }
        .container { margin-top: 20px; padding: 20px; background-color: #2c2c2c; border-radius: 8px; width: 90%; max-width: 600px; }
        input[type="text"], input[type="file"], input[type="number"] { width: calc(100% - 20px); margin-bottom: 10px; padding: 10px; border: none; border-radius: 4px; background-color: #3a3a3a; color: #ffffff; }
        button { padding: 10px 20px; background-color: #4caf50; color: white; border: none; border-radius: 4px; cursor: pointer; }
        button:hover { background-color: #45a049; }
        .order-summary { background-color: #1f1f1f; color: #ffffff; border-radius: 8px; padding: 15px; margin-top: 20px; width: 100%; }
        .cart-preview { flex: 1; background-color: #333; padding: 10px; border-radius: 8px; color: #ffffff; margin-left: 20px; height: fit-content; max-width: 300px; display: flex; flex-direction: column; justify-content: space-between; }
    </style>
</head>
<body>
    <div class="header">
        <button class="home-icon" onclick="location.href='user_dashboard.php?logged_in=true';">🏠 Home</button>
        <h1>POS System</h1>
        <button class="logout-icon" onclick="location.href='login.php?logged_in=false';">🔒 Logout</button>
    </div>

    <?php if ($step === 'customer_info'): ?>
        <!-- Customer Info Form -->
        <div class="container">
            <form method="POST" enctype="multipart/form-data">
                <input type="text" name="name" placeholder="Customer Name" required>
                <input type="text" name="business_name" placeholder="Business Name">
                <input type="text" name="address" placeholder="Address">
                <input type="text" name="region" placeholder="Region">
                <input type="text" name="contact" placeholder="Contact Number" required>
                <input type="text" name="contact_2" placeholder="Alternative Contact">
                <input type="number" name="previous_due" step="0.01" placeholder="Previous Due Amount">
                <input type="file" name="photo" accept="image/*">
                <button type="submit" name="save_customer_info">Next</button>
            </form>
        </div>
    <?php elseif ($step === 'cart'): ?>
        <!-- Cart Section -->
        <div class="container">
            <!-- Product Grid and Cart functionality -->
            <input type="text" id="search-bar" class="search-bar" placeholder="Search by product name, type, or grade..." onkeyup="filterProducts()">
            <div class="product-grid" id="product-grid">
                <!-- Populate products dynamically -->
                <?php foreach ($product_results as $product): ?>
                    <div class="product-item" data-product-name="<?= htmlspecialchars($product['product_name']) ?>" data-product-type="<?= htmlspecialchars($product['product_type']) ?>" data-product-grade="<?= htmlspecialchars($product['grade']) ?>">
                        <img src="<?= htmlspecialchars($product['image']) ?>" alt="<?= htmlspecialchars($product['product_name']) ?>">
                        <h4><?= htmlspecialchars($product['product_name']) ?></h4>
                        <p>Type: <?= htmlspecialchars($product['product_type']) ?></p>
                        <p>Grade: <?= htmlspecialchars($product['grade']) ?></p>
                        <p class="price">Price: <?= htmlspecialchars($product['price']) ?> Tk</p>
                        <input type="number" id="quantity-<?= htmlspecialchars($product['product_name']) ?>" min="1" value="1">
                        <button onclick="addToCart('<?= htmlspecialchars($product['product_name']) ?>')">Add to Cart</button>
                    </div>
                <?php endforeach; ?>
            </div>
            <div id="cart-preview" class="cart-preview">
                <h3>Cart Preview</h3>
                <div id="cart-content"></div>
                <button onclick="proceedToCheckout()">Proceed to Checkout</button>
            </div>
        </div>
    <?php elseif ($step === 'post_order'): ?>
        <!-- Post Order Information -->
        <div class="container">
            <form method="POST">
                <!-- Delivery and Discount Options -->
                <select id="delivery_type" name="delivery_type" onchange="toggleDeliveryAddress()">
                    <option value="pickup">Pick Up</option>
                    <option value="delivery">Delivery</option>
                </select>
                <input type="text" id="delivery_address" name="delivery_address" style="display:none;">
                <select id="discount_type" name="discount_type" onchange="toggleDiscountInput()">
                    <option value="per_bag">Discount Per Bag</option>
                    <option value="overall">Overall Discount</option>
                </select>
                <input type="number" id="discount_per_bag" name="discount_per_bag">
                <input type="number" id="overall_discount" name="overall_discount">
                <select id="payment_option" name="payment_option" onchange="togglePaymentOption()">
                    <option value="cash">Cash</option>
                    <option value="card">Card</option>
                    <option value="credit">Credit</option>
                </select>
                <select id="card_bank" name="card_bank" style="display:none;">
                    <option value="bank1">Bank 1</option>
                    <option value="bank2">Bank 2</option>
                </select>
                <input type="number" id="advance_payment" name="advance_payment" style="display:none;">
                <button type="submit" name="save_post_order">Save Order</button>
            </form>
        </div>
    <?php elseif ($step === 'completed'): ?>
        <!-- Order Summary -->
        <div class="order-summary-container">
            <?php echo $order_summary; ?>
            <button onclick="window.print()">Print Receipt</button>
        </div>
    <?php endif; ?>

    <script>
        const cart = {};

        function addToCart(productName) {
            const quantity = document.getElementById('quantity-' + productName).value;
            const price = parseFloat(document.querySelector(`[data-product-name="${productName}"] .price`).innerText.split(' ')[1]);

            if (!cart[productName]) {
                cart[productName] = {
                    quantity: parseInt(quantity),
                    price: price
                };
            } else {
                cart[productName].quantity += parseInt(quantity);
            }
            updateCartPreview();
        }

        function updateCartPreview() {
            const cartContent = document.getElementById('cart-content');
            let html = '<ul>';
            let total = 0;
            for (const product in cart) {
                const item = cart[product];
                total += item.price * item.quantity;
                html += `<li>${product}: ${item.quantity} x ${item.price} Tk = ${item.quantity * item.price} Tk</li>`;
            }
            html += `</ul><p>Total: ${total} Tk</p>`;
            cartContent.innerHTML = html;
        }

        function proceedToCheckout() {
            const formData = new FormData();
            formData.append('cart', JSON.stringify(cart));

            fetch('pos_system.php', {
                method: 'POST',
                body: formData
            }).then(() => {
                window.location.href = "pos_system.php?step=post_order";
            }).catch(error => console.error('Error:', error));
        }

        function toggleDeliveryAddress() {
            const deliveryType = document.getElementById('delivery_type').value;
            const deliveryAddressGroup = document.getElementById('delivery_address');
            deliveryAddressGroup.style.display = deliveryType === 'delivery' ? 'block' : 'none';
        }

        function toggleDiscountInput() {
            const discountType = document.getElementById('discount_type').value;
            document.getElementById('discount_per_bag').style.display = discountType === 'per_bag' ? 'block' : 'none';
            document.getElementById('overall_discount').style.display = discountType === 'overall' ? 'block' : 'none';
        }

        function togglePaymentOption() {
            const paymentOption = document.getElementById('payment_option').value;
            document.getElementById('card_bank').style.display = paymentOption === 'card' ? 'block' : 'none';
            document.getElementById('advance_payment').style.display = paymentOption === 'credit' ? 'block' : 'none';
        }
    </script>
</body>
</html>
