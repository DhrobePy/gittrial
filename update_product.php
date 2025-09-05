<?php
session_start();
include 'db.php'; // Include the database connection

// Ensure the user is logged in and is an admin
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['username'] !== 'ziead') {
    header("Location: login.php");
    exit();
}

// Enable error reporting for debugging
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Handle price updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_price'])) {
    $new_prices = $_POST['new_price'];
    $update_grade = $_POST['filter_grade'];
    $update_type = $_POST['filter_product_type'];

    foreach ($new_prices as $product_key => $new_price) {
        // Split the product key into its components
        list($product_name, $product_type, $grade) = explode('|', $product_key);

        // Update the price in the 'admin_product' table
        $update_query = "UPDATE admin_product_srg SET price = ? WHERE product_name = ? AND product_type = ? AND grade = ?";
        $stmt = $conn->prepare($update_query);
        if ($stmt) {
            $stmt->bind_param("dsss", $new_price, $product_name, $product_type, $grade);
            $stmt->execute();
        } else {
            echo "Error preparing update query: " . $conn->error;
        }

        // Insert the updated price into the 'price_history' table
        $insert_history_query = "INSERT INTO price_history_srg (product_name, product_type, grade, updated_price) VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($insert_history_query);
        if ($stmt) {
            $stmt->bind_param("sssd", $product_name, $product_type, $grade, $new_price);
            $stmt->execute();
        } else {
            echo "Error preparing insert query: " . $conn->error;
        }
    }
    echo "<p>Prices updated successfully!</p>";
}

// Handle filtering products
$filtered_products = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['filter_grade']) && isset($_POST['filter_product_type'])) {
    $filter_grade = $_POST['filter_grade'];
    $filter_product_type = $_POST['filter_product_type'];

    // Fetch products by grade and product type from the 'admin_product' table
    $filter_query = "SELECT product_name, product_type, grade, remarks, price FROM admin_product_srg WHERE grade = ? AND product_type = ?";
    $stmt = $conn->prepare($filter_query);
    if ($stmt) {
        $stmt->bind_param("ss", $filter_grade, $filter_product_type);
        $stmt->execute();
        $filtered_products = $stmt->get_result();
        if ($filtered_products->num_rows === 0) {
            echo "<p>No products found for this grade and product type.</p>";
        }
    } else {
        echo "Error preparing filter query: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Products</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500&display=swap" rel="stylesheet">
    <style>
        /* Global reset */
        *,
        *::before,
        *::after {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Roboto', sans-serif;
        }

        /* Body styling */
        body {
            background-image: url('greet.jpg');
            color: #333;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 20px;
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
        }

        /* Header styling */
        .header {
            width: 100%;
            padding: 20px;
            background-color: rgba(52, 58, 64, 0.9); /* Slight transparency */
            color: #ffffff;
            display: flex;
            justify-content: center;
            align-items: center;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            position: fixed;
            top: 0;
            left: 0;
            z-index: 1000;
        }

        /* Add padding to body to prevent overlap with header */
        body {
            padding-top: 80px;
        }

        /* Header elements */
        header h1 {
            font-size: 28px;
        }

        header .home-icon,
        header .logout-icon {
            position: absolute;
            background: none;
            border: none;
            color: white;
            cursor: pointer;
            font-size: 24px;
        }

        header .home-icon {
            left: 20px;
        }

        header .logout-icon {
            right: 20px;
        }


        .container {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            padding: 20px;
            width: 90%;
            max-width: 1200px;
            height: 80%;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.37);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.18);
            margin-top: 20px;
            overflow-y: auto;
            position: fixed;
            top: 100px;
            bottom: 20px;
        }

        .filter-form, .update-form {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            margin-bottom: 20px;
            gap: 10px;
        }

        .filter-form select, .filter-form button, .update-form input, .update-form button {
            padding: 10px;
            border-radius: 5px;
            border: 1px solid #ddd;
            outline: none;
            background-color: #1f1f1f;
            color: white;
        }

        .filter-form button, .update-form button {
            background-color: #007bff;
            cursor: pointer;
        }

        .filter-form button:hover, .update-form button:hover {
            background-color: #0056b3;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            overflow-x: auto;
        }

        th, td {
            padding: 10px;
            text-align: left;
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
            white-space: nowrap;
        }

        th {
            background-color: #007bff;
            color: white;
        }

        tr:nth-child(even) {
            background-color: rgba(255, 255, 255, 0.05);
        }

        tr:hover {
            background-color: rgba(255, 255, 255, 0.1);
        }

        /* Responsive design */
        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                justify-content: center;
                align-items: center;
            }

            .header h1 {
                font-size: 24px;
            }

            .header .home-icon {
                left: auto;
                top: 10px;
                transform: translateY(-50%);
            }

            .header .logout-icon {
                right: auto;
                bottom: 10px;
                transform: translateY(50%);
            }

            th, td {
                padding: 8px;
                font-size: 12px;
            }

            .filter-form select {
                margin-bottom: 10px;
                min-width: auto;
                flex: 1 1 100%;
            }
        }
    </style>
