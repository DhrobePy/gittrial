<?php
session_start();
include 'db.php'; // Include the database connection

// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Ensure the admin is logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php?logged_in=false");
    exit();
}

// Process form submission for adding a new customer
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Retrieve and sanitize form inputs
    $name = htmlspecialchars($_POST['name']);
    $business_name = htmlspecialchars($_POST['business_name']);
    $address = htmlspecialchars($_POST['address']);
    $region = htmlspecialchars($_POST['region']);
    $contact = htmlspecialchars($_POST['contact']);
    $contact_2 = htmlspecialchars($_POST['contact_2']);
    $previous_due = (float)$_POST['previous_due']; // Ensure previous_due is numeric
    $credit_limit = (float)$_POST['credit_limit']; // Ensure credit limit is numeric

    // Insert new customer data into the database
    $insert_query = "INSERT INTO customer_info_srg (name, business_name, address, region, contact, contact_2, previous_due, credit_limit) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($insert_query);

    if ($stmt) {
        $stmt->bind_param("ssssssdd", $name, $business_name, $address, $region, $contact, $contact_2, $previous_due, $credit_limit);
        $stmt->execute();

        if ($stmt->affected_rows > 0) {
            echo "<script>alert('Customer added successfully!'); window.location.href = 'admin.php';</script>";
        } else {
            echo "<script>alert('Failed to add customer.'); window.history.back();</script>";
        }
    } else {
        die("Prepare failed: " . $conn->error);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Customer</title>
    <style>
        body {
            font-family: 'Arial', sans-serif;
            padding: 20px;
            margin: 0;
            background-color: #f4f4f4;
        }

        .container {
            max-width: 600px;
            margin: 0 auto;
            background-color: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }

        h1 {
            text-align: center;
            font-size: 24px;
            margin-bottom: 20px;
        }

        form {
            display: flex;
            flex-direction: column;
        }

        label {
            margin-bottom: 5px;
            font-weight: bold;
        }

        input[type="text"],
        input[type="number"] {
            padding: 10px;
            margin-bottom: 20px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 16px;
        }

        input[type="submit"] {
            padding: 10px;
            background-color: #007bff;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }

        input[type="submit"]:hover {
            background-color: #0056b3;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Add New Customer</h1>
        <form method="POST">
            <label for="name">Customer Name</label>
            <input type="text" name="name" id="name" required>

            <label for="business_name">Business Name</label>
            <input type="text" name="business_name" id="business_name">

            <label for="address">Address</label>
            <input type="text" name="address" id="address" required>

            <label for="region">Region</label>
            <input type="text" name="region" id="region">

            <label for="contact">Contact Number</label>
            <input type="text" name="contact" id="contact" required>

            <label for="contact_2">Alternative Contact</label>
            <input type="text" name="contact_2" id="contact_2">

            <label for="previous_due">Previous Due Amount</label>
            <input type="number" name="previous_due" id="previous_due" step="0.01" value="0.00" required>

            <label for="credit_limit">Credit Limit</label>
            <input type="number" name="credit_limit" id="credit_limit" step="0.01" value="0.00" required>

            <input type="submit" value="Add Customer">
        </form>
    </div>
</body>
</html>
