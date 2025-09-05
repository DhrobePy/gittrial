<?php
include 'db.php'; // Include the database connection

$order_id = $_GET['order_id'] ?? null;

if (!$order_id) {
    echo "Order ID is missing.";
    exit();
}

// Fetch order details
$stmt = $conn->prepare("SELECT * FROM orders_srg WHERE id = ?");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Fetch customer details
$customer_id = $order['customer_id'];
$stmt = $conn->prepare("SELECT * FROM customer_info_srg WHERE id = ?");
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$customer = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Fetch cart items for this order
$stmt = $conn->prepare("SELECT * FROM cart_items_srg WHERE customer_id = ?");
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$cart_items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Display the fetched details
echo "<strong>Customer Name:</strong> " . htmlspecialchars($customer['name']) . "<br>";
echo "<strong>Contact:</strong> " . htmlspecialchars($customer['contact']) . "<br>";
echo "<strong>Address:</strong> " . htmlspecialchars($customer['address']) . "<br>";
echo "<strong>Order Date:</strong> " . date("d-m-Y", strtotime($order['created_at'])) . "<br>";
echo "<strong>Delivery Address:</strong> " . htmlspecialchars($order['delivery_address']) . "<br>";
echo "<strong>Total Amount:</strong> " . htmlspecialchars(number_format($order['total_amount'], 2)) . " Tk<br>";
echo "<hr>";

echo "<h4>Cart Details:</h4>";
foreach ($cart_items as $item) {
    echo "Product: " . htmlspecialchars($item['product_name']) . ", Qty: " . htmlspecialchars($item['quantity']) . ", Price: " . htmlspecialchars($item['price']) . " Tk<br>";
}
?>
