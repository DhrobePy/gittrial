<?php
session_start(); // Start session to store customer ID
require_once 'db.php'; // Include the database connection

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Collect form data and sanitize input
    $name = htmlspecialchars(trim($_POST['name']));
    $business_name = htmlspecialchars(trim($_POST['business_name']));
    $address = htmlspecialchars(trim($_POST['address']));
    $region = htmlspecialchars(trim($_POST['region']));
    $contact = htmlspecialchars(trim($_POST['contact']));
    $contact_2 = htmlspecialchars(trim($_POST['contact_2']));
    $previous_due = !empty($_POST['previous_due']) ? floatval($_POST['previous_due']) : 0.00;
    $image_path = '';

    // Check if a file is uploaded
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] == UPLOAD_ERR_OK) {
        $target_dir = "uploads/";
        $target_file = $target_dir . basename($_FILES['photo']['name']);
        move_uploaded_file($_FILES['photo']['tmp_name'], $target_file);
        $image_path = $target_file; // Store the path to the uploaded file
    }

    // Prepare the SQL statement using prepared statements
    $query = "INSERT INTO customer_info_srg (name, business_name, address, region, contact, contact_2, previous_due, image_path) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($query);
    
    if ($stmt) {
        // Bind parameters
        $stmt->bind_param("ssssssds", $name, $business_name, $address, $region, $contact, $contact_2, $previous_due, $image_path);
        
        // Execute the statement
        if ($stmt->execute()) {
            // Get the generated customer ID
            $customer_id = $stmt->insert_id; // Fetch the last inserted ID

            // Store the customer ID in the session
            $_SESSION['customer_id'] = $customer_id;

            // Prepare a success message
            echo "<script>
                    alert('Customer saved successfully! Customer ID: {$customer_id}');
                    let customerInfo = 'Customer Name: {$name}\\nBusiness Name: {$business_name}\\nAddress: {$address}\\nRegion: {$region}\\nContact: {$contact}\\nAlternative Contact: {$contact_2}\\nPrevious Due: {$previous_due} Tk';
                    alert(customerInfo);
                    window.location.href = 'pos_cart.php'; // Redirect to cart page after showing the info
                  </script>";
            exit();
        } else {
            echo "Error: " . $stmt->error;
        }
        
        // Close the statement
        $stmt->close();
    } else {
        echo "Error: Could not prepare the SQL statement.";
    }

    // Close the database connection
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Walking Customer - Ujjal Flour Mills</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500&display=swap" rel="stylesheet">
    <style>
        /* Global Reset */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Roboto', sans-serif;
        }

        body {
            background-image: url('greet.jpg'); /* Background image */
            background-size: cover;
            background-position: center;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            justify-content: flex-start;
            align-items: center;
            color: #ffffff;
            margin: 0;
            padding-top: 80px; /* Adjust to prevent overlap with fixed header */
        }

        .header {
            width: 100%;
            padding: 15px;
            background-color: rgba(31, 31, 31, 0.9);
            color: white;
            display: flex;
            justify-content: center;
            align-items: center;
            position: fixed; /* Fixed at the top */
            top: 0;
            left: 0;
            z-index: 1000; /* Ensures header is on top of other elements */
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.5);
        }

        .header h1 {
            font-size: 28px;
            text-shadow: 2px 2px 5px rgba(0, 0, 0, 0.5);
        }

        .header .home-icon,
        .header .logout-icon {
            position: absolute;
            background: none;
            border: none;
            color: white;
            cursor: pointer;
            font-size: 24px;
        }

        .header .home-icon {
            left: 20px;
        }

        .header .logout-icon {
            right: 20px;
        }

        /* Glassmorphism effect */
        .container {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            padding: 30px;
            max-width: 600px;
            width: 100%;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.37);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.18);
            margin-top: 30px;
        }

        input[type="text"], input[type="file"], input[type="number"] {
            width: calc(100% - 20px);
            margin-bottom: 10px;
            padding: 10px;
            border: none;
            border-radius: 4px;
            background-color: #3a3a3a;
            color: #ffffff;
        }

        button {
            padding: 10px 20px;
            background-color: #007bff;
            color: white;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            transition: background-color 0.3s ease;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
        }

        button:hover {
            background-color: #0056b3;
            transform: scale(1.05); /* Hover effect with slight scale */
        }
    </style>
</head>
<body>
    <div class="header">
        <button class="home-icon" onclick="location.href='user_dashboard.php?logged_in=true';"><i class="fas fa-home"></i></button>
        <h1>Walking Customer</h1>
        <button class="logout-icon" onclick="location.href='login.php?logged_in=false';"><i class="fas fa-sign-out-alt"></i></button>
    </div>

    <div class="container">
        <form action="pos_walkin.php" method="POST" enctype="multipart/form-data">
            <input type="text" name="name" placeholder="Customer Name" required>
            <input type="text" name="business_name" placeholder="Business Name">
            <input type="text" name="address" placeholder="Address">
            <input type="text" name="region" placeholder="Region">
            <input type="text" name="contact" placeholder="Contact Number" required>
            <input type="text" name="contact_2" placeholder="Alternative Contact">
            <input type="number" name="previous_due" step="0.01" placeholder="Previous Due Amount">
            <input type="file" name="photo" accept="image/*">
            <button type="submit">Next</button>
        </form>
    </div>
</body>
</html>