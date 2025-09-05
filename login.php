<?php
session_start();
include 'db.php'; // Include the database connection

// Enable error reporting for debugging
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Check if the user is already logged in
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    header("Location: user_dashboard.php");
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize and trim input values
    $username_or_phone = trim($_POST['username_or_phone']);
    $password = trim($_POST['password']);

    // Prepare the SQL query to check the user's credentials
    $stmt = $conn->prepare("SELECT * FROM user WHERE (username = ? OR contact = ?) AND password = ?");

    // Check if the prepare() failed
    if (!$stmt) {
        die("MySQL error: " . $conn->error); // Display the MySQL error message
    }

    // Bind parameters to the prepared statement
    $stmt->bind_param("sss", $username_or_phone, $username_or_phone, $password);
    $stmt->execute();
    $result = $stmt->get_result();

    // Check if the user exists
    if ($result->num_rows === 1) {
        // Fetch user data
        $user = $result->fetch_assoc();

        // Store user data in session
        $_SESSION['logged_in'] = true;
        $_SESSION['user'] = $user; // Store all user details in session
        $_SESSION['username'] = $user['username']; // Store the username separately for easier access

        // Redirect based on user role
        if ($user['username'] === 'ziead') {
            header("Location: admin.php");
        } else {
            header("Location: user_dashboard.php");
        }
        exit(); // Ensure script stops after redirection
    } else {
        $error_message = "Invalid username/phone or password.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Ujjal Flour Mills</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500&display=swap" rel="stylesheet">
    <style>
        body {
            background-image: url('greet.jpg'); /* Background image */
            background-size: cover;
            background-position: center;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            margin: 0;
            font-family: 'Roboto', sans-serif;
        }

        .login-container {
            background: rgba(255, 255, 255, 0.3); /* Glassmorphed effect */
            border: 1px solid rgba(255, 255, 255, 0.7);
            border-radius: 15px;
            padding: 30px;
            max-width: 400px;
            width: 100%;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            backdrop-filter: blur(10px);
            text-align: center;
        }

        .login-container h2 {
            margin-bottom: 20px;
        }

        .login-container input {
            width: 100%;
            padding: 10px;
            margin: 10px 0;
            border-radius: 5px;
            border: 1px solid #ddd;
            box-sizing: border-box;
        }

        .login-container button {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            background-color: #007bff;
            color: white;
            transition: background-color 0.3s ease;
        }

        .login-container button:hover {
            background-color: #0056b3;
        }

        .error-message {
            color: red;
            margin-top: 10px;
        }
    </style>
</head>
<body>

<div class="login-container">
    <h2>Login</h2>
    <?php if (isset($error_message)): ?>
        <p class="error-message"><?php echo htmlspecialchars($error_message); ?></p>
    <?php endif; ?>
    <form method="POST" action="">
        <input type="text" name="username_or_phone" placeholder="Username or Phone" required>
        <input type="password" name="password" placeholder="Password" required>
        <button type="submit">Login</button>
    </form>
</div>

</body>
</html>
