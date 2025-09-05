<?php
session_start();
include 'db.php'; // Include the database connection

require_once __DIR__ . '/vendor/autoload.php'; // Composer autoload for QR code library

use chillerlan\QRCode\{QRCode, QROptions};

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Fetch the order details from orders_saved_srg
$stmt = $conn->prepare("SELECT * FROM orders_saved_srg WHERE order_id = ?");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$order_items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

if (!$order_items) {
    die("Order not found.");
}

// Assuming all rows share common data like customer_name, address, etc.
$order = $order_items[0];

$customer_id = $order['customer_id'];
$stmt = $conn->prepare("SELECT business_name FROM customer_info_srg WHERE id = ?");
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$customer_info = $stmt->get_result()->fetch_assoc();
$business_name = $customer_info['business_name'] ?? '';
$stmt->close();


// Calculate total payable
$total_payable = $order['total_amount'] + $order['previous_due'] - $order['advance_payment'];

// Generate QR Code link to the delivery queue page
$qr_link = "https://srg.ujjalfm.com/delivery_que.php?order_id=" . $order_id;

// Set up QR code options
$options = new QROptions([
    'version'      => 5, // Lower version for smaller QR code
    'outputType'   => QRCode::OUTPUT_IMAGE_PNG,
    'eccLevel'     => QRCode::ECC_L,
    'scale'        => 3, // Smaller scale for a compact QR code
    'outputBase64' => false
]);

// Generate and save the QR Code with a unique name
$qrCode = new QRCode($options);
$qrCodeImage = $qrCode->render($qr_link);

$qrCodePath = 'tmp/qrcode_' . $order_id . '.png'; // Unique QR code path for each order ID
if (file_put_contents($qrCodePath, $qrCodeImage) === false) {
    die('Error: Failed to write QR code to file.');
}

