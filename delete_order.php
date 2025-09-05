<?php
include 'db.php'; // Include the database connection

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Get the order ID from the GET request
$order_id = $_GET['order_id'] ?? null;

if (!$order_id) {
    echo "Order ID is missing.";
    exit();
}

// Fetch the customer ID associated with the order
$stmt = $conn->prepare("SELECT customer_id FROM orders WHERE id = ?");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$order) {
    echo "Order not found.";
    exit();
}

$customer_id = $order['customer_id'];

// Delete associated cart items
$stmt = $conn->prepare("DELETE FROM cart_items WHERE customer_id = ?");
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$stmt->close();

// Delete the order
$stmt = $conn->prepare("DELETE FROM orders WHERE id = ?");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$stmt->close();

echo "Order deleted successfully.";
?>
