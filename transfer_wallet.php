<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include 'db.php';
include 'functions.php';

if($_SERVER['REQUEST_METHOD'] != 'POST') {
    header("Location: wallet.php?error=Invalid request");
    exit();
}

$from_wallet = $_POST['from_wallet'] ?? '';
$to_wallet = $_POST['to_wallet'] ?? '';
$amount = floatval($_POST['amount'] ?? 0);
$notes = $_POST['notes'] ?? '';
$date = date('Y-m-d');

if(empty($from_wallet) || empty($to_wallet) || $amount <= 0) {
    header("Location: wallet.php?error=All fields are required");
    exit();
}

if($from_wallet == $to_wallet) {
    header("Location: wallet.php?error=Cannot transfer to same wallet");
    exit();
}

try {
    $pdo->beginTransaction();
    
    // Check balance
    $from_balance = getWalletBalance($pdo, $from_wallet);
    
    if($from_balance < $amount) {
        header("Location: wallet.php?error=Insufficient balance in " . ucfirst($from_wallet) . "! Available: ₹" . number_format($from_balance, 2));
        exit();
    }
    
    // 1. Debit from source wallet
    $from_notes = "Transfer to " . ucfirst($to_wallet) . ": ₹" . number_format($amount, 2) . " - " . $notes;
    updateWallet($pdo, $from_wallet, 'debit', $amount, 'transfer', null, $date, $from_notes);
    
    // 2. Credit to destination wallet
    $to_notes = "Transfer from " . ucfirst($from_wallet) . ": ₹" . number_format($amount, 2) . " - " . $notes;
    updateWallet($pdo, $to_wallet, 'credit', $amount, 'transfer', null, $date, $to_notes);
    
    $pdo->commit();
    
    $msg = "✅ ₹" . number_format($amount, 2) . " transferred from " . ucfirst($from_wallet) . " to " . ucfirst($to_wallet);
    header("Location: wallet.php?msg=" . urlencode($msg));
    exit();
    
} catch(PDOException $e) {
    $pdo->rollBack();
    header("Location: wallet.php?error=Database Error: " . urlencode($e->getMessage()));
    exit();
} catch(Exception $e) {
    $pdo->rollBack();
    header("Location: wallet.php?error=" . urlencode($e->getMessage()));
    exit();
}
?>