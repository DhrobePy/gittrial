<?php
session_start();
date_default_timezone_set('Asia/Dhaka'); 
include 'db.php'; // Include the database connection

require_once __DIR__ . '/vendor/autoload.php'; // Composer autoload for QR code library

use chillerlan\QRCode\{QRCode, QROptions};

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Get the order ID from the URL or session
$order_id = $_GET['order_id'] ?? null;

if (!$order_id) {
    die("Order ID is missing.");
}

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
            font-size: 14px;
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
        .header-container .logout-button,
        .header-container .download-button {
            padding: 10px 20px;
            background-color: #4caf50;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }

        .header-container .home-button:hover,
        .header-container .logout-button:hover,
        .header-container .download-button:hover {
            background-color: #45a049;
        }

        .receipt-container {
            width: 58mm; /* Adjusted to fit within 58mm */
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
            font-size: 14px;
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
            padding: 4px 5px;
            font-size: 10px;
            border: 1px dashed #000;
            text-align: left;
        }

        .right-align {
            text-align: right;
        }

        .total-row {
            font-weight: bold;
            text-align: right;
        }

        .print-button, .download-button {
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

        .print-button:hover, .download-button:hover {
            background-color: #45a049;
        }

        @media print {
            .print-button,
            .download-button,
            .header-container {
                display: none;
            }

            body {
                width: 58mm; /* Restrict width to 58mm when printing */
                max-width: 58mm;
                padding: 0;
                margin: 0;
            }

            .receipt-container {
                width: 58mm; /* Ensure receipt fits within 58mm */
                max-width: 58mm;
                padding: 5px;
                page-break-inside: avoid;
            }

            .header h2 {
                font-size: 18px; /* Slightly reduce font size to fit */
            }

            .header p, p, th, td {
                font-size: 13px; /* Adjust font size for better fit */
            }
        }
    </style>
</head>
<body>

    <div class="header-container">
        <button class="home-button" onclick="window.location.href='admin.php'">Home</button>
        <h2>Receipt Preview</h2>
        <button class="logout-button" onclick="window.location.href='login.php'">Logout</button>
    </div>

    <div class="receipt-container" id="receipt-1">
        <div class="header">
            <h2>উজ্জল ফ্লাওয়ার মিলস্</h2>
            <p>হোসেনপুর, সারঘাট, সিরাজগঞ্জ<p>
            <p>প্রোপাইটর:- মোঃ রফিকুল ইসলাম দুলাল</p>
            <p>মোবাইলঃ ০১৭৯২-৪৫৬৫৭০</p>
            <p>(Office Copy)</p>
        </div>

        <div class="separator"></div>

        <div class="info-container">
            <div class="info-column">
            <p><strong>Order ID:</strong> <?= htmlspecialchars($order_id) ?></p>
            <p>Mr. <?= htmlspecialchars($order['customer_name']) ?></p>
            <p><?= htmlspecialchars($order['customer_address']) ?></p>
            <p><?= htmlspecialchars($order['customer_contact']) ?></p>
            </div>
        </div>

        <div class="separator"></div>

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

        <p class="right-align">Discount: <?= htmlspecialchars(number_format($order['discount_amount'], 2)) ?> Tk</p>
        <p class="right-align">Previous Due: <?= htmlspecialchars(number_format($order['previous_due'], 2)) ?> Tk</p>
        <?php if ($order['payment_option'] === 'credit'): ?>
            <p class="right-align">Advance Payment: <?= htmlspecialchars(number_format($order['advance_payment'], 2)) ?> Tk</p>
        <?php endif; ?>
        <div class="separator"></div>
        <p class="right-align"><strong>Total Payable: <?= htmlspecialchars(number_format($total_payable, 2)) ?> Tk</strong></p>

        <div class="footer" style="margin-top: 20px; text-align: center;">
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

    <div class="receipt-container" id="receipt-2">
        <div class="header">
            <h2>উজ্জল ফ্লাওয়ার মিলস্</h2>
            <p>হোসেনপুর, সারঘাট, সিরাজগঞ্জ<p>
            <p>প্রোপাইটর:- মোঃ রফিকুল ইসলাম দুলাল</p>
            <p>মোবাইলঃ ০১৭৯২-৪৫৬৫৭০</p>
            <p>(Delivery Copy)</p>
        </div>

        <div class="separator"></div>

        <div class="info-container">
            <div class="info-column">
                <p><strong>Order ID:</strong> <?= htmlspecialchars($order_id) ?></p>
                <p>Mr. <?= htmlspecialchars($order['customer_name']) ?></p>
                <p><?= htmlspecialchars($order['customer_address']) ?></p>
                <p><?= htmlspecialchars($order['customer_contact']) ?></p>
            </div>
        </div>

        <div class="separator"></div>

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

        <p class="right-align">Discount: <?= htmlspecialchars(number_format($order['discount_amount'], 2)) ?> Tk</p>
        <p class="right-align">Previous Due: <?= htmlspecialchars(number_format($order['previous_due'], 2)) ?> Tk</p>
        <?php if ($order['payment_option'] === 'credit'): ?>
            <p class="right-align">Advance Payment: <?= htmlspecialchars(number_format($order['advance_payment'], 2)) ?> Tk</p>
        <?php endif; ?>
        <div class="separator"></div>
        <p class="right-align"><strong>Total Payable: <?= htmlspecialchars(number_format($total_payable, 2)) ?> Tk</strong></p>

        <div class="footer" style="margin-top: 20px; text-align: center;">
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

    <div class="receipt-container" id="receipt-3">
        <div class="header">
            <h2>উজ্জল ফ্লাওয়ার মিলস্</h2>
            <p>হোসেনপুর, সারঘাট, সিরাজগঞ্জ<p>
            <p>প্রোপাইটর:- মোঃ রফিকুল ইসলাম দুলাল</p>
            <p>মোবাইলঃ ০১৭৯২-৪৫৬৫৭০</p>
            <p>(Customer Copy)</p>
        </div>

        <div class="separator"></div>

        <div class="info-container">
            <div class="info-column">
                <p><strong>Order ID:</strong> <?= htmlspecialchars($order_id) ?></p>
                <p><strong>Mr. <?= htmlspecialchars($order['customer_name']) ?></strong></p>
                <p><strong></strong> <?= htmlspecialchars($order['customer_address']) ?></p>
                <p><?= htmlspecialchars($order['customer_contact']) ?></p>
            </div>
        </div>

        <div class="separator"></div>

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

        <p class="right-align">Discount: <?= htmlspecialchars(number_format($order['discount_amount'], 2)) ?> Tk</p>
        <p class="right-align">Previous Due: <?= htmlspecialchars(number_format($order['previous_due'], 2)) ?> Tk</p>
        <?php if ($order['payment_option'] === 'credit'): ?>
            <p class="right-align">Advance Payment: <?= htmlspecialchars(number_format($order['advance_payment'], 2)) ?> Tk</p>
        <?php endif; ?>
        <div class="separator"></div>
        <p class="right-align"><strong>Total Payable: <?= htmlspecialchars(number_format($total_payable, 2)) ?> Tk</strong></p>

        <div class="footer" style="margin-top: 20px; text-align: center;">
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

    <button class="print-button" onclick="window.print()">Print Receipts</button>
    <button class="download-button" onclick="downloadReceiptAsImage()">Download as JPEG</button>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <script>
    function downloadReceiptAsImage() {
        const receiptContainers = document.querySelectorAll('.receipt-container');
        const promises = [];

        // Generate a canvas for each receipt container and store the promises
        receiptContainers.forEach(container => {
            promises.push(
                html2canvas(container, {
                    scale: 3,
                    useCORS: true,
                    allowTaint: true,
                    logging: true
                }).then(canvas => {
                    return new Promise((resolve) => {
                        const img = new Image();
                        img.onload = () => resolve(img);
                        img.src = canvas.toDataURL('image/jpeg', 0.9);
                    });
                })
            );
        });

        // Wait for all promises to resolve, then combine and download the images
        Promise.all(promises).then(images => {
            if (images.length === 0) {
                return;
            }

            const combinedCanvas = document.createElement('canvas');
            let totalHeight = 0;
            let maxWidth = 0;
            
            // Calculate total height and max width
            images.forEach(img => {
                totalHeight += img.height;
                if (img.width > maxWidth) {
                    maxWidth = img.width;
                }
            });

            combinedCanvas.width = maxWidth;
            combinedCanvas.height = totalHeight;
            const ctx = combinedCanvas.getContext('2d');
            
            let currentY = 0;
            images.forEach(img => {
                ctx.drawImage(img, 0, currentY);
                currentY += img.height;
            });

            // Trigger download
            const link = document.createElement('a');
            link.download = 'order_receipt_<?= htmlspecialchars($order_id) ?>.jpeg';
            link.href = combinedCanvas.toDataURL('image/jpeg', 0.9);
            link.click();
        });
    }
</script>
</body>
</html>