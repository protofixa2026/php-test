<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include 'db.php';
include 'functions.php';

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if($id == 0) {
    header("Location: trades.php?error=No trade selected");
    exit();
}

include 'header.php';

// ============================================
// GET TRADE DETAILS WITH LIQUIDITY INFO
// ============================================
$stmt = $pdo->prepare("
    SELECT t.*, 
           bp.name as buy_party_name, 
           sp.name as sell_party_name,
           l.source_type as liquidity_source,
           l.buy_rate as liquidity_buy_rate,
           l.usdt_quantity as liquidity_total_usdt,
           l.remaining_quantity as liquidity_remaining,
           l.wallet_source as liquidity_wallet,
           l.total_cost as liquidity_total_cost
    FROM trades t
    LEFT JOIN parties bp ON t.buy_party_id = bp.id
    LEFT JOIN parties sp ON t.sell_party_id = sp.id
    LEFT JOIN liquidity l ON t.liquidity_id = l.id
    WHERE t.id = ?
");
$stmt->execute([$id]);
$trade = $stmt->fetch();

if(!$trade) {
    header("Location: trades.php?error=Trade not found");
    exit();
}

// Get payments
$stmt = $pdo->prepare("SELECT * FROM trade_payments WHERE trade_id = ? ORDER BY transaction_date DESC");
$stmt->execute([$id]);
$payments = $stmt->fetchAll();

// Calculate totals
$total_received = 0;
$total_given = 0;
foreach($payments as $p) {
    if($p['payment_type'] == 'inr_received') {
        $total_received += floatval($p['amount']);
    } elseif($p['payment_type'] == 'usdt_given' || $p['payment_type'] == 'inr_given') {
        $total_given += floatval($p['amount']);
    }
}

$sell_amount = floatval($trade['sell_amount'] ?? 0);
$usdt_quantity = floatval($trade['usdt_quantity'] ?? 0);
$pending_inr = $sell_amount - $total_received;
$pending_usdt = 0;
$is_overpaid = ($pending_inr < 0);
$overpaid_amount = $is_overpaid ? abs($pending_inr) : 0;

// Determine status
if($is_overpaid) {
    $status = 'overpaid';
} elseif($pending_inr <= 0) {
    $status = 'full_settled';
} elseif($total_received > 0) {
    $status = 'partial';
} else {
    $status = 'no_payment';
}

// Check if fully paid
$is_fully_paid = ($status == 'full_settled' || $status == 'overpaid');

// Get buy party ledger
$stmt = $pdo->prepare("SELECT * FROM party_ledger WHERE party_id = ? AND trade_id = ? ORDER BY id DESC");
$stmt->execute([$trade['buy_party_id'], $id]);
$buy_ledger = $stmt->fetchAll();

// Get sell party ledger
$stmt = $pdo->prepare("SELECT * FROM party_ledger WHERE party_id = ? AND trade_id = ? ORDER BY id DESC");
$stmt->execute([$trade['sell_party_id'], $id]);
$sell_ledger = $stmt->fetchAll();

// Get liquidity wallet transaction
$liquidity_wallet = $trade['liquidity_wallet'] ?? 'N/A';
$liquidity_source = strtoupper($trade['liquidity_source'] ?? 'N/A');
$liquidity_buy_rate = floatval($trade['liquidity_buy_rate'] ?? 0);
$liquidity_total_cost = floatval($trade['liquidity_total_cost'] ?? 0);

// Get wallet transactions for this trade
$stmt = $pdo->prepare("
    SELECT * FROM wallet_transactions 
    WHERE reference_id = ? AND source = 'trade'
    ORDER BY transaction_date DESC
");
$stmt->execute([$id]);
$wallet_txns = $stmt->fetchAll();
?>

<div class="container">
    <div class="page-title">
        <h2>📋 Trade: <?php echo htmlspecialchars($trade['trade_no']); ?></h2>
        <div>
            <a href="trades.php" class="btn btn-secondary">⬅️ Back</a>
            <?php if(!$is_fully_paid): ?>
                <a href="add_payment.php?trade_id=<?php echo $trade['id']; ?>" class="btn btn-primary">➕ Add Payment</a>
            <?php else: ?>
                <span style="padding:8px 15px; background:#d4edda; color:#155724; border-radius:4px; font-weight:bold;">✅ Fully Paid</span>
            <?php endif; ?>
        </div>
    </div>
    
    <?php if(isset($_GET['msg'])): ?>
        <div class="alert alert-success">✅ <?php echo htmlspecialchars($_GET['msg']); ?></div>
    <?php endif; ?>
    
    <?php if($is_overpaid): ?>
        <div class="alert alert-warning" style="background:#fff3cd; border-color:#ffeeba; color:#856404;">
            ⚠️ <strong>Overpaid!</strong> Extra ₹<?php echo number_format($overpaid_amount, 2); ?> received.
        </div>
    <?php endif; ?>
    
    <!-- ============================================ -->
    <!-- COMPLETE TRADE SUMMARY -->
    <!-- ============================================ -->
    <div style="display:grid; grid-template-columns:1fr 1fr; gap:18px; margin-bottom:20px;">
        
        <!-- Buy Details -->
        <div style="background:white; padding:18px 20px; border-radius:10px; box-shadow:0 2px 8px rgba(0,0,0,0.06); border-left:4px solid #27ae60;">
            <h3 style="font-size:15px; color:#27ae60; margin-bottom:12px;">📥 BUY Details</h3>
            <table style="width:100%; font-size:14px; border-collapse:collapse;">
                <tr style="border-bottom:1px solid #f0f0f0;">
                    <td style="padding:6px 0; color:#666;">Liquidity Source</td>
                    <td style="padding:6px 0; text-align:right; font-weight:600;"><?php echo $liquidity_source; ?></td>
                </tr>
                <tr style="border-bottom:1px solid #f0f0f0;">
                    <td style="padding:6px 0; color:#666;">Buy Rate</td>
                    <td style="padding:6px 0; text-align:right; font-weight:600;">₹<?php echo number_format($trade['buy_rate'] ?? 0, 2); ?></td>
                </tr>
                <tr style="border-bottom:1px solid #f0f0f0;">
                    <td style="padding:6px 0; color:#666;">Buy Amount (INR)</td>
                    <td style="padding:6px 0; text-align:right; font-weight:600;">₹<?php echo number_format($trade['buy_amount'] ?? 0, 2); ?></td>
                </tr>
                <tr>
                    <td style="padding:6px 0; color:#666;">Paid From Wallet</td>
                    <td style="padding:6px 0; text-align:right; font-weight:600; text-transform:uppercase;"><?php echo $liquidity_wallet; ?></td>
                </tr>
            </table>
        </div>
        
        <!-- Sell Details -->
        <div style="background:white; padding:18px 20px; border-radius:10px; box-shadow:0 2px 8px rgba(0,0,0,0.06); border-left:4px solid #e74c3c;">
            <h3 style="font-size:15px; color:#e74c3c; margin-bottom:12px;">📤 SELL Details</h3>
            <table style="width:100%; font-size:14px; border-collapse:collapse;">
                <tr style="border-bottom:1px solid #f0f0f0;">
                    <td style="padding:6px 0; color:#666;">Sell Party</td>
                    <td style="padding:6px 0; text-align:right; font-weight:600;"><?php echo htmlspecialchars($trade['sell_party_name'] ?? 'N/A'); ?></td>
                </tr>
                <tr style="border-bottom:1px solid #f0f0f0;">
                    <td style="padding:6px 0; color:#666;">Sell Rate</td>
                    <td style="padding:6px 0; text-align:right; font-weight:600;">₹<?php echo number_format($trade['sell_rate'] ?? 0, 2); ?></td>
                </tr>
                <tr style="border-bottom:1px solid #f0f0f0;">
                    <td style="padding:6px 0; color:#666;">Sell Amount (INR)</td>
                    <td style="padding:6px 0; text-align:right; font-weight:600;">₹<?php echo number_format($sell_amount, 2); ?></td>
                </tr>
                <tr>
                    <td style="padding:6px 0; color:#666;">USDT Quantity</td>
                    <td style="padding:6px 0; text-align:right; font-weight:600;"><?php echo number_format($usdt_quantity, 2); ?></td>
                </tr>
            </table>
        </div>
        
    </div>
    
    <!-- ============================================ -->
    <!-- PAYMENT FLOW -->
    <!-- ============================================ -->
    <div style="background:white; padding:18px 20px; border-radius:10px; box-shadow:0 2px 8px rgba(0,0,0,0.06); margin-bottom:20px; border-left:4px solid #3498db;">
        <h3 style="font-size:15px; color:#3498db; margin-bottom:12px;">💳 Payment Flow</h3>
        
        <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:15px;">
            <!-- Step 1: Liquidity Buy -->
            <div style="background:#f8f9fa; padding:12px 15px; border-radius:8px; text-align:center;">
                <div style="font-size:20px; margin-bottom:5px;">📥</div>
                <div style="font-size:12px; color:#888;">Step 1: Liquidity Buy</div>
                <div style="font-weight:bold; font-size:14px;"><?php echo $liquidity_source; ?></div>
                <div style="font-size:13px; color:#27ae60;">₹<?php echo number_format($trade['buy_amount'] ?? 0, 2); ?></div>
                <div style="font-size:12px; color:#888;">From: <strong><?php echo strtoupper($liquidity_wallet); ?></strong></div>
            </div>
            
            <!-- Step 2: Arrow -->
            <div style="display:flex; align-items:center; justify-content:center; font-size:30px; color:#3498db;">→</div>
            
            <!-- Step 3: Sell to Party -->
            <div style="background:#f8f9fa; padding:12px 15px; border-radius:8px; text-align:center;">
                <div style="font-size:20px; margin-bottom:5px;">📤</div>
                <div style="font-size:12px; color:#888;">Step 2: Sell to Party</div>
                <div style="font-weight:bold; font-size:14px;"><?php echo htmlspecialchars($trade['sell_party_name'] ?? 'N/A'); ?></div>
                <div style="font-size:13px; color:#e74c3c;">₹<?php echo number_format($sell_amount, 2); ?></div>
                <div style="font-size:12px; color:#888;">Mode: <strong><?php echo ucfirst($trade['settlement_mode'] ?? 'N/A'); ?></strong></div>
            </div>
        </div>
        
        <!-- Payment Received -->
        <div style="margin-top:15px; padding:12px 15px; background:#d4edda; border-radius:8px; border:1px solid #c3e6cb;">
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap;">
                <div>
                    <span style="font-weight:600;">💰 Payment Received:</span>
                    <span style="color:#27ae60; font-weight:bold; font-size:16px;">₹<?php echo number_format($total_received, 2); ?></span>
                    <?php if($pending_inr > 0): ?>
                        <span style="color:#f39c12; font-size:13px;">(Pending: ₹<?php echo number_format($pending_inr, 2); ?>)</span>
                    <?php endif; ?>
                </div>
                <div>
                    <span style="font-weight:600;">Status:</span>
                    <?php echo getStatusBadgeHtml($status); ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- ============================================ -->
    <!-- WALLET TRANSACTIONS -->
    <!-- ============================================ -->
    <?php if(count($wallet_txns) > 0): ?>
    <div style="background:white; padding:18px 20px; border-radius:10px; box-shadow:0 2px 8px rgba(0,0,0,0.06); margin-bottom:20px;">
        <h3 style="font-size:15px; color:#2c3e50; margin-bottom:12px;">🏦 Wallet Transactions</h3>
        <div style="overflow-x:auto;">
            <table style="width:100%; font-size:13px; border-collapse:collapse;">
                <thead>
                    <tr style="background:#f8f9fa;">
                        <th style="padding:8px 10px; text-align:left;">Date</th>
                        <th style="padding:8px 10px; text-align:left;">Wallet</th>
                        <th style="padding:8px 10px; text-align:left;">Type</th>
                        <th style="padding:8px 10px; text-align:right;">Amount</th>
                        <th style="padding:8px 10px; text-align:left;">Notes</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach($wallet_txns as $w): ?>
                <tr style="border-bottom:1px solid #f0f0f0;">
                    <td style="padding:8px 10px;"><?php echo date('d-m-Y', strtotime($w['transaction_date'])); ?></td>
                    <td style="padding:8px 10px; text-transform:uppercase; font-weight:600;"><?php echo $w['wallet_type']; ?></td>
                    <td style="padding:8px 10px;">
                        <span style="padding:2px 10px; border-radius:12px; font-size:11px; <?php echo $w['type'] == 'credit' ? 'background:#d4edda; color:#155724;' : 'background:#f8d7da; color:#721c24;'; ?>">
                            <?php echo $w['type'] == 'credit' ? '📥 Credit' : '📤 Debit'; ?>
                        </span>
                    </td>
                    <td style="padding:8px 10px; text-align:right; <?php echo $w['type'] == 'credit' ? 'color:#27ae60;' : 'color:#e74c3c;'; ?>">
                        <?php echo $w['type'] == 'credit' ? '+' : '-'; ?>₹<?php echo number_format($w['amount'], 2); ?>
                    </td>
                    <td style="padding:8px 10px; font-size:12px;"><?php echo htmlspecialchars($w['notes']); ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- ============================================ -->
    <!-- PROFIT / LOSS -->
    <!-- ============================================ -->
    <div style="display:grid; grid-template-columns:1fr 1fr; gap:18px; margin-bottom:20px;">
        <div style="background:white; padding:18px 20px; border-radius:10px; box-shadow:0 2px 8px rgba(0,0,0,0.06);">
            <h3 style="font-size:15px; color:#2c3e50; margin-bottom:12px;">📈 Profit/Loss</h3>
            <table style="width:100%; font-size:14px; border-collapse:collapse;">
                <tr style="border-bottom:1px solid #f0f0f0;">
                    <td style="padding:6px 0; color:#666;">Spread</td>
                    <td style="padding:6px 0; text-align:right; font-weight:600;">₹<?php echo number_format($trade['spread'] ?? 0, 2); ?></td>
                </tr>
                <tr style="border-bottom:1px solid #f0f0f0;">
                    <td style="padding:6px 0; color:#666;">Profit/Loss</td>
                    <td style="padding:6px 0; text-align:right; font-weight:600; <?php echo (floatval($trade['profit_loss'] ?? 0) >= 0) ? 'color:#27ae60;' : 'color:#e74c3c;'; ?>">
                        ₹<?php echo number_format($trade['profit_loss'] ?? 0, 2); ?>
                    </td>
                </tr>
                <tr>
                    <td style="padding:6px 0; color:#666;">Profit %</td>
                    <td style="padding:6px 0; text-align:right; font-weight:600; <?php echo (floatval($trade['profit_percent'] ?? 0) >= 0) ? 'color:#27ae60;' : 'color:#e74c3c;'; ?>">
                        <?php echo number_format($trade['profit_percent'] ?? 0, 2); ?>%
                    </td>
                </tr>
            </table>
        </div>
        
        <div style="background:white; padding:18px 20px; border-radius:10px; box-shadow:0 2px 8px rgba(0,0,0,0.06);">
            <h3 style="font-size:15px; color:#2c3e50; margin-bottom:12px;">📋 Summary</h3>
            <table style="width:100%; font-size:14px; border-collapse:collapse;">
                <tr style="border-bottom:1px solid #f0f0f0;">
                    <td style="padding:6px 0; color:#666;">Total Received</td>
                    <td style="padding:6px 0; text-align:right; font-weight:600; color:#27ae60;">₹<?php echo number_format($total_received, 2); ?></td>
                </tr>
                <tr style="border-bottom:1px solid #f0f0f0;">
                    <td style="padding:6px 0; color:#666;">Pending INR</td>
                    <td style="padding:6px 0; text-align:right; font-weight:600; color:#f39c12;">₹<?php echo number_format($pending_inr, 2); ?></td>
                </tr>
                <tr>
                    <td style="padding:6px 0; color:#666;">USDT Delivered</td>
                    <td style="padding:6px 0; text-align:right; font-weight:600; color:#3498db;"><?php echo number_format($usdt_quantity, 2); ?></td>
                </tr>
            </table>
        </div>
    </div>
    
    <!-- ============================================ -->
    <!-- PARTY LEDGERS -->
    <!-- ============================================ -->
    <div style="display:grid; grid-template-columns:1fr 1fr; gap:18px; margin-bottom:20px;">
        
        <!-- Sell Party Ledger -->
        <div style="background:white; padding:18px 20px; border-radius:10px; box-shadow:0 2px 8px rgba(0,0,0,0.06);">
            <h3 style="font-size:15px; color:#e74c3c; margin-bottom:12px;">📋 Sell Party Ledger (<?php echo htmlspecialchars($trade['sell_party_name'] ?? 'N/A'); ?>)</h3>
            <div style="overflow-x:auto;">
                <table style="width:100%; font-size:13px; border-collapse:collapse;">
                    <thead>
                        <tr style="background:#f8f9fa;">
                            <th style="padding:6px 8px; text-align:left;">Date</th>
                            <th style="padding:6px 8px; text-align:left;">Type</th>
                            <th style="padding:6px 8px; text-align:right;">Amount</th>
                            <th style="padding:6px 8px; text-align:left;">Currency</th>
                            <th style="padding:6px 8px; text-align:right;">Balance</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if(count($sell_ledger) == 0): ?>
                        <tr><td colspan="5" style="padding:15px; text-align:center; color:#888;">No entries</td></tr>
                    <?php else: ?>
                    <?php foreach($sell_ledger as $l): ?>
                    <tr style="border-bottom:1px solid #f0f0f0;">
                        <td style="padding:6px 8px;"><?php echo date('d-m-Y', strtotime($l['transaction_date'])); ?></td>
                        <td style="padding:6px 8px;">
                            <span style="padding:2px 8px; border-radius:10px; font-size:11px; <?php echo $l['type'] == 'credit' ? 'background:#d4edda; color:#155724;' : 'background:#f8d7da; color:#721c24;'; ?>">
                                <?php echo $l['type'] == 'credit' ? 'Credit' : 'Debit'; ?>
                            </span>
                        </td>
                        <td style="padding:6px 8px; text-align:right; <?php echo $l['type'] == 'credit' ? 'color:#27ae60;' : 'color:#e74c3c;'; ?>">
                            <?php echo $l['type'] == 'credit' ? '+' : '-'; ?>₹<?php echo number_format($l['amount'], 2); ?>
                        </td>
                        <td style="padding:6px 8px;"><?php echo $l['currency']; ?></td>
                        <td style="padding:6px 8px; text-align:right; font-weight:600;">₹<?php echo number_format($l['balance_after'], 2); ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Buy Party Ledger -->
        <div style="background:white; padding:18px 20px; border-radius:10px; box-shadow:0 2px 8px rgba(0,0,0,0.06);">
            <h3 style="font-size:15px; color:#27ae60; margin-bottom:12px;">📋 Buy Party Ledger (<?php echo htmlspecialchars($trade['buy_party_name'] ?? 'N/A'); ?>)</h3>
            <div style="overflow-x:auto;">
                <table style="width:100%; font-size:13px; border-collapse:collapse;">
                    <thead>
                        <tr style="background:#f8f9fa;">
                            <th style="padding:6px 8px; text-align:left;">Date</th>
                            <th style="padding:6px 8px; text-align:left;">Type</th>
                            <th style="padding:6px 8px; text-align:right;">Amount</th>
                            <th style="padding:6px 8px; text-align:left;">Currency</th>
                            <th style="padding:6px 8px; text-align:right;">Balance</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if(count($buy_ledger) == 0): ?>
                        <tr><td colspan="5" style="padding:15px; text-align:center; color:#888;">No entries</td></tr>
                    <?php else: ?>
                    <?php foreach($buy_ledger as $l): ?>
                    <tr style="border-bottom:1px solid #f0f0f0;">
                        <td style="padding:6px 8px;"><?php echo date('d-m-Y', strtotime($l['transaction_date'])); ?></td>
                        <td style="padding:6px 8px;">
                            <span style="padding:2px 8px; border-radius:10px; font-size:11px; <?php echo $l['type'] == 'credit' ? 'background:#d4edda; color:#155724;' : 'background:#f8d7da; color:#721c24;'; ?>">
                                <?php echo $l['type'] == 'credit' ? 'Credit' : 'Debit'; ?>
                            </span>
                        </td>
                        <td style="padding:6px 8px; text-align:right; <?php echo $l['type'] == 'credit' ? 'color:#27ae60;' : 'color:#e74c3c;'; ?>">
                            <?php echo $l['type'] == 'credit' ? '+' : '-'; ?><?php echo number_format($l['amount'], 2); ?> <?php echo $l['currency']; ?>
                        </td>
                        <td style="padding:6px 8px;"><?php echo $l['currency']; ?></td>
                        <td style="padding:6px 8px; text-align:right; font-weight:600;"><?php echo number_format($l['balance_after'], 2); ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
    </div>
    
    <!-- ============================================ -->
    <!-- PAYMENT HISTORY -->
    <!-- ============================================ -->
    <?php if(count($payments) > 0): ?>
    <div style="background:white; padding:18px 20px; border-radius:10px; box-shadow:0 2px 8px rgba(0,0,0,0.06); margin-bottom:20px;">
        <h3 style="font-size:15px; color:#2c3e50; margin-bottom:12px;">📋 Payment History</h3>
        <div style="overflow-x:auto;">
            <table style="width:100%; font-size:13px; border-collapse:collapse;">
                <thead>
                    <tr style="background:#f8f9fa;">
                        <th style="padding:8px 10px; text-align:left;">Date</th>
                        <th style="padding:8px 10px; text-align:left;">Type</th>
                        <th style="padding:8px 10px; text-align:right;">Amount</th>
                        <th style="padding:8px 10px; text-align:left;">Currency</th>
                        <th style="padding:8px 10px; text-align:left;">Mode</th>
                        <th style="padding:8px 10px; text-align:left;">Notes</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach($payments as $p): ?>
                <tr style="border-bottom:1px solid #f0f0f0;">
                    <td style="padding:8px 10px;"><?php echo date('d-m-Y', strtotime($p['transaction_date'])); ?></td>
                    <td style="padding:8px 10px;">
                        <span style="padding:2px 10px; border-radius:12px; font-size:11px; <?php echo $p['payment_type'] == 'inr_received' ? 'background:#d4edda; color:#155724;' : 'background:#f8d7da; color:#721c24;'; ?>">
                            <?php 
                            $types = [
                                'inr_received' => '📥 INR Received',
                                'usdt_given' => '📤 USDT Given',
                                'inr_given' => '📤 INR Given',
                                'advance' => '📊 Advance',
                                'adjustment' => '🔄 Adjustment'
                            ];
                            echo $types[$p['payment_type']] ?? $p['payment_type'];
                            ?>
                        </span>
                    </td>
                    <td style="padding:8px 10px; text-align:right; <?php echo $p['payment_type'] == 'inr_received' ? 'color:#27ae60;' : 'color:#e74c3c;'; ?>">
                        <?php echo $p['payment_type'] == 'inr_received' ? '+' : '-'; ?>₹<?php echo number_format($p['amount'], 2); ?>
                    </td>
                    <td style="padding:8px 10px;"><?php echo $p['currency']; ?></td>
                    <td style="padding:8px 10px; text-transform:uppercase;"><?php echo htmlspecialchars($p['payment_mode']); ?></td>
                    <td style="padding:8px 10px; font-size:12px;"><?php echo htmlspecialchars($p['notes']); ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
    
    <?php if(!empty($trade['notes'])): ?>
    <div style="background:white; padding:18px 20px; border-radius:10px; box-shadow:0 2px 8px rgba(0,0,0,0.06);">
        <h3 style="font-size:15px; color:#2c3e50; margin-bottom:12px;">📝 Notes</h3>
        <p style="font-size:14px;"><?php echo nl2br(htmlspecialchars($trade['notes'])); ?></p>
    </div>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>