<?php
session_start();
include 'db.php'; // Include the database connection

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Check if customer ID is passed from pos_existing.php and store in session
if (isset($_GET['customer_id'])) {
    $_SESSION['customer_id'] = $_GET['customer_id'];
}

// Retrieve customer ID from session
$customer_id = $_SESSION['customer_id'] ?? null;

if (!$customer_id) {
    echo "<script>alert('Customer ID is missing. Please select a customer.'); window.location.href='pos_existing.php';</script>";
    exit();
}

// Fetch customer information from the database
$stmt_customer = $conn->prepare("SELECT * FROM customer_info_srg WHERE id = ?");
$stmt_customer->bind_param("i", $customer_id);
$stmt_customer->execute();
$customer_info = $stmt_customer->get_result()->fetch_assoc();
$stmt_customer->close();

// Fetch all products for the product grid in the order they appear in the table
$stmt = $conn->prepare("SELECT * FROM admin_product_srg");
$product_results = [];

if ($stmt) {
    $stmt->execute();
    $product_result = $stmt->get_result();
    
    while ($row = $product_result->fetch_assoc()) {
        $product_results[] = $row; // Store all products as they are fetched
    }
    $stmt->close();
} else {
    echo "Error: " . $conn->error;
    exit();
}

// Handle the cart saving functionality
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cart'])) {
    $cart_items = json_decode($_POST['cart'], true); // Decode the JSON cart data

    if (!empty($cart_items)) {
        // Clear previous cart items for the customer to avoid duplicates
        $stmt_clear = $conn->prepare("DELETE FROM cart_items_srg WHERE customer_id = ?");
        $stmt_clear->bind_param("i", $customer_id);
        $stmt_clear->execute();
        $stmt_clear->close();

        // Insert new cart items into the database
        foreach ($cart_items as $item) {
            $product_id = $item['product_id'];
            $product_name = $item['product_name'];
            $quantity = $item['quantity'];
            $price = $item['price'];

            $stmt_insert = $conn->prepare("INSERT INTO cart_items_srg (customer_id, product_id, product_name, quantity, price) VALUES (?, ?, ?, ?, ?)");
            if ($stmt_insert) {
                $stmt_insert->bind_param("iisid", $customer_id, $product_id, $product_name, $quantity, $price);
                $stmt_insert->execute();
                $stmt_insert->close();
            } else {
                echo "Error: Unable to prepare SQL statement for cart items.";
            }
        }

        // Redirect to post_order.php after saving the cart items
        header("Location: post_order.php");
        exit();
    } else {
        echo "<script>alert('Error: Cart is empty or customer ID is missing.');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POS Cart - Ujjal Flour Mills</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500&display=swap" rel="stylesheet">
    <style>
        body {
            background-color: #121212;
            color: #ffffff;
            font-family: 'Roboto', sans-serif;
            margin: 0;
            padding: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            min-height: 100vh;
        }

        .header {
            width: 100%;
            padding: 15px;
            background-color: #1f1f1f;
            color: white;
            display: flex;
            justify-content: center;
            align-items: center;
            position: relative;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
        }

        .header h1 {
            font-size: 24px;
            margin: 0;
        }

        .header .home-icon, .header .logout-icon {
            position: absolute;
            background: none;
            border: none;
            color: white;
            cursor: pointer;
            font-size: 20px;
        }

        .header .home-icon {
            left: 20px;
        }

        .header .logout-icon {
            right: 20px;
        }

        .container {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            padding: 20px;
            width: 90%;
            max-width: 1200px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.37);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.18);
            margin-top: 20px;
            display: flex;
            justify-content: space-between;
            position: relative;
        }

        .search-bar {
            width: 100%;
            padding: 10px;
            margin-bottom: 15px;
            border-radius: 5px;
            border: 1px solid #ddd;
            font-size: 16px;
        }

        .product-grid-container {
            flex: 3;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .product-grid {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
        }

        .product-item {
            background: #2c2c2c;
            border-radius: 10px;
            padding: 15px;
            margin: 10px;
            width: 200px;
            text-align: center;
            color: #ffffff;
        }

        .product-item h4 {
            margin: 10px 0;
        }

        .product-item img {
            max-width: 100%;
            border-radius: 8px;
            margin-bottom: 10px;
        }

        .product-item button {
            padding: 5px 10px;
            background-color: #4caf50;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }

        .product-item button:hover {
            background-color: #45a049;
        }

        .cart-preview {
            flex: 1;
            background-color: #333;
            padding: 10px;
            border-radius: 8px;
            color: #ffffff;
            margin-left: 20px;
            height: fit-content;
            max-width: 300px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .checkout-button {
            background-color: #007bff;
            color: white;
            border: none;
            padding: 10px 20px;
            margin-top: 15px;
            border-radius: 4px;
            cursor: pointer;
            align-self: center;
        }

        .checkout-button:hover {
            background-color: #0056b3;
        }
    </style>
</head>
<body>
    <div class="header">
        <button class="home-icon" onclick="location.href='user_dashboard.php?logged_in=true';">🏠 Home</button>
        <h1>POS Cart</h1>
        <button class="logout-icon" onclick="location.href='login.php?logged_in=false';">🔒 Logout</button>
    </div>
    <div class="container">
        <!-- Product Grid Container -->
        <div class="product-grid-container">
            <!-- Search bar for dynamic filtering -->
            <input type="text" id="search-bar" class="search-bar" placeholder="Search by product name, type, or grade..." onkeyup="filterProducts()">
            
            <?php if (!empty($product_results)): ?>
            <div class="product-grid" id="product-grid">
                <?php foreach ($product_results as $product): ?>
                    <div class="product-item" data-product-id="<?= htmlspecialchars($product['id']) ?>" data-product-name="<?= htmlspecialchars($product['product_name']) ?>" data-product-type="<?= htmlspecialchars($product['product_type']) ?>" data-product-grade="<?= htmlspecialchars($product['grade']) ?>">
                        <?php if (!empty($product['image'])): ?>
                            <img src="<?= htmlspecialchars($product['image']) ?>" alt="<?= htmlspecialchars($product['product_name']) ?>">
                        <?php endif; ?>
                        <h4><?= htmlspecialchars($product['product_name']) ?></h4>
                        <p>Type: <?= htmlspecialchars($product['product_type']) ?></p>
                        <p>Grade: <?= htmlspecialchars($product['grade']) ?></p>
                        <p class="price">Price: <?= htmlspecialchars($product['price']) ?> Tk</p>
                        <input type="number" id="quantity-<?= htmlspecialchars($product['id']) ?>" min="1" value="1">
                        <button onclick="addToCart('<?= htmlspecialchars($product['id']) ?>', '<?= htmlspecialchars($product['product_name']) ?>')">Add to Cart</button>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
                <p>No products available.</p>
            <?php endif; ?>
        </div>

        <!-- Cart Preview Section -->
        <div id="cart-preview" class="cart-preview">
            <h3>Cart Preview</h3>
            <div id="cart-content"></div>
            <!-- Checkout Button Outside Cart Content -->
            <button class="checkout-button" onclick="proceedToCheckout()">Proceed to Checkout</button>
        </div>
    </div>

<script>
    const cart = {};

    function addToCart(productId, productName) {
        const quantity = document.getElementById('quantity-' + productId).value;
        const price = parseFloat(document.querySelector(`[data-product-id="${productId}"] .price`).innerText.split(' ')[1]);

        if (!cart[productId]) {
            cart[productId] = {
                product_id: productId,
                product_name: productName,
                quantity: parseInt(quantity),
                price: price
            };
        } else {
            cart[productId].quantity += parseInt(quantity);
        }
        updateCartPreview();
    }

    function updateCartPreview() {
        const cartContent = document.getElementById('cart-content');
        let html = '<ul>';
        let total = 0;
        for (const productId in cart) {
            const item = cart[productId];
            total += item.price * item.quantity;
            html += `<li>${item.product_name}: ${item.quantity} x ${item.price} Tk = ${item.quantity * item.price} Tk</li>`;
        }
        html += `</ul><p>Total: ${total} Tk</p>`;
        cartContent.innerHTML = html;
    }

    function proceedToCheckout() {
    if (!cart || Object.keys(cart).length === 0) {
        alert('Your cart is empty. Please add some products before checking out.');
        return; // Stop the function if the cart is empty
    }

    const formData = new FormData();
    formData.append('cart', JSON.stringify(cart));

    // Display a loading message or spinner here
    console.log('Processing checkout...');

    fetch('pos_cart.php', {
        method: 'POST',
        body: formData
    }).then(response => {
        if (!response.ok) {
            throw new Error('Network response was not OK');
        }
        return response.text();
    }).then(data => {
        console.log('Checkout successful:', data); // Log server response for debugging
        window.location.href = "post_order.php"; // Redirect after successful processing
    }).catch(error => {
        console.error('Error during checkout:', error);
        alert('Failed to process your cart. Please try again.'); // Inform the user on failure
    });
}


    // JavaScript function for dynamic filtering
    function filterProducts() {
        const searchValue = document.getElementById('search-bar').value.toLowerCase();
        const productItems = document.querySelectorAll('.product-item');

        productItems.forEach((item) => {
            const name = item.getAttribute('data-product-name').toLowerCase();
            const type = item.getAttribute('data-product-type').toLowerCase();
            const grade = item.getAttribute('data-product-grade').toLowerCase();

            if (name.includes(searchValue) || type.includes(searchValue) || grade.includes(searchValue)) {
                item.style.display = 'block'; // Show matching products
            } else {
                item.style.display = 'none'; // Hide non-matching products
            }
        });
    }
</script>

</body>
</html>
