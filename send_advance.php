<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: application/json');

include 'db.php';
include 'functions.php';

if($_SERVER['REQUEST_METHOD'] != 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request']);
    exit();
}

$party_id = intval($_POST['party_id'] ?? 0);
$amount = floatval($_POST['amount'] ?? 0);
$currency = $_POST['currency'] ?? 'USDT';
$notes = $_POST['notes'] ?? '';
$type = $_POST['type'] ?? 'advance_given';
$date = date('Y-m-d');

if($party_id <= 0 || $amount <= 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid party or amount']);
    exit();
}

try {
    $pdo->beginTransaction();
    
    // Update party ledger - DEBIT (Party ko advance diya)
    $ledger_notes = "📤 Advance $currency sent to party: $notes";
    updatePartyLedger($pdo, $party_id, 'debit', $amount, $currency, $date, $ledger_notes);
    
    // Get updated balance
    $new_balance = getPartyBalance($pdo, $party_id, $currency);
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'message' => $amount . ' ' . $currency . ' advance sent',
        'new_balance' => $new_balance
    ]);
    
} catch(PDOException $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'error' => 'Database Error: ' . $e->getMessage()]);
} catch(Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>