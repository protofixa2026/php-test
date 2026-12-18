<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include 'db.php';
include 'functions.php';

if($_SERVER['REQUEST_METHOD'] != 'POST') {
    header("Location: trades.php?error=Invalid request");
    exit();
}

$trade_id = intval($_POST['trade_id'] ?? 0);
$party_id = intval($_POST['party_id'] ?? 0);
$payment_type = $_POST['payment_type'] ?? '';
$amount = floatval($_POST['amount'] ?? 0);
$currency = $_POST['currency'] ?? 'INR';
$payment_mode = $_POST['payment_mode'] ?? 'easypay';
$transaction_date = $_POST['transaction_date'] ?? date('Y-m-d');
$notes = $_POST['notes'] ?? '';

if($trade_id <= 0 || $party_id <= 0 || $amount <= 0 || empty($payment_type)) {
    header("Location: add_payment.php?trade_id=$trade_id&error=All fields are required");
    exit();
}

try {
    $pdo->beginTransaction();
    
    // Get trade details
    $stmt = $pdo->prepare("SELECT * FROM trades WHERE id = ?");
    $stmt->execute([$trade_id]);
    $trade = $stmt->fetch();
    
    if(!$trade) {
        throw new Exception("Trade not found");
    }
    
    // ============================================
    // CHECK IF PAYMENT ALREADY EXISTS (Prevent duplicate)
    // ============================================
    $stmt = $pdo->prepare("
        SELECT id FROM trade_payments 
        WHERE trade_id = ? AND party_id = ? 
        AND payment_type = ? AND ABS(amount - ?) < 0.01
        AND DATE(transaction_date) = ?
    ");
    $stmt->execute([$trade_id, $party_id, $payment_type, $amount, $transaction_date]);
    $exists = $stmt->fetch();
    
    if($exists) {
        throw new Exception("This payment already exists! Duplicate entry prevented.");
    }
    
    // ============================================
    // 1. INSERT PAYMENT RECORD
    // ============================================
    $stmt = $pdo->prepare("INSERT INTO trade_payments (trade_id, party_id, payment_type, amount, currency, payment_mode, transaction_date, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$trade_id, $party_id, $payment_type, $amount, $currency, $payment_mode, $transaction_date, $notes]);
    
    // ============================================
    // 2. UPDATE WALLET
    // ============================================
    $wallet_type = '';
    if($payment_mode == 'easypay') {
        $wallet_type = 'easypay';
    } elseif($payment_mode == 'bank' || $payment_mode == 'upi' || $payment_mode == 'cash') {
        $wallet_type = 'bank';
    }
    
    if($payment_type == 'inr_received' && $wallet_type != '' && $amount > 0) {
        $wallet_notes = "Trade: {$trade['trade_no']} - Payment received: ₹" . number_format($amount, 2);
        updateWallet($pdo, $wallet_type, 'credit', $amount, 'trade', $trade_id, $transaction_date, $wallet_notes);
    }
    
    // ============================================
    // 3. UPDATE TRADE TOTALS
    // ============================================
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) as total FROM trade_payments WHERE trade_id = ? AND payment_type = 'inr_received'");
    $stmt->execute([$trade_id]);
    $total_received = $stmt->fetch()['total'];
    
    $pending_inr = $trade['sell_amount'] - $total_received;
    
    // Determine status
    if($pending_inr < 0) {
        $status = 'overpaid';
    } elseif($pending_inr == 0) {
        $status = 'full_settled';
    } elseif($total_received > 0) {
        $status = 'partial';
    } else {
        $status = 'no_payment';
    }
    
    // Update trade
    $sql = "UPDATE trades SET 
        total_received_inr = ?,
        pending_inr = ?,
        payment_status = ?
        WHERE id = ?";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $total_received,
        $pending_inr,
        $status,
        $trade_id
    ]);
    
    // ============================================
    // 4. UPDATE PARTY LEDGER - ONLY 1 ENTRY
    // ============================================
    // Check if this exact payment is already recorded in party_ledger
    $stmt = $pdo->prepare("
        SELECT id FROM party_ledger 
        WHERE party_id = ? AND trade_id = ? 
        AND type = 'credit' 
        AND ABS(amount - ?) < 0.01 
        AND currency = 'INR'
        AND DATE(transaction_date) = ?
    ");
    $stmt->execute([$party_id, $trade_id, $amount, $transaction_date]);
    $ledger_exists = $stmt->fetch();
    
    // Only insert if not exists in party_ledger
    if(!$ledger_exists) {
        $party_notes = "Trade: {$trade['trade_no']} - Payment received: ₹" . number_format($amount, 2);
        updatePartyLedger($pdo, $party_id, 'credit', $amount, 'INR', $transaction_date, $party_notes, $trade_id);
    }
    
    $pdo->commit();
    
    $wallet_msg = '';
    if($payment_type == 'inr_received' && $wallet_type != '') {
        $wallet_msg = " ₹" . number_format($amount, 2) . " added to " . ucfirst($wallet_type) . " wallet ✅";
    }
    
    header("Location: add_payment.php?trade_id=$trade_id&msg=Payment added successfully!" . $wallet_msg);
    exit();
    
} catch(PDOException $e) {
    $pdo->rollBack();
    header("Location: add_payment.php?trade_id=$trade_id&error=Database Error: " . urlencode($e->getMessage()));
    exit();
} catch(Exception $e) {
    $pdo->rollBack();
    header("Location: add_payment.php?trade_id=$trade_id&error=" . urlencode($e->getMessage()));
    exit();
}
?>