<?php
session_start();
include 'db.php'; // Include the database connection

// Ensure the user is logged in and is an admin
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['username'] !== 'ziead') {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Debugging: Check form submission data
    echo '<pre>';
    var_dump($_POST); // Print all form data
    echo '</pre>';

    // Capture form inputs
    $product_name = $_POST['product_name'];
    $product_quantity = $_POST['product_quantity']; // Changed from product_type to product_quantity
    $unit = $_POST['unit']; // New: Get the selected unit
    $product_type = $product_quantity . ' ' . $unit; // Combine quantity and unit
    $grade = $_POST['grade'];  // Grade from the form submission
    $price = $_POST['price'];
    $costing_price = $_POST['costing_price'];
    $remarks = $_POST['remarks'];

    // Handle optional image upload
    $image_path = NULL;
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $image_name = basename($_FILES['image']['name']);
        $image_path = 'uploads/' . $image_name;
        move_uploaded_file($_FILES['image']['tmp_name'], $image_path); // Save the file to the "uploads" directory
    }

    // Debugging: Check all variables before passing them to the query
    echo "<pre>";
    echo "Product Name: $product_name\n";
    echo "Product Type (Quantity & Unit): $product_type\n"; // Updated debug output
    echo "Grade: $grade\n";
    echo "Price: $price\n";
    echo "Costing Price: $costing_price\n";
    echo "Remarks: $remarks\n";
    echo "Image Path: $image_path\n";
    echo "</pre>";

    // Insert new product into the database using prepared statements
    $stmt = $conn->prepare("INSERT INTO admin_product_srg (product_name, product_type, grade, price, costing_price, remarks, image) VALUES (?, ?, ?, ?, ?, ?, ?)");

    // Check if the statement prepared successfully
    if (!$stmt) {
        die('Prepare statement failed: ' . htmlspecialchars($conn->error));  // Improved error message
    }

    // Bind parameters to the statement
    // The 'product_type' column in your database should be able to store values like "50 kg", "10 piece", "1 liter"
    $bind_result = $stmt->bind_param("ssiddss", $product_name, $product_type, $grade, $price, $costing_price, $remarks, $image_path);

    // Check if binding the parameters worked
    if (!$bind_result) {
        die("Binding parameters failed: (" . $stmt->errno . ") " . $stmt->error);  // Improved error message for binding
    }

    // Execute the statement and handle errors
    if ($stmt->execute()) {
        echo "<script>alert('Product added successfully!'); window.location.href='admin.php';</script>";
    } else {
        echo "Error executing statement: (" . $stmt->errno . ") " . $stmt->error;  // Improved error message for execution
    }

    // Close the statement
    $stmt->close();
}

// Close the database connection
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Product</title>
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
            justify-content: center;
            min-height: 100vh;
        }

        .container {
            background-color: #1f1f1f;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.25);
        }

        .container h2 {
            margin-bottom: 20px;
        }

        .container form {
            display: flex;
            flex-direction: column;
        }

        .container form input, .container form select, .container form textarea {
            margin-bottom: 15px;
            padding: 10px;
            border-radius: 5px;
            border: 1px solid #ddd;
            background-color: #333;
            color: white;
        }

        .container form button {
            padding: 10px;
            border-radius: 5px;
            border: none;
            background-color: #007bff;
            color: white;
            cursor: pointer;
        }

        .container form button:hover {
            background-color: #0056b3;
        }

        /* Added for quantity and unit grouping */
        .input-group {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
        }

        .input-group input {
            flex-grow: 1;
            margin-right: 10px; /* Space between input and select */
            margin-bottom: 0; /* Override default margin */
        }

        .input-group select {
            width: auto; /* Allow select to shrink to content */
            margin-bottom: 0; /* Override default margin */
        }
    </style>
</head>
<body>

<div class="container">
    <h2>Add New Product</h2>
    <form method="POST" action="add_product.php" enctype="multipart/form-data">
        <input type="text" name="product_name" placeholder="Product Name" required>

        <div class="input-group">
            <input type="number" step="0.01" name="product_quantity" placeholder="Quantity" required>
            <select name="unit" required>
                <option value="kg">kg</option>
                <option value="piece">piece</option>
                <option value="liter">liter</option>
            </select>
        </div>

        <select name="grade" required>
            <option value="Grade-1">Grade-1</option>
            <option value="Grade-2">Grade-2</option>
            <option value="Grade-3">Grade-3</option>
            <option value="Grade-4">Grade-4</option>
            <option value="Grade-5">Grade-5</option>
            <option value="Grade-6">Grade-6</option>
            <option value="Grade-7">Grade-7</option>
            <option value="Vushi">Vushi</option>
            <option value="By-product">By-product</option>
            <option value="Other">Other</option>
        </select>

        <input type="number" step="0.01" name="price" placeholder="Price (Tk)" required>
        <input type="number" step="0.01" name="costing_price" placeholder="Costing Price (Tk)" required>

        <select name="remarks" required>
            <option value="sirajgonj mill">Sirajgonj Mill</option>
            <option value="dhaka mill">Dhaka Mill</option>
        </select>

        <input type="file" name="image" accept="image/*">

        <button type="submit">Add Product</button>
    </form>
</div>

</body>
</html>