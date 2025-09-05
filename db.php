<?php
$servername = "localhost"; // or the actual server name
$username = "ujjalfmc_erp2"; // your database username
$password = "ziead0987#"; // your database password
$dbname = "ujjalfmc_erp2"; // your database name

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
