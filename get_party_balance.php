<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include 'db.php';

$party_id = isset($_GET['party_id']) ? intval($_GET['party_id']) : 0;

$inr_balance = 0;
$usdt_balance = 0;

if($party_id > 0) {
    // Get INR balance
    $stmt = $pdo->prepare("SELECT balance_after FROM party_ledger WHERE party_id = ? AND currency = 'INR' ORDER BY id DESC LIMIT 1");
    $stmt->execute([$party_id]);
    $row = $stmt->fetch();
    $inr_balance = $row ? floatval($row['balance_after']) : 0;
    
    // Get USDT balance
    $stmt = $pdo->prepare("SELECT balance_after FROM party_ledger WHERE party_id = ? AND currency = 'USDT' ORDER BY id DESC LIMIT 1");
    $stmt->execute([$party_id]);
    $row = $stmt->fetch();
    $usdt_balance = $row ? floatval($row['balance_after']) : 0;
}

header('Content-Type: application/json');
echo json_encode([
    'inr_balance' => $inr_balance,
    'usdt_balance' => $usdt_balance
]);
?>