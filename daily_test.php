<?php
// Original data in Bangla
$productName = "কবুতর (৩৭কেজি) "; // Example product name
$quantity = "২"; // Example quantity in Bangla
$unitPrice = "১৫০.০০"; // Example unit price in Bangla
$discountPercentage = "১০"; // Example discount percentage in Bangla

// Function to convert Bangla to English numerals
function convertBanglaToEnglishNumerals($banglaNumber) {
    $searchArray = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];
    $replaceArray = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];

    return str_replace($searchArray, $replaceArray, $banglaNumber);
}

// Function to convert English to Bangla numerals
function convertEnglishToBanglaNumerals($englishNumber) {
    $searchArray = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
    $replaceArray = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];

    return str_replace($searchArray, $replaceArray, $englishNumber);
}

// Convert Bangla numerals to English numerals before calculation
$quantity = convertBanglaToEnglishNumerals($quantity);
$unitPrice = convertBanglaToEnglishNumerals($unitPrice);
$discountPercentage = convertBanglaToEnglishNumerals($discountPercentage);

// Perform calculations
$quantity = (int)$quantity; // Convert to integer
$unitPrice = (float)$unitPrice; // Convert to float
$discountPercentage = (int)$discountPercentage; // Convert to integer

$totalAmount = $quantity * $unitPrice;
$discountAmount = ($totalAmount * $discountPercentage) / 100;
$netPayableAmount = $totalAmount - $discountAmount;

// Convert results back to Bangla for output
$quantity = convertEnglishToBanglaNumerals((string)$quantity);
$unitPrice = convertEnglishToBanglaNumerals(number_format($unitPrice, 2));
$totalAmount = convertEnglishToBanglaNumerals(number_format($totalAmount, 2));
$discountPercentage = convertEnglishToBanglaNumerals((string)$discountPercentage);
$discountAmount = convertEnglishToBanglaNumerals(number_format($discountAmount, 2));
$netPayableAmount = convertEnglishToBanglaNumerals(number_format($netPayableAmount, 2));

$companyName = "উজ্জ্বল ফ্লাওয়ার মিলস"; // Company name header
$address = "১৭, নুরাইবাগ, ডেমরা, ঢাকা"; // Subhead address
$notice = "বিশেষ দ্রষ্টব্যঃ পণ্যের দাম ডেলিভারির দিন ধার্য করা হয়";
$copyTitle = "(অফিস কপি)"; // Example single title

?>

<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>পণ্য বিক্রয় ভাউচার</title>
    <style>
        .voucher-container {
            width: 80%;
            margin: 20px auto;
            padding: 20px;
            border: 1px solid #333;
            border-radius: 10px;
            font-family: Arial, sans-serif;
        }
        .voucher-header-section {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 10px; /* Reduced margin to minimize space */
        }
        .voucher-notice {
            width: 20%;
            font-size: 12px;
            color: #d9534f;
            font-weight: bold;
            padding: 10px;
            border: 1px solid #d9534f;
            text-align: left;
            box-sizing: border-box;
        }
        .voucher-header {
            width: 50%;
            text-align: center;
        }
        .voucher-company-name {
            font-size: 36px;
            margin: 0;
        }
        .voucher-address {
            font-size: 20px;
            margin: 5px 0 0 0;
        }
        .voucher-right-info {
            width: 20%;
            text-align: left;
            font-size: 14px;
            font-weight: bold;
            padding-left: 10px;
        }
        .voucher-title {
            text-align: center;
            font-weight: bold;
            margin: 0; /* Remove margin to minimize space */
            font-size: 20px;
            color: #d9534f;
        }
        .voucher-recipient {
            margin-bottom: 10px;
            font-size: 14px;
            width: 100%; /* Make it match the table width */
        }
        .voucher-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            font-size: 14px;
        }
        .voucher-table th, .voucher-table td {
            border: 1px solid #333;
            padding: 8px;
            text-align: center;
        }
        .voucher-table th {
            background-color: #f5f5f5;
            font-weight: bold;
        }
        .voucher-details {
            line-height: 1.6;
        }
        .voucher-footer {
            text-align: center;
            margin-top: 20px;
            font-size: 14px;
            color: #555;
        }
        .voucher-signatures {
            display: flex;
            justify-content: space-between;
            margin-top: 40px;
        }
        .voucher-signature {
            text-align: center;
            width: 30%;
            font-weight: bold;
        }
    </style>
</head>
<body>

<div class="voucher-container">
    <div class="voucher-header-section">
        <div class="voucher-notice">
            <?php echo $notice; ?>
        </div>
        <div class="voucher-header">
            <p class="voucher-company-name"><?php echo $companyName; ?></p>
            <p class="voucher-address"><?php echo $address; ?></p>
        </div>
        <div class="voucher-right-info">
            <p>ক্রমিক নং ঃ-</p>
            <p>তারিখ ঃ-</p>
        </div>
    </div>

    <div class="voucher-title">
        <?php echo $copyTitle; ?>
    </div>

    <!-- Added recipient information -->
    <div class="voucher-recipient">
        <p><strong>প্রাপকের নাম:</strong> .................................................................................................................................................................................................................................................</p>
        <p><strong>ঠিকানা:</strong> ..........................................................................................................................................................................................................................................................</p>
    </div>

    <!-- Added product details table -->
    <table class="voucher-table">
        <thead>
            <tr>
                <th style="width: 10%;">ক্রমিক</th>
                <th style="width: 50%;">বিবরণ</th>
                <th style="width: 10%;">পরিমাণ</th>
                <th style="width: 10%;">দর</th>
                <th style="width: 10%;">টাকা</th>
                <th style="width: 10%;">পয়সা</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>১</td>
                <td><?php echo $productName; ?></td>
                <td><?php echo $quantity; ?></td>
                <td>৳<?php echo $unitPrice; ?></td>
                <td>৳<?php echo $totalAmount; ?></td>
                <td>০</td>
            </tr>
            <tr>
                <td>২</td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
            </tr>
            <tr>
                <td>৩</td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
            </tr>
            <tr>
                <td>৪</td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
            </tr>
            <tr>
                <td>৫</td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
            </tr>
                <td colspan="4" style="text-align: right;"><strong>মোট:</strong></td>
                <td>৳<?php echo $totalAmount; ?></td>
                <td>০</td>
            </tr>
        </tbody>
    </table>

    <p>কথায়: ....................................................................................................................................................................................................................</p>
    <p>ট্রাক নং: ..............................ড্রাইভারের নাম: ............................................ মোবাইল নং: ......................................................................................</p>
    <p>ভাড়া:...............................</p>
    <br>
    <p><strong>উল্লেখিত মালামাল বুঝিয়া পাইলাম</strong></p>

    <!-- Signature section -->
    <div class="voucher-signatures">
        <div class="voucher-signature">ক্রেতার স্বাক্ষর</div>
        <div class="voucher-signature">ড্রাইভারের স্বাক্ষর</div>
        <div class="voucher-signature">বিক্রেতার স্বাক্ষর</div>
    </div>
</div>

</body>
</html>
