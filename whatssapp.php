<?php
session_start();
require_once '../vendor/autoload.php'; // Adjust the path as necessary to reach your project's root

use Twilio\Rest\Client;

// Your Account SID and Auth Token from twilio.com/console
$sid = 'ACc7ad429fcaff6c247981049049d7eccc';
$token = '48e77dc199630dc39e708e2555961692';
$client = new Client($sid, $token);

$messageStatus = "";
$hasError = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $to = '+8801912071977'; // Change if necessary
    $message = "Order of 15 bag of Ruti Moyda (74kg) grade-1 has been placed by pritom ghosh!";

    try {
        $from = '+19093455922'; // Twilio Sandbox number for WhatsApp
        $client->messages->create(
            $to,
            [
                'from' => $from,
                'body' => $message
            ]
        );
        $messageStatus = "WhatsApp message sent successfully!";
    } catch (Exception $e) {
        $messageStatus = "Failed to send WhatsApp message: " . $e->getMessage();
        $hasError = true;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Send WhatsApp Message</title>
</head>
<body>
    <h1>Send Test WhatsApp Message</h1>
    <form action="" method="post">
        <button type="submit">Send Message</button>
    </form>

    <?php if ($messageStatus): ?>
        <p style="<?= $hasError ? 'color: red;' : 'color: green;' ?>"><?= htmlspecialchars($messageStatus) ?></p>
    <?php endif; ?>
</body>
</html>