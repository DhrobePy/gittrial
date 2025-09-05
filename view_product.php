<?php
session_start();
include 'db.php'; // Include the database connection

// Handle logout action
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_destroy();
    header("Location: login.php");
    exit();
}

// Handle search and filter form submission
$search_query = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $conditions = [];
    $params = [];

    if (!empty($_POST['product_name'])) {
        $conditions[] = "product_name LIKE ?";
        $params[] = "%" . $_POST['product_name'] . "%";
    }
    if (!empty($_POST['product_type'])) {
        $conditions[] = "product_type LIKE ?";
        $params[] = "%" . $_POST['product_type'] . "%";
    }
    if (!empty($_POST['grade'])) {
        $conditions[] = "grade LIKE ?";
        $params[] = "%" . $_POST['grade'] . "%";
    }
    if (!empty($_POST['remarks'])) {
        $conditions[] = "remarks LIKE ?";
        $params[] = "%" . $_POST['remarks'] . "%";
    }

    $search_query = "SELECT product_name, product_type, grade, remarks, price, costing_price FROM admin_product_srg";
    if (!empty($conditions)) {
        $search_query .= " WHERE " . implode(' AND ', $conditions);
    }
}

$stmt = $conn->prepare($search_query ?: "SELECT product_name, product_type, grade, remarks, price, costing_price FROM admin_product_srg");
if (!empty($params)) {
    $stmt->bind_param(str_repeat('s', count($params)), ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Products</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500&display=swap" rel="stylesheet">
    <style>
        body {
            background-image: url('greet.jpg');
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
            justify-content: center; /* Center the title */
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
            left: 20px; /* Position at the left corner */
        }

        .header .logout-icon {
            right: 20px; /* Position at the right corner */
        }

        .container {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            padding: 20px;
            width: 90%;
            max-width: 1200px;
            height: 80%; /* Fixed height to 80% of the remaining page height */
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.37);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.18);
            margin-top: 20px;
            overflow-y: auto; /* Allow vertical scrolling */
            position: fixed; /* Fix the container */
            top: 100px; /* Adjusted from the top considering header height */
            bottom: 20px; /* Adjusted from the bottom */
        }

        .search-form {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            margin-bottom: 20px;
            gap: 10px;
        }

        .search-form input, .search-form button {
            padding: 10px;
            border-radius: 5px;
            border: 1px solid #ddd;
            outline: none;
            flex: 1;
            min-width: 150px;
        }

        .search-form button {
            background-color: #007bff;
            color: white;
            border: none;
            cursor: pointer;
            flex: 0 0 auto;
        }

        .search-form button:hover {
            background-color: #0056b3;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            overflow-x: auto; /* Allow horizontal scrolling */
        }

        th, td {
            padding: 10px;
            text-align: left;
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
            white-space: wrap; /* Prevent content from wrapping */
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

        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                justify-content: center;
                align-items: center;
            }

            .header h1 {
                font-size: 18px;
                margin-bottom: 10px;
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

            .search-form input {
                margin-bottom: 10px;
                min-width: auto;
                flex: 1 1 100%; /* Full width on smaller screens */
            }
        }
    </style>
</head>
<body>

<!-- Header with title, home icon, and logout button -->
<div class="header">
    <!-- Home Icon to route to admin page -->
    <button class="home-icon" onclick="window.location.href='admin.php'">&#x1F3E0;</button>
    <h1>Product View Dashboard</h1>
    <!-- Logout Icon -->
    <button class="logout-icon" onclick="window.location.href='?action=logout'">&#x1F511;</button>
</div>

<div class="container">
    <!-- Search and Filter Form -->
    <form method="POST" class="search-form">
        <input type="text" name="product_name" placeholder="Product Name" value="<?= htmlspecialchars($_POST['product_name'] ?? '') ?>">
        <input type="text" name="product_type" placeholder="Product Type" value="<?= htmlspecialchars($_POST['product_type'] ?? '') ?>">
        <input type="text" name="grade" placeholder="Grade" value="<?= htmlspecialchars($_POST['grade'] ?? '') ?>">
        <input type="text" name="remarks" placeholder="Remarks" value="<?= htmlspecialchars($_POST['remarks'] ?? '') ?>">
        <button type="submit">Search & Filter</button>
    </form>

    <!-- Product Table -->
    <table>
        <thead>
            <tr>
                <th>Product Name</th>
                <th>Weight</th>
                <th>Grade</th>
                <th>Remarks</th>
                <th>Current Price</th>
                <th>Current Cost</th> <!-- New Column for Current Cost -->
                <th>Change-1</th> <!-- Updated Column Name -->
                <th>Change-2</th> <!-- Updated Column Name -->
                <th>Change-3</th> <!-- Updated Column Name -->
            </tr>
        </thead>
        <tbody>
            <?php if ($result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <?php
                    // Fetch last three price updates for each product
                    $product_name = $row['product_name'];
                    $product_type = $row['product_type'];
                    $grade = $row['grade'];
                    $price_history_query = "SELECT updated_price, DATE(update_date) AS update_date FROM price_history_srg 
                                            WHERE product_name = ? AND product_type = ? AND grade = ? 
                                            ORDER BY update_date DESC LIMIT 3";
                    $stmt = $conn->prepare($price_history_query);
                    $stmt->bind_param("sss", $product_name, $product_type, $grade);
                    $stmt->execute();
                    $history_result = $stmt->get_result();

                    // Initialize columns for the last three price changes
                    $price_changes = ["", "", ""];

                    // Fetch the last three price updates and store them in the columns
                    $i = 0;
                    while ($history = $history_result->fetch_assoc()) {
                        $price_changes[$i] = htmlspecialchars($history['updated_price']) . " (" . htmlspecialchars($history['update_date']) . ")";
                        $i++;
                    }
                    ?>
                    <tr>
                        <td><?= htmlspecialchars($row['product_name']) ?></td>
                        <td><?= htmlspecialchars($row['product_type']) ?></td>
                        <td><?= htmlspecialchars($row['grade']) ?></td>
                        <td><?= htmlspecialchars($row['remarks']) ?></td>
                        <td><?= htmlspecialchars($row['price']) ?></td>
                        <td><?= htmlspecialchars($row['costing_price']) ?></td> <!-- Display Current Cost -->
                        <td><?= $price_changes[0] ?></td>
                        <td><?= $price_changes[1] ?></td>
                        <td><?= $price_changes[2] ?></td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="9">No products found.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

</body>
</html>
