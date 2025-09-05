<?php
session_start();
include 'db.php'; // Include the database connection

// Ensure the user is logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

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

    $search_query = "SELECT product_name, product_type, grade, remarks, price FROM admin_product_srg";
    if (!empty($conditions)) {
        $search_query .= " WHERE " . implode(' AND ', $conditions);
    }
}

$stmt = $conn->prepare($search_query ?: "SELECT product_name, product_type, grade, remarks, price FROM admin_product_srg");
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
    <title>Product Prices</title>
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
                flex: 1 1 100%;
            }
        }
    </style>
</head>
<body>

<!-- Header with title, home icon, and logout button -->
<div class="header">
    <!-- Home Icon to route to user dashboard -->
    <button class="home-icon" onclick="window.location.href='user_dashboard.php'">&#x1F3E0;</button>
    <h1>Product Prices</h1>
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
                <th>Product Type</th>
                <th>Grade</th>
                <th>Remarks</th>
                <th>Current Price</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['product_name']) ?></td>
                        <td><?= htmlspecialchars($row['product_type']) ?></td>
                        <td><?= htmlspecialchars($row['grade']) ?></td>
                        <td><?= htmlspecialchars($row['remarks']) ?></td>
                        <td><?= htmlspecialchars($row['price']) ?></td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5">No products found.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

</body>
</html>
