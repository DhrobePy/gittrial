<?php
session_start();
include 'db.php'; // Include the database connection

require '/home/ujjalfmc/public_html/vendor/autoload.php'; // Include Composer's autoloader

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Manually include TCPDF if it's not properly autoloading
if (!class_exists('TCPDF')) {
    require_once '/home/ujjalfmc/public_html/vendor/tecnickcom/tcpdf/tcpdf.php';
}

// Fetch orders for the selected date
$selected_date = date('Y-m-d');
if (isset($_GET['date'])) {
    $selected_date = $_GET['date'];
}

$query = "
    SELECT 
        os.order_id, os.order_date, os.payment_option, os.advance_payment, os.total_amount, 
        os.customer_name, os.previous_due, os.customer_contact, 
        os.product_name, os.quantity, os.product_price, os.cost, 
        os.discount_type, os.discount_amount
    FROM orders_saved_srg os
    WHERE DATE(os.order_date) = ?
    ORDER BY os.order_date ASC
";

$stmt = $conn->prepare($query);
if ($stmt === false) {
    die("Error preparing query: " . $conn->error);
}

$stmt->bind_param("s", $selected_date);
$stmt->execute();
$result = $stmt->get_result();

// Create a new PDF
try {
    $pdf = new TCPDF();
    $pdf->SetCreator(PDF_CREATOR);
    $pdf->SetAuthor('Ujjal Flour Mills');
    $pdf->SetTitle('Daily Sales Report - ' . $selected_date);
    $pdf->SetHeaderData('', 0, 'Daily Sales Report', "Date: " . date('d-m-Y'));

    // Register and set the Bangla font
    $fontname = TCPDF_FONTS::addTTFfont('/home/ujjalfmc/public_html/vendor/tecnickcom/tcpdf/fonts/NotoSansBengali-VariableFont_wdth,wght.ttf', 'TrueTypeUnicode', '', 96);
    $pdf->setHeaderFont([$fontname, '', 10]);
    $pdf->setFooterFont([$fontname, '', 8]);
    $pdf->SetFont($fontname, '', 8); // Make the fonts smaller

    // Set margins, page settings
    $pdf->SetMargins(10, 15, 10); // Reduce margins for more content space
    $pdf->SetHeaderMargin(5);
    $pdf->SetFooterMargin(10);
    $pdf->SetAutoPageBreak(TRUE, 10);

    $pdf->AddPage('L');

    // Define a CSS-like style for the table
    $table_style = '
        <style>
            table {
                border-collapse: collapse;
                width: 100%;
                font-size: 8px; /* Set a smaller font size */
            }
            th, td {
                border: 0.5px solid #ddd; /* Thinner border */
                padding: 4px; /* Smaller padding for compactness */
                text-align: center;
            }
            th {
                background-color: #4CAF50;
                color: white;
                font-weight: bold;
                padding: 5px; /* Slightly more padding for headers */
            }
            tr:nth-child(even) {
                background-color: #f2f2f2;
            }
            tr:hover {
                background-color: #ddd;
            }
            .total-row {
                background-color: #f9f9f9;
                font-weight: bold;
            }
        </style>
    ';

    // Add table headers and content to the PDF
    $html = '
        <h1 style="text-align:center; color: #4CAF50; font-size: 14px;">Daily Sales Report</h1>
        <h3 style="text-align:center; color: #333; font-size: 10px;">' . date('l, d F Y') . '</h3>
        ' . $table_style . '
        <table>
            <thead>
                <tr>
                    <th>Order ID</th>
                    <th>Customer Name</th>
                    <th>Product Name</th>
                    <th>Quantity</th>
                    <th>Unit Price (Tk)</th>
                    <th>Total Price (Tk)</th>
                    <th>Costing Price (Tk)</th>
                    <th>Total Cost (Tk)</th>
                    <th>Discount (Tk)</th>
                    <th>Previous Due (Tk)</th>
                    <th>Total Paid/Due (Tk)</th>
                    <th>Profit (Tk)</th>
                </tr>
            </thead>
            <tbody>
    ';

    $grand_total_price = 0;
    $grand_total_discount = 0;
    $grand_total_cost = 0;
    $grand_total_profit = 0;
    $grand_total_due_or_paid = 0;

    $orders = [];
    while ($row = $result->fetch_assoc()) {
        $orders[$row['order_id']]['details'] = [
            'order_id' => $row['order_id'],
            'customer_name' => $row['customer_name'],
            'previous_due' => $row['previous_due'],
            'payment_option' => $row['payment_option'],
            'advance_payment' => $row['advance_payment'],
            'total_amount' => $row['total_amount'],
            'discount_type' => $row['discount_type'],
            'discount_amount' => $row['discount_amount'],
        ];
        $orders[$row['order_id']]['items'][] = $row;
    }

    foreach ($orders as $order_id => $order) {
        $total_price = 0;
        $total_discount = $order['details']['discount_amount'];
        $total_cost = 0;
        $previous_due = $order['details']['previous_due'];
        $total_due_or_paid = 0;
        $profit = 0;

        foreach ($order['items'] as $item) {
            $item_total_price = $item['quantity'] * $item['product_price'];
            $item_total_cost = $item['quantity'] * $item['cost'];
            $total_price += $item_total_price;
            $total_cost += $item_total_cost;

            $html .= '
                <tr>
                    <td>' . htmlspecialchars($order_id) . '</td>
                    <td>' . htmlspecialchars($order['details']['customer_name']) . '</td>
                    <td>' . htmlspecialchars($item['product_name']) . '</td>
                    <td>' . htmlspecialchars($item['quantity']) . '</td>
                    <td>' . number_format($item['product_price'], 2) . ' Tk</td>
                    <td>' . number_format($item_total_price, 2) . ' Tk</td>
                    <td>' . number_format($item['cost'], 2) . ' Tk</td>
                    <td>' . number_format($item_total_cost, 2) . ' Tk</td>
                    <td>' . ($item === $order['items'][0] ? number_format($total_discount, 2) . ' Tk' : '') . '</td>
                    <td>' . ($item === $order['items'][0] ? number_format($previous_due, 2) . ' Tk' : '') . '</td>
                    <td>' . ($item === $order['items'][0] ? number_format($total_due_or_paid, 2) . ' Tk' : '') . '</td>
                    <td>' . number_format($profit, 2) . ' Tk</td>
                </tr>
            ';
        }

        if ($order['details']['payment_option'] === 'cash') {
            $total_due_or_paid = $total_price - $total_discount - $previous_due;
        } else {
            $total_due_or_paid = $total_price - $total_discount + $previous_due - $order['details']['advance_payment'];
        }

        $profit = $total_price - $total_cost - $total_discount;

        $html .= '
            <tr class="total-row">
                <td colspan="5">Subtotal</td>
                <td>' . number_format($total_price, 2) . ' Tk</td>
                <td></td>
                <td>' . number_format($total_cost, 2) . ' Tk</td>
                <td>' . number_format($total_discount, 2) . ' Tk</td>
                <td>' . number_format($previous_due, 2) . ' Tk</td>
                <td>' . number_format($total_due_or_paid, 2) . ' Tk</td>
                <td>' . number_format($profit, 2) . ' Tk</td>
            </tr>
        ';

        $grand_total_price += $total_price;
        $grand_total_discount += $total_discount;
        $grand_total_cost += $total_cost;
        $grand_total_profit += $profit;
        $grand_total_due_or_paid += $total_due_or_paid;
    }

    // Add grand totals row
    $html .= '
            </tbody>
            <tfoot>
                <tr class="total-row">
                    <td colspan="5">Grand Totals</td>
                    <td>' . number_format($grand_total_price, 2) . ' Tk</td>
                    <td></td>
                    <td>' . number_format($grand_total_cost, 2) . ' Tk</td>
                    <td>' . number_format($grand_total_discount, 2) . ' Tk</td>
                    <td></td>
                    <td>' . number_format($grand_total_due_or_paid, 2) . ' Tk</td>
                    <td>' . number_format($grand_total_profit, 2) . ' Tk</td>
                </tr>
            </tfoot>
        </table>
    ';

    // Write the HTML content to the PDF
    $pdf->writeHTML($html, true, false, true, false, '');

    // Save the PDF file
    $pdfFilePath = __DIR__ . '/daily_sales_report_' . $selected_date . '.pdf';
    $pdf->Output($pdfFilePath, 'F');
    echo "PDF generated successfully at: $pdfFilePath<br>";

    // Send Email with PDF attachment using cPanel SMTP settings
    $mail = new PHPMailer(true);
    try {
        $mail->SMTPDebug = 2; // Enable verbose debug output
        $mail->isSMTP();
        $mail->Host = 'mail.ujjalfm.com'; // Set the SMTP server to send through
        $mail->SMTPAuth = true;
        $mail->Username = 'srg@ujjalfm.com'; // SMTP username (your email address)
        $mail->Password = 'ziead0987#'; // SMTP password (use the email account password)
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS; // Enable SSL encryption
        $mail->Port = 465; // TCP port to connect to

        // Email settings
        $mail->setFrom('srg@ujjalfm.com', 'Sales Reports');

        // Add multiple recipients
        $recipients = [
            'dhrobedb@gmail.com',
            'azmainhossain@gmail.com',
        ];
        foreach ($recipients as $recipient) {
            $mail->addAddress($recipient);
        }

        // Attach the generated PDF
        $mail->addAttachment($pdfFilePath); // Attach the PDF report

        // Email content
        $mail->isHTML(true);
        $mail->Subject = 'Daily Sales Report - ' . date("d-m-Y");
        $mail->Body = '<p>Please find attached the daily sales report for ' . date("d-m-Y") . '.</p>';

        // Send the email
        if ($mail->send()) {
            echo 'Daily sales report has been sent successfully to multiple recipients.<br>';
        } else {
            echo 'Failed to send report. Error: ' . $mail->ErrorInfo . '<br>';
        }

        // Delete the generated PDF file after sending
        if (file_exists($pdfFilePath)) {
            unlink($pdfFilePath);
            echo "PDF file deleted after sending.<br>";
        }
    } catch (Exception $e) {
        echo "Report could not be sent. Mailer Error: {$mail->ErrorInfo}<br>";
    }

} catch (Exception $e) {
    die("Error generating PDF: " . $e->getMessage());
}

$stmt->close();
$conn->close();
?>
