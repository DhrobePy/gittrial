<?php
use chillerlan\QRCode\{QRCode, QROptions};

require_once __DIR__ . '/vendor/autoload.php';

// The text to be encoded in the QR code
$data = 'Hello';

// Set up QR code options
$options = new QROptions([
    'version'      => 5, // Adjust as needed for size
    'outputType'   => QRCode::OUTPUT_IMAGE_PNG, // Output as PNG
    'eccLevel'     => QRCode::ECC_L, // Error correction level Low
    'scale'        => 5, // Scale of the QR code
    'outputBase64' => false // Output raw image instead of base64 encoded
]);

// Create and render the QR code
$qrcode = (new QRCode($options))->render($data);

// Save the QR code to a file
$filePath = __DIR__ . '/tmp/hello_qrcode.png';
if (file_put_contents($filePath, $qrcode) === false) {
    die('Error: Failed to write QR code to file.');
}

// Display the QR code on the page using an <img> tag
printf('<p>QR Code generated successfully:</p>');
printf('<img src="tmp/hello_qrcode.png" alt="QR Code for Hello" />');


?>
