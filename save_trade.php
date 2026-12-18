<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include 'db.php';
include 'functions.php';

if($_SERVER['REQUEST_METHOD'] != 'POST') {
    header("Location: add_trade.php?error=Invalid request");
    exit();
}

try {
    $pdo->beginTransaction();
    
    // ============================================
    // GET FORM DATA
    // ============================================
    $trade_no = isset($_POST['trade_no']) ? trim($_POST['trade_no']) : '';
    $trade_date = isset($_POST['trade_date']) ? trim($_POST['trade_date']) : date('Y-m-d');
    $liquidity_id = isset($_POST['liquidity_id']) ? intval($_POST['liquidity_id']) : 0;
    $buy_rate = isset($_POST['buy_rate']) ? floatval($_POST['buy_rate']) : 0;
    $usdt_quantity = isset($_POST['usdt_quantity']) ? floatval($_POST['usdt_quantity']) : 0;
    $buy_amount = isset($_POST['buy_amount']) ? floatval(str_replace(['₹', ','], '', $_POST['buy_amount'])) : 0;
    $sell_party_id = isset($_POST['sell_party_id']) ? intval($_POST['sell_party_id']) : 0;
    $sell_dest_type = isset($_POST['sell_dest_type']) ? trim($_POST['sell_dest_type']) : 'individual';
    $sell_rate = isset($_POST['sell_rate']) ? floatval($_POST['sell_rate']) : 0;
    $sell_amount = isset($_POST['sell_amount']) ? floatval(str_replace(['₹', ','], '', $_POST['sell_amount'])) : 0;
    $payment_status = isset($_POST['payment_status']) ? trim($_POST['payment_status']) : 'no_payment';
    $settlement_mode = isset($_POST['settlement_mode']) ? trim($_POST['settlement_mode']) : 'none';
    $notes = isset($_POST['notes']) ? trim($_POST['notes']) : '';
    
    // ============================================
    // VALIDATE
    // ============================================
    if($liquidity_id <= 0) {
        throw new Exception("Please select liquidity");
    }
    
    if($sell_party_id <= 0) {
        throw new Exception("Please select sell party");
    }
    
    if($sell_rate <= 0) {
        throw new Exception("Please enter sell rate");
    }
    
    if($usdt_quantity <= 0) {
        throw new Exception("Please enter USDT quantity");
    }
    
    // ============================================
    // GET LIQUIDITY DETAILS
    // ============================================
    $stmt = $pdo->prepare("SELECT * FROM liquidity WHERE id = ?");
    $stmt->execute([$liquidity_id]);
    $liquidity = $stmt->fetch();
    
    if(!$liquidity) {
        throw new Exception("Liquidity not found");
    }
    
    // ============================================
    // GET PARTY BALANCE
    // ============================================
    $party_inr_balance = getPartyBalance($pdo, $sell_party_id, 'INR');
    
    // Party se kitna debit hoga
    $party_debit = min($party_inr_balance, $sell_amount);
    $party_negative = $sell_amount - $party_debit;
    
    // ============================================
    // SET BUY PARTY (Liquidity - Self)
    // ============================================
    $stmt = $pdo->query("SELECT id FROM parties WHERE name LIKE '%Liquidity%' OR party_code = 'LIQ001' LIMIT 1");
    $row = $stmt->fetch();
    if($row) {
        $buy_party_id = $row['id'];
    } else {
        $stmt = $pdo->prepare("INSERT INTO parties (party_code, name, type, payment_mode) VALUES (?, ?, ?, ?)");
        $stmt->execute(['LIQ001', 'Liquidity (Self)', 'exchange', 'bank']);
        $buy_party_id = $pdo->lastInsertId();
    }
    
    $buy_source_type = 'liquidity';
    
    // ============================================
    // CALCULATE PROFIT
    // ============================================
    $spread = $sell_rate - $buy_rate;
    $profit_loss = $spread * $usdt_quantity;
    $profit_percent = ($buy_rate > 0) ? ($spread / $buy_rate) * 100 : 0;
    
    // ============================================
    // INSERT TRADE
    // ============================================
    $sql = "INSERT INTO trades (
        trade_no, trade_date,
        buy_party_id, buy_source_type, buy_rate, buy_amount, usdt_quantity, liquidity_id,
        sell_party_id, sell_dest_type, sell_rate, sell_amount,
        spread, profit_loss, profit_percent,
        party_inr_used, party_inr_remaining,
        total_received_inr,
        pending_inr,
        payment_status, settlement_mode, notes
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $trade_no, $trade_date,
        $buy_party_id, $buy_source_type, $buy_rate, $buy_amount, $usdt_quantity, $liquidity_id,
        $sell_party_id, $sell_dest_type, $sell_rate, $sell_amount,
        $spread, $profit_loss, $profit_percent,
        $party_debit, $party_negative,
        $party_debit,  // total_received_inr = jo party ne diya (debit hua)
        $party_negative, // pending_inr = jo baaki hai
        $payment_status, $settlement_mode, $notes
    ]);
    
    $trade_id = $pdo->lastInsertId();
    
    // ============================================
    // UPDATE LIQUIDITY
    // ============================================
    $stmt = $pdo->prepare("UPDATE liquidity SET used_quantity = used_quantity + ?, remaining_quantity = remaining_quantity - ? WHERE id = ?");
    $stmt->execute([$usdt_quantity, $usdt_quantity, $liquidity_id]);
    
    $stmt = $pdo->prepare("SELECT remaining_quantity FROM liquidity WHERE id = ?");
    $stmt->execute([$liquidity_id]);
    $remaining = $stmt->fetch()['remaining_quantity'];
    if($remaining <= 0) {
        $stmt = $pdo->prepare("UPDATE liquidity SET status = 'fully_used' WHERE id = ?");
        $stmt->execute([$liquidity_id]);
    }
    
    // ============================================
    // PARTY LEDGER
    // ============================================
    
    // 1. SELL PARTY - DEBIT INR (Jo balance tha)
    if($party_debit > 0) {
        $sell_notes = "Trade: $trade_no - ₹" . number_format($party_debit, 2) . " debited from wallet";
        updatePartyLedger($pdo, $sell_party_id, 'debit', $party_debit, 'INR', $trade_date, $sell_notes, $trade_id);
    }
    
    // 2. SELL PARTY - NEGATIVE (Remaining pending)
    if($party_negative > 0) {
        $neg_notes = "Trade: $trade_no - ₹" . number_format($party_negative, 2) . " pending (to be paid)";
        updatePartyLedger($pdo, $sell_party_id, 'debit', $party_negative, 'INR', $trade_date, $neg_notes, $trade_id);
    }
    
    // 3. BUY PARTY - DEBIT USDT (USDT delivered - NO PENDING USDT)
    $buy_usdt_notes = "Trade: $trade_no - Delivered " . number_format($usdt_quantity, 2) . " USDT to " . getPartyName($pdo, $sell_party_id);
    updatePartyLedger($pdo, $buy_party_id, 'debit', $usdt_quantity, 'USDT', $trade_date, $buy_usdt_notes, $trade_id);
    
    // ============================================
    // 4. PARTY WALLET - DEBIT
    // ============================================
    if($settlement_mode != 'none' && $party_debit > 0) {
        $wallet_type = '';
        if($settlement_mode == 'easypay') {
            $wallet_type = 'easypay';
        } elseif($settlement_mode == 'bank' || $settlement_mode == 'upi' || $settlement_mode == 'cash') {
            $wallet_type = 'bank';
        }
        
        if($wallet_type != '') {
            $wallet_notes = "Trade: $trade_no - ₹" . number_format($party_debit, 2) . " debited from " . getPartyName($pdo, $sell_party_id);
            updateWallet($pdo, $wallet_type, 'debit', $party_debit, 'trade', $trade_id, $trade_date, $wallet_notes);
        }
    }
    
    $pdo->commit();
    header("Location: view_trade.php?id=" . $trade_id . "&msg=Trade saved successfully ✅");
    exit();
    
} catch(PDOException $e) {
    $pdo->rollBack();
    header("Location: add_trade.php?error=Database Error: " . urlencode($e->getMessage()));
    exit();
} catch(Exception $e) {
    $pdo->rollBack();
    header("Location: add_trade.php?error=" . urlencode($e->getMessage()));
    exit();
}
?>