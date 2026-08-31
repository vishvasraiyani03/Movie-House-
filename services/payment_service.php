<?php
class PaymentService {
    private $conn;

    public function __construct($db_connection) {
        $this->conn = $db_connection;
    }

    /**
     * Simulates creating an order with the payment gateway
     */
    public function createPayment($user_id, $plan_id, $amount, $payment_method) {
        // Generate a mock gateway order ID and our internal payment ID
        $payment_id = "PAY_" . uniqid() . bin2hex(random_bytes(4));
        $gateway_order_id = "ORDER_" . uniqid();
        
        $status = 'payment_initiated';

        // Insert into database
        $stmt = $this->conn->prepare("INSERT INTO payment_transactions 
            (payment_id, user_id, plan_id, gateway, gateway_order_id, amount, payment_method, status) 
            VALUES (?, ?, ?, 'mock_gateway', ?, ?, ?, ?)");
        
        $stmt->bind_param("siissss", $payment_id, $user_id, $plan_id, $gateway_order_id, $amount, $payment_method, $status);
        
        if ($stmt->execute()) {
            return [
                'success' => true,
                'payment_id' => $payment_id,
                'gateway_order_id' => $gateway_order_id,
                'status' => $status
            ];
        } else {
            return [
                'success' => false,
                'message' => 'Database error: ' . $stmt->error
            ];
        }
    }

    /**
     * Simulates server-side verification of the payment
     */
    public function verifyPayment($payment_id) {
        // Fetch the transaction
        $stmt = $this->conn->prepare("SELECT * FROM payment_transactions WHERE payment_id = ? FOR UPDATE");
        $stmt->bind_param("s", $payment_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            return ['success' => false, 'message' => 'Payment not found'];
        }
        
        $transaction = $result->fetch_assoc();
        
        if ($transaction['status'] === 'payment_success') {
            return ['success' => true, 'message' => 'Payment was already verified successfully'];
        }

        // Mock verification logic: in a real gateway, we would call the gateway API to check status
        // Here, we just simulate a successful verification
        $gateway_payment_id = "GW_TXN_" . bin2hex(random_bytes(8));
        
        // Update status to success
        $update_stmt = $this->conn->prepare("UPDATE payment_transactions 
            SET status = 'payment_success', gateway_payment_id = ? 
            WHERE payment_id = ?");
        $update_stmt->bind_param("ss", $gateway_payment_id, $payment_id);
        
        if ($update_stmt->execute()) {
            return [
                'success' => true, 
                'transaction' => $transaction,
                'message' => 'Payment verified successfully'
            ];
        }
        
        return ['success' => false, 'message' => 'Failed to update transaction status'];
    }

    /**
     * Optional webhook handler simulation
     */
    public function handleWebhook($payload) {
        // In a real scenario, validate signature here
        $payment_id = $payload['payment_id'] ?? null;
        $event = $payload['event'] ?? null;
        
        if (!$payment_id || !$event) {
            return false;
        }

        if ($event === 'payment.success') {
            return $this->verifyPayment($payment_id);
        } else if ($event === 'payment.failed') {
            $stmt = $this->conn->prepare("UPDATE payment_transactions SET status = 'payment_failed' WHERE payment_id = ? AND status != 'payment_success'");
            $stmt->bind_param("s", $payment_id);
            return $stmt->execute();
        }
        
        return true;
    }
}
?>
