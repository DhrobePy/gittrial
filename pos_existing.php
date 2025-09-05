<?php
session_start();
include 'db.php'; // Include your database connection settings

if (isset($_GET['search'])) {
    $search = $_GET['search'];

    // Fetch customers based on search query
    $query = "SELECT id, name, business_name, address, region, contact, contact_2 FROM customer_info_srg WHERE 
              name LIKE ? OR 
              business_name LIKE ? OR 
              address LIKE ? OR 
              region LIKE ? OR 
              contact LIKE ? OR 
              contact_2 LIKE ?";
    $stmt = $conn->prepare($query);
    $like_search = "%$search%";
    $stmt->bind_param("ssssss", $like_search, $like_search, $like_search, $like_search, $like_search, $like_search);
    $stmt->execute();
    $result = $stmt->get_result();

    $customers = [];
    while ($row = $result->fetch_assoc()) {
        $customers[] = $row;
    }

    // Return the data as JSON and stop further execution
    header('Content-Type: application/json');
    echo json_encode($customers);
    exit; // Stop further processing
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Select Existing Customer</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
            margin: 0;
            padding: 20px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        header {
            width: 100%;
            background-color: #333;
            color: #fff;
            padding: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        header button {
            background-color: #fff;
            color: #333;
            border: none;
            padding: 10px 15px;
            cursor: pointer;
            border-radius: 5px;
            font-size: 14px;
        }

        header button:hover {
            background-color: #ddd;
        }

        #customer-selection {
            width: 100%;
            max-width: 600px;
            margin-bottom: 20px;
        }

        #customer-search {
            width: 100%;
            padding: 10px;
            font-size: 16px;
            border: 1px solid #ddd;
            border-radius: 4px;
            margin-bottom: 10px;
        }

        #customer-list {
            list-style: none;
            padding: 0;
            width: 100%;
            border: 1px solid #ddd;
            border-radius: 4px;
            background-color: #fff;
            max-height: 300px;
            overflow-y: auto;
        }

        #customer-list li {
            padding: 10px;
            border-bottom: 1px solid #eee;
            cursor: pointer;
        }

        #customer-list li:hover {
            background-color: #f0f0f0;
        }
    </style>
</head>
<body>
    <!-- Header with Navigation Buttons -->
    <header>
        <button onclick="window.location.href='user_dashboard.php'">Home</button>
        <button onclick="window.location.href='?action=logout'">Logout</button>
        <button onclick="window.location.href='pos.php'">Back to POS</button>
    </header>

    <!-- Customer Search -->
    <div id="customer-selection">
        <input type="text" id="customer-search" placeholder="Search by name, contact, region, business name, or address" />
        <ul id="customer-list"></ul>
    </div>

    <script>
    // Function to dynamically search customers
    document.getElementById('customer-search').addEventListener('input', function() {
        let searchQuery = this.value;

        fetch(`pos_existing.php?search=${encodeURIComponent(searchQuery)}`)
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(customers => {
                let customerList = document.getElementById('customer-list');
                customerList.innerHTML = ''; // Clear previous results

                customers.forEach(customer => {
                    let listItem = document.createElement('li');
                    listItem.textContent = `${customer.name} (${customer.business_name}) - ${customer.contact} - ${customer.region}`;
                    listItem.addEventListener('click', function() {
                        selectCustomer(customer);
                    });
                    customerList.appendChild(listItem);
                });
            })
            .catch(error => console.error('Error fetching customers:', error));
    });

    function selectCustomer(customer) {
    try {
        if (!customer || !customer.id || !customer.name) {
            throw new Error('Invalid customer data');
        }
        sessionStorage.setItem('selectedCustomer', JSON.stringify(customer));
        console.log('Selected Customer:', customer.name); // Use console.log for debugging purposes
        window.location.href = `pos_cart.php?customer_id=${encodeURIComponent(customer.id)}`;
    } catch (error) {
        console.error('Error selecting customer:', error);
        alert('Failed to select customer. Please try again.');
    }
}


    </script>
</body>
</html>