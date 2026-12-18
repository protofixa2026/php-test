<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include 'db.php';
include 'functions.php';

// Check if form submitted
if($_SERVER['REQUEST_METHOD'] != 'POST') {
    header("Location: wallet.php?error=Invalid request method");
    exit();
}

// Get form data with proper validation
$wallet_type = isset($_POST['wallet_type']) ? trim($_POST['wallet_type']) : '';
$amount = isset($_POST['amount']) ? floatval($_POST['amount']) : 0;
$source = isset($_POST['source']) ? trim($_POST['source']) : 'party';
$party_id = isset($_POST['party_id']) ? intval($_POST['party_id']) : 0;
$notes = isset($_POST['notes']) ? trim($_POST['notes']) : '';
$date = date('Y-m-d');

// Validate
if(empty($wallet_type)) {
    header("Location: wallet.php?error=Please select wallet type");
    exit();
}

if($amount <= 0) {
    header("Location: wallet.php?error=Amount must be greater than 0");
    exit();
}

// If source is party, party_id is required
if($source == 'party' && $party_id <= 0) {
    header("Location: wallet.php?error=Please select a party");
    exit();
}

try {
    $pdo->beginTransaction();
    
    // Debug - log the data
    error_log("add_wallet: wallet_type=$wallet_type, amount=$amount, source=$source, party_id=$party_id");
    
    // 1. Update wallet balance
    if($source == 'self') {
        // Self Fund - No party linked
        $wallet_notes = $notes ? $notes : "🔹 Self Fund: ₹" . number_format($amount, 2);
        updateWallet($pdo, $wallet_type, 'credit', $amount, 'self', null, $date, $wallet_notes);
        $success_msg = "🔹 Self Fund: ₹" . number_format($amount, 2) . " added to " . ucfirst($wallet_type) . " successfully ✅";
    } else {
        // Party payment - Party linked
        $wallet_notes = $notes ? $notes : "Party payment: ₹" . number_format($amount, 2);
        updateWallet($pdo, $wallet_type, 'credit', $amount, $source, $party_id, $date, $wallet_notes);
        
        // Update PARTY LEDGER - Credit INR (Party ne INR diya)
        $party_notes = "💰 Wallet: " . ucfirst($wallet_type) . " - " . ($notes ? $notes : "Payment received ₹" . number_format($amount, 2));
        updatePartyLedger($pdo, $party_id, 'credit', $amount, 'INR', $date, $party_notes);
        
        // Get party name
        $stmt = $pdo->prepare("SELECT name FROM parties WHERE id = ?");
        $stmt->execute([$party_id]);
        $party = $stmt->fetch();
        $party_name = $party ? $party['name'] : 'Party';
        $success_msg = "₹" . number_format($amount, 2) . " added to " . ucfirst($wallet_type) . " for $party_name successfully ✅";
    }
    
    $pdo->commit();
    header("Location: wallet.php?msg=" . urlencode($success_msg));
    exit();
    
} catch(PDOException $e) {
    $pdo->rollBack();
    error_log("add_wallet PDO Error: " . $e->getMessage());
    header("Location: wallet.php?error=Database Error: " . urlencode($e->getMessage()));
    exit();
} catch(Exception $e) {
    $pdo->rollBack();
    error_log("add_wallet Error: " . $e->getMessage());
    header("Location: wallet.php?error=" . urlencode($e->getMessage()));
    exit();
}
?>