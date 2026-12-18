<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include 'db.php';
include 'functions.php';

if($_SERVER['REQUEST_METHOD'] != 'POST') {
    header("Location: add_liquidity.php?error=Invalid request");
    exit();
}

// Get form data
$source_type = $_POST['source_type'] ?? '';
$party_id = isset($_POST['party_id']) && $_POST['party_id'] != '' ? intval($_POST['party_id']) : null;
$wallet_source = $_POST['wallet_source'] ?? '';
$buy_rate = floatval($_POST['buy_rate'] ?? 0);
$liquidity_date = $_POST['liquidity_date'] ?? date('Y-m-d');
$notes = $_POST['notes'] ?? '';

// Get USDT quantity from hidden field (calculated in JS)
$usdt_quantity = floatval($_POST['usdt_quantity'] ?? 0);
$inr_amount = floatval($_POST['inr_amount_hidden'] ?? 0);

// Validate
if(empty($source_type) || empty($wallet_source)) {
    header("Location: add_liquidity.php?error=All fields are required");
    exit();
}

if($usdt_quantity <= 0 || $buy_rate <= 0) {
    header("Location: add_liquidity.php?error=Invalid quantity or rate");
    exit();
}

$total_cost = $usdt_quantity * $buy_rate;

try {
    // Check wallet balance
    $balance = getWalletBalance($pdo, $wallet_source);
    
    if($balance < $total_cost) {
        header("Location: add_liquidity.php?error=Insufficient " . ucfirst($wallet_source) . " balance! Available: ₹" . number_format($balance, 2) . ", Need: ₹" . number_format($total_cost, 2));
        exit();
    }
    
    $pdo->beginTransaction();
    
    // If source is exchange, get party id
    if($source_type == 'coindcx') {
        $stmt = $pdo->query("SELECT id FROM parties WHERE name LIKE '%CoinDCX%' LIMIT 1");
        $row = $stmt->fetch();
        $party_id = $row ? $row['id'] : null;
    } elseif($source_type == 'coinswitch') {
        $stmt = $pdo->query("SELECT id FROM parties WHERE name LIKE '%CoinSwitch%' LIMIT 1");
        $row = $stmt->fetch();
        $party_id = $row ? $row['id'] : null;
    }
    
    // Add liquidity
    $liquidity_id = addLiquidity($pdo, $source_type, $party_id, $wallet_source, $usdt_quantity, $buy_rate, $liquidity_date, $notes);
    
    $pdo->commit();
    header("Location: liquidity.php?msg=Liquidity added successfully ✅ " . number_format($usdt_quantity, 2) . " USDT @ ₹" . number_format($buy_rate, 2));
    exit();
    
} catch(PDOException $e) {
    $pdo->rollBack();
    header("Location: add_liquidity.php?error=Database Error: " . urlencode($e->getMessage()));
    exit();
} catch(Exception $e) {
    $pdo->rollBack();
    header("Location: add_liquidity.php?error=" . urlencode($e->getMessage()));
    exit();
}
?>