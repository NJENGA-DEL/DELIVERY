<?php
// mpesa_callback.php
include '../config/db.php';

// Safaricom will POST JSON data
$input = file_get_contents('php://input');
$data = json_decode($input, true);

// Log the raw callback for debugging
file_put_contents('mpesa_callback_log.txt', date('Y-m-d H:i:s') . " - " . $input . PHP_EOL, FILE_APPEND);

// Check if the callback contains the STK Push response
if (isset($data['Body']['stkCallback'])) {
    $callback = $data['Body']['stkCallback'];
    $resultCode = $callback['ResultCode'];
    $resultDesc = $callback['ResultDesc'];

    if ($resultCode === 0) {
        // Payment successful
        $metadata = $callback['CallbackMetadata']['Item'];

        // Extract important fields
        $amount = 0;
        $mpesaReceipt = '';
        $phone = '';
        $orderRef = '';

        foreach ($metadata as $item) {
            if ($item['Name'] === 'Amount') $amount = $item['Value'];
            if ($item['Name'] === 'MpesaReceiptNumber') $mpesaReceipt = $item['Value'];
            if ($item['Name'] === 'PhoneNumber') $phone = $item['Value'];
        }

        // Get AccountReference from original transaction description (order ID)
        if (isset($callback['CheckoutRequestID'])) {
            $checkoutID = $callback['CheckoutRequestID'];
        }
        // Some apps store AccountReference elsewhere; in our payload we used "Order123"
        if (isset($callback['MerchantRequestID'])) {
            $orderRef = $callback['MerchantRequestID']; // optional if needed
        }

        // Extract order ID from the AccountReference in TransactionDesc or OrderRef
        $transactionDesc = $callback['TransactionDesc'] ?? '';
        preg_match('/Order(\d+)/', $transactionDesc, $matches);
        $order_id = $matches[1] ?? null;

        if ($order_id) {
            try {
                // Start transaction
                $conn->beginTransaction();

                // Update orders table
                $stmt = $conn->prepare("UPDATE orders SET payment_status='paid' WHERE id=?");
                $stmt->execute([$order_id]);

                // Insert into customer_transaction table
                $stmt = $conn->prepare("
                    INSERT INTO customer_transaction (customer_id, order_id, type, amount, description, created_at)
                    SELECT customer_id, id, 'debit', ?, 'Paid via M-Pesa (Receipt: $mpesaReceipt)', NOW()
                    FROM orders
                    WHERE id=?
                ");
                $stmt->execute([$amount, $order_id]);

                $conn->commit();
            } catch (Exception $e) {
                $conn->rollBack();
                file_put_contents('mpesa_callback_error_log.txt', $e->getMessage() . PHP_EOL, FILE_APPEND);
            }
        }
    } else {
        // Payment failed or cancelled
        file_put_contents('mpesa_callback_failed.txt', date('Y-m-d H:i:s') . " - $resultCode : $resultDesc" . PHP_EOL, FILE_APPEND);
    }
}

// Respond to Safaricom (important!)
header('Content-Type: application/json');
echo json_encode([
    'ResultCode' => 0,
    'ResultDesc' => 'Received successfully'
]);