$conn->close();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Print Receipt - Ujjal Flour Mills</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500&display=swap" rel="stylesheet">
    <style>
        /* General Styles */
        body {
            font-family: 'Roboto', sans-serif;
            font-size: 12px;
            color: #000;
            margin: 0;
            padding: 0;
        }

        .header-container {
            text-align: center;
            margin-bottom: 5px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header-container .home-button,
        .header-container .logout-button {
            padding: 10px 20px;
            background-color: #4caf50;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }

        .header-container .home-button:hover,
        .header-container .logout-button:hover {
            background-color: #45a049;
        }

        .receipt-container {
            width: 300px; /* Each receipt width */
            padding: 10px;
            display: inline-block;
            vertical-align: top;
        }

        .header {
            text-align: center;
            margin-bottom: 5px;
        }

        .header h2 {
            margin: 0;
            font-size: 20px;
            font-weight: bold;
        }

        .header p {
            margin: 0;
            font-size: 12px;
        }

        .separator {
            border-top: 1px dashed #000;
            margin: 5px 0;
        }

        .info-container {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
        }

        .info-column {
            width: 48%;
        }

        .section h3 {
            border-bottom: 1px dashed #000;
            padding-bottom: 5px;
            margin-bottom: 5px;
            text-align: center;
        }

        p {
            margin: 0;
            padding: 2px 0;
            font-size: 12px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }

        th, td {
            border: 1px dashed #000;
            padding: 5px;
            text-align: left;
            font-size: 11px;
        }

        .right-align {
            text-align: right;
        }

        .total-row {
            font-weight: bold;
            text-align: right;
        }

        .print-button {
            margin-top: 20px;
            padding: 10px;
            background-color: #4caf50;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            display: block;
            text-align: center;
        }

        .print-button:hover {
            background-color: #45a049;
        }

        @media print {
            .print-button,
            .header-container {
                display: none;
            }

            body {
                display: flex;
                justify-content: space-between;
                margin: 0;
                padding: 0;
            }

            .receipt-container {
                page-break-inside: avoid;
            }
        }
    </style>
</head>
<body>

    <!-- Header with Home and Logout Buttons -->
    <div class="header-container">
        <button class="home-button" onclick="window.location.href='admin.php'">Home</button>
        <h2>Receipt Preview</h2>
        <button class="logout-button" onclick="window.location.href='login.php'">Logout</button>
    </div>

    <!-- First Copy of the Receipt -->
    <div class="receipt-container">
        <div class="header">
            <h2>উজ্জল ফ্লাওয়ার মিলস্</h2>
            <p>হোসেনপুর, সারঘাট, সিরাজগঞ্জ</p>
            <p>প্রোপাইটর:- মোঃ রফিকুল ইসলাম দুলাল</p>
            <p>মোবাইলঃ ০১৭৯২-৪৫৬৫৭০</p>
            <p>(Office Copy)</p>
        </div>

        <div class="separator"></div>

        <!-- Customer and Order Info -->
        <div class="info-container">
    <div class="info-column">
        <p><strong>Order ID:</strong> <?= htmlspecialchars($order_id) ?></p>
        <p><strong>Mr. <?= htmlspecialchars($order['customer_name']) ?></strong></p>
        <p><strong>Business Name:</strong> <?= htmlspecialchars($business_name) ?></p> <!-- Added business name -->
        <p><strong>Address:</strong> <?= htmlspecialchars($order['customer_address']) ?></p>
        <p>Phone: <?= htmlspecialchars($order['customer_contact']) ?></p>
    </div>
</div>




        <div class="separator"></div>

        <!-- Cart Details -->
        <div class="section">
            <h3>Cart Details</h3>
            <table>
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Qty</th>
                        <th>Price</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $cart_total = 0;
                    foreach ($order_items as $item):
                        $item_total = $item['quantity'] * $item['product_price'];
                        $cart_total += $item_total;
                    ?>
                    <tr>
                        <td><?= htmlspecialchars($item['product_name']) ?></td>
                        <td><?= htmlspecialchars($item['quantity']) ?></td>
                        <td><?= htmlspecialchars(number_format($item['product_price'], 2)) ?> Tk</td>
                        <td class="right-align"><?= htmlspecialchars(number_format($item_total, 2)) ?> Tk</td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr class="total-row">
                        <td colspan="3">Total Cart Amount</td>
                        <td class="right-align"><?= htmlspecialchars(number_format($cart_total, 2)) ?> Tk</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <!-- Payment Summary -->
        <p class="right-align">Discount: <?= htmlspecialchars(number_format($order['discount_amount'], 2)) ?> Tk</p>
        <p class="right-align">Previous Due: <?= htmlspecialchars(number_format($order['previous_due'], 2)) ?> Tk</p>
        <?php if ($order['payment_option'] === 'credit'): ?>
            <p class="right-align">Advance Payment: <?= htmlspecialchars(number_format($order['advance_payment'], 2)) ?> Tk</p>
        <?php endif; ?>
        <div class="separator"></div>
        <p class="right-align"><strong>Total Payable: <?= htmlspecialchars(number_format($total_payable, 2)) ?> Tk</strong></p>

        <!-- Footer with QR Code -->
        <div class="footer" style="margin-top: 20px; text-align: center;">
            <!-- QR Code for Order Summary -->
            <div class="qr-code" style="text-align: center; margin-bottom: 10px;">
                <img src="<?= htmlspecialchars($qrCodePath) ?>" alt="QR Code for Order Summary">
            </div>
            <p class="right-align">--------------------</p>
            <p class="right-align"><strong>Order Submitted by:</strong> <?= htmlspecialchars($order['user']) ?></p>
            <p class="right-align"><strong>Order Date:</strong> <?= date("d.m.Y h:i A", strtotime($order['created_at'])) ?></p>
            <br>
            <p>Thank you for your purchase!</p>
            <p>We hope to see you again!</p>
        
        </div>
    </div>
    <!-- First Copy of the Receipt -->
    <div class="receipt-container">
        <div class="header">
            <h2>উজ্জল ফ্লাওয়ার মিলস্</h2>
            <p>হোসেনপুর, সারঘাট, সিরাজগঞ্জ</p>
            <p>প্রোপাইটর:- মোঃ রফিকুল ইসলাম দুলাল</p>
            <p>মোবাইলঃ ০১৭৯২-৪৫৬৫৭০</p>
            <p>(Delivery Copy)</p>
        </div>

        <div class="separator"></div>

        <!-- Customer and Order Info -->
        <div class="info-container">
            <div class="info-column">
                <p><strong>Order ID:</strong> <?= htmlspecialchars($order_id) ?></p>
                <p><strong>Mr. <?= htmlspecialchars($order['customer_name']) ?></strong></p>
                <p><strong></strong> <?= htmlspecialchars($order['customer_address']) ?></p>
                <p><?= htmlspecialchars($order['customer_contact']) ?></p>
            </div>
        </div>

        <div class="separator"></div>

        <!-- Cart Details -->
        <div class="section">
            <h3>Cart Details</h3>
            <table>
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Qty</th>
                        <th>Price</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $cart_total = 0;
                    foreach ($order_items as $item):
                        $item_total = $item['quantity'] * $item['product_price'];
                        $cart_total += $item_total;
                    ?>
                    <tr>
                        <td><?= htmlspecialchars($item['product_name']) ?></td>
                        <td><?= htmlspecialchars($item['quantity']) ?></td>
                        <td><?= htmlspecialchars(number_format($item['product_price'], 2)) ?> Tk</td>
                        <td class="right-align"><?= htmlspecialchars(number_format($item_total, 2)) ?> Tk</td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr class="total-row">
                        <td colspan="3">Total Cart Amount</td>
                        <td class="right-align"><?= htmlspecialchars(number_format($cart_total, 2)) ?> Tk</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <!-- Payment Summary -->
        <p class="right-align">Discount: <?= htmlspecialchars(number_format($order['discount_amount'], 2)) ?> Tk</p>
        <p class="right-align">Previous Due: <?= htmlspecialchars(number_format($order['previous_due'], 2)) ?> Tk</p>
        <?php if ($order['payment_option'] === 'credit'): ?>
            <p class="right-align">Advance Payment: <?= htmlspecialchars(number_format($order['advance_payment'], 2)) ?> Tk</p>
        <?php endif; ?>
        <div class="separator"></div>
        <p class="right-align"><strong>Total Payable: <?= htmlspecialchars(number_format($total_payable, 2)) ?> Tk</strong></p>

        <!-- Footer with QR Code -->
        <div class="footer" style="margin-top: 20px; text-align: center;">
            <!-- QR Code for Order Summary -->
            <div class="qr-code" style="text-align: center; margin-bottom: 10px;">
                <img src="<?= htmlspecialchars($qrCodePath) ?>" alt="QR Code for Order Summary">
            </div>
            <p class="right-align">--------------------</p>
            <p class="right-align"><strong>Order Submitted by:</strong> <?= htmlspecialchars($order['user']) ?></p>
            <p class="right-align"><strong>Order Date:</strong> <?= date("d.m.Y h:i A", strtotime($order['created_at'])) ?></p>
            <br>
            <p>Thank you for your purchase!</p>
            <p>We hope to see you again!</p>
            
        </div>
    </div>
    <!-- First Copy of the Receipt -->
    <div class="receipt-container">
        <div class="header">
            <h2>উজ্জল ফ্লাওয়ার মিলস্</h2>
            <p>হোসেনপুর, সারঘাট, সিরাজগঞ্জ</p>
            <p>প্রোপাইটর:- মোঃ রফিকুল ইসলাম দুলাল</p>
            <p>মোবাইলঃ ০১৭৯২-৪৫৬৫৭০</p>
            <p>(Customer Copy)</p>
        </div>

        <div class="separator"></div>

        <!-- Customer and Order Info -->
        <div class="info-container">
            <div class="info-column">
                <p><strong>Order ID:</strong> <?= htmlspecialchars($order_id) ?></p>
                <p><strong>Mr. <?= htmlspecialchars($order['customer_name']) ?></strong></p>
                <p><strong></strong> <?= htmlspecialchars($order['customer_address']) ?></p>
                <p><?= htmlspecialchars($order['customer_contact']) ?></p>
            </div>
        </div>

        <div class="separator"></div>

        <!-- Cart Details -->
        <div class="section">
            <h3>Cart Details</h3>
            <table>
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Qty</th>
                        <th>Price</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $cart_total = 0;
                    foreach ($order_items as $item):
                        $item_total = $item['quantity'] * $item['product_price'];
                        $cart_total += $item_total;
                    ?>
                    <tr>
                        <td><?= htmlspecialchars($item['product_name']) ?></td>
                        <td><?= htmlspecialchars($item['quantity']) ?></td>
                        <td><?= htmlspecialchars(number_format($item['product_price'], 2)) ?> Tk</td>
                        <td class="right-align"><?= htmlspecialchars(number_format($item_total, 2)) ?> Tk</td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr class="total-row">
                        <td colspan="3">Total Cart Amount</td>
                        <td class="right-align"><?= htmlspecialchars(number_format($cart_total, 2)) ?> Tk</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <!-- Payment Summary -->
        <p class="right-align">Discount: <?= htmlspecialchars(number_format($order['discount_amount'], 2)) ?> Tk</p>
        <p class="right-align">Previous Due: <?= htmlspecialchars(number_format($order['previous_due'], 2)) ?> Tk</p>
        <?php if ($order['payment_option'] === 'credit'): ?>
            <p class="right-align">Advance Payment: <?= htmlspecialchars(number_format($order['advance_payment'], 2)) ?> Tk</p>
        <?php endif; ?>
        <div class="separator"></div>
        <p class="right-align"><strong>Total Payable: <?= htmlspecialchars(number_format($total_payable, 2)) ?> Tk</strong></p>

        <!-- Footer with QR Code -->
        <div class="footer" style="margin-top: 20px; text-align: center;">
            <!-- QR Code for Order Summary -->
            <div class="qr-code" style="text-align: center; margin-bottom: 10px;">
                <img src="<?= htmlspecialchars($qrCodePath) ?>" alt="QR Code for Order Summary">
            </div>
            <p class="right-align">--------------------</p>
            <p class="right-align"><strong>Order Submitted by:</strong> <?= htmlspecialchars($order['user']) ?></p>
            <p class="right-align"><strong>Order Date:</strong> <?= date("d.m.Y h:i A", strtotime($order['created_at'])) ?></p>
            <br>
            <p>Thank you for your purchase!</p>
            <p>We hope to see you again!</p>
            
        </div>
    </div>

    <!-- Print Button -->
    <button class="print-button" onclick="window.print()">Print Receipts</button>
</body>
</html>