</head>
<body>

<!-- Header with title, home icon, and logout button -->
<div class="header">
    <!-- Home Icon to route to admin page -->
    <button class="home-icon" onclick="window.location.href='admin.php'">&#x1F3E0;</button>
    <h1>Update Product Dashboard</h1>
    <!-- Logout Icon -->
    <button class="logout-icon" onclick="window.location.href='?action=logout'">&#x1F511;</button>
</div>

<div class="container">
    <!-- Form for filtering products -->
    <form method="POST" class="filter-form">
        <label for="filter_grade">Select Grade:</label>
        <select name="filter_grade" required>
            <?php
            $grades_result = $conn->query("SELECT DISTINCT grade FROM admin_product_srg");
            while ($grade_row = $grades_result->fetch_assoc()) {
                echo '<option value="' . htmlspecialchars($grade_row['grade']) . '">' . htmlspecialchars($grade_row['grade']) . '</option>';
            }
            ?>
        </select>

        <label for="filter_product_type">Select Product Type:</label>
        <select name="filter_product_type" required>
            <?php
            $product_types_result = $conn->query("SELECT DISTINCT product_type FROM admin_product_srg");
            while ($product_type_row = $product_types_result->fetch_assoc()) {
                echo '<option value="' . htmlspecialchars($product_type_row['product_type']) . '">' . htmlspecialchars($product_type_row['product_type']) . '</option>';
            }
            ?>
        </select>

        <button type="submit">Filter</button>
    </form>

    <!-- Display Filtered Results and Update Prices -->
    <?php if (!empty($filtered_products)): ?>
        <form method="POST" class="update-form">
            <input type="hidden" name="filter_grade" value="<?= htmlspecialchars($filter_grade) ?>">
            <input type="hidden" name="filter_product_type" value="<?= htmlspecialchars($filter_product_type) ?>">

            <table>
                <thead>
                    <tr>
                        <th>Product Name</th>
                        <th>Product Type</th>
                        <th>Grade</th>
                        <th>Remarks</th>
                        <th>Current Price</th>
                        <th>New Price</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $filtered_products->fetch_assoc()): ?>
                        <?php $product_key = htmlspecialchars($row['product_name'] . '|' . $row['product_type'] . '|' . $row['grade']); ?>
                        <tr>
                            <td><?= htmlspecialchars($row['product_name']) ?></td>
                            <td><?= htmlspecialchars($row['product_type']) ?></td>
                            <td><?= htmlspecialchars($row['grade']) ?></td>
                            <td><?= htmlspecialchars($row['remarks']) ?></td>
                            <td><?= htmlspecialchars($row['price']) ?></td>
                            <td><input type="number" name="new_price[<?= $product_key ?>]" step="0.01" required></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <button type="submit" name="update_price">Update Price</button>
        </form>
    <?php elseif (isset($_POST['filter_grade'])): ?>
        <p>No products found for this grade and product type.</p>
    <?php endif; ?>
</div>

</body>
</html>
