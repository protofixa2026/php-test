<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include 'db.php';
include 'functions.php';
include 'header.php';

// ============================================
// GET ALL DATA FOR DASHBOARD
// ============================================

// 1. Wallet Balances
$easypay_balance = getWalletBalance($pdo, 'easypay');
$bank_balance = getWalletBalance($pdo, 'bank');
$total_wallet = $easypay_balance + $bank_balance;

// 2. Liquidity (USDT value in INR)
$stmt = $pdo->query("SELECT SUM(remaining_quantity * buy_rate) as total_liquidity_value FROM liquidity WHERE status = 'active'");
$row = $stmt->fetch();
$total_liquidity_value = $row['total_liquidity_value'] ?? 0;

// 3. Total USDT
$stmt = $pdo->query("SELECT SUM(remaining_quantity) as total_usdt FROM liquidity WHERE status = 'active'");
$row = $stmt->fetch();
$total_usdt = $row['total_usdt'] ?? 0;

// 4. External accounts
$stmt = $pdo->query("SELECT SUM(balance) as total FROM external_accounts");
$row = $stmt->fetch();
$total_external = $row['total'] ?? 0;

// 5. Udhar
$stmt = $pdo->query("SELECT SUM(amount) as total FROM udhar");
$row = $stmt->fetch();
$total_udhar = $row['total'] ?? 0;

// 6. Total Pending Receivables (Mujhe dena hai - Positive balance of parties)
// Yeh wo amount hai jo parties ko dena hai (unka positive balance)
$stmt = $pdo->query("
    SELECT SUM(balance_after) as total_payable 
    FROM (
        SELECT party_id, balance_after
        FROM party_ledger 
        WHERE currency = 'INR' 
        AND balance_after > 0
        AND id IN (
            SELECT MAX(id) 
            FROM party_ledger 
            WHERE currency = 'INR' 
            GROUP BY party_id
        )
    ) as latest_balances
");
$row = $stmt->fetch();
$total_payable = $row['total_payable'] ?? 0;

// 7. Pending Receivables (Parties ko dena hai - Negative balance)
$stmt = $pdo->query("
    SELECT 
        SUM(balance_after) as total_pending,
        GROUP_CONCAT(CONCAT(p.name, ': ₹', ABS(balance_after)) SEPARATOR ', ') as party_details
    FROM (
        SELECT pl.party_id, pl.balance_after
        FROM party_ledger pl
        WHERE pl.currency = 'INR' 
        AND pl.balance_after < 0
        AND pl.id IN (
            SELECT MAX(id) 
            FROM party_ledger 
            WHERE currency = 'INR' 
            GROUP BY party_id
        )
    ) as latest_balances
    LEFT JOIN parties p ON latest_balances.party_id = p.id
");
$row = $stmt->fetch();
$total_pending_receivable = abs($row['total_pending'] ?? 0);
$pending_details = $row['party_details'] ?? '';

// 8. Total Funds
$total_funds = $total_wallet + $total_liquidity_value + $total_external;
$grand_total = $total_funds + $total_udhar + $total_pending_receivable;

// 9. Total Profit
$total_profit = getTotalProfit($pdo);
$today_profit = getTodayProfit($pdo);

// 10. Exchange Rates
$rates = getLatestRates($pdo);

// 11. Recent Trades (5)
$stmt = $pdo->query("
    SELECT t.*, 
           sp.name as sell_party_name,
           bp.name as buy_party_name
    FROM trades t
    LEFT JOIN parties sp ON t.sell_party_id = sp.id
    LEFT JOIN parties bp ON t.buy_party_id = bp.id
    ORDER BY t.trade_date DESC, t.id DESC 
    LIMIT 5
");
$recent_trades = $stmt->fetchAll();

// 12. Total Trades Count
$stmt = $pdo->query("SELECT COUNT(*) as total FROM trades");
$total_trades = $stmt->fetch()['total'] ?? 0;

// 13. Pending Trades Count
$stmt = $pdo->query("SELECT COUNT(*) as total FROM trades WHERE payment_status NOT IN ('full_settled', 'overpaid')");
$pending_trades = $stmt->fetch()['total'] ?? 0;

// 14. Total Assets
$total_assets = $total_wallet + $total_liquidity_value + $total_external;
$net_worth = $total_assets - $total_pending_receivable;
?>

<div class="container">
    <div class="page-title" style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; flex-wrap:wrap;">
        <h1 style="color:#2c3e50;">📊 Dashboard</h1>
        <div style="display:flex; gap:10px; flex-wrap:wrap;">
            <a href="wallet.php" class="btn btn-info">💰 Wallet</a>
            <a href="liquidity.php" class="btn btn-warning">📦 Liquidity</a>
            <a href="funds.php" class="btn btn-success">💰 Funds</a>
            <a href="add_trade.php" class="btn btn-primary">➕ Add Trade</a>
        </div>
    </div>
    
    <!-- ============================================ -->
    <!-- STATS GRID - 8 BOXES -->
    <!-- ============================================ -->
    <div style="display:grid; grid-template-columns:repeat(4, 1fr); gap:15px; margin-bottom:25px;">
        
        <!-- Box 1: EasyPay -->
        <div style="background:white; padding:15px 18px; border-radius:10px; box-shadow:0 2px 8px rgba(0,0,0,0.06); border-left:4px solid #f39c12;">
            <div style="display:flex; align-items:center; gap:8px; margin-bottom:3px;">
                <span style="font-size:18px;">📱</span>
                <span style="font-size:11px; color:#888; font-weight:600; text-transform:uppercase;">EasyPay Balance</span>
            </div>
            <div style="font-size:18px; font-weight:bold; color:#f39c12;">₹<?php echo number_format($easypay_balance, 2); ?></div>
        </div>
        
        <!-- Box 2: Bank -->
        <div style="background:white; padding:15px 18px; border-radius:10px; box-shadow:0 2px 8px rgba(0,0,0,0.06); border-left:4px solid #2ecc71;">
            <div style="display:flex; align-items:center; gap:8px; margin-bottom:3px;">
                <span style="font-size:18px;">🏦</span>
                <span style="font-size:11px; color:#888; font-weight:600; text-transform:uppercase;">Bank Balance</span>
            </div>
            <div style="font-size:18px; font-weight:bold; color:#2ecc71;">₹<?php echo number_format($bank_balance, 2); ?></div>
        </div>
        
        <!-- Box 3: Total Wallet -->
        <div style="background:white; padding:15px 18px; border-radius:10px; box-shadow:0 2px 8px rgba(0,0,0,0.06); border-left:4px solid #3498db;">
            <div style="display:flex; align-items:center; gap:8px; margin-bottom:3px;">
                <span style="font-size:18px;">💰</span>
                <span style="font-size:11px; color:#888; font-weight:600; text-transform:uppercase;">Total Wallet</span>
            </div>
            <div style="font-size:18px; font-weight:bold; color:#3498db;">₹<?php echo number_format($total_wallet, 2); ?></div>
        </div>
        
        <!-- Box 4: Liquidity -->
        <div style="background:white; padding:15px 18px; border-radius:10px; box-shadow:0 2px 8px rgba(0,0,0,0.06); border-left:4px solid #9b59b6;">
            <div style="display:flex; align-items:center; gap:8px; margin-bottom:3px;">
                <span style="font-size:18px;">📦</span>
                <span style="font-size:11px; color:#888; font-weight:600; text-transform:uppercase;">Liquidity Value</span>
            </div>
            <div style="font-size:18px; font-weight:bold; color:#9b59b6;">₹<?php echo number_format($total_liquidity_value, 2); ?></div>
            <div style="font-size:11px; color:#999;"><?php echo number_format($total_usdt, 2); ?> USDT</div>
        </div>
        
        <!-- Box 5: External Funds -->
        <div style="background:white; padding:15px 18px; border-radius:10px; box-shadow:0 2px 8px rgba(0,0,0,0.06); border-left:4px solid #f39c12;">
            <div style="display:flex; align-items:center; gap:8px; margin-bottom:3px;">
                <span style="font-size:18px;">📱</span>
                <span style="font-size:11px; color:#888; font-weight:600; text-transform:uppercase;">External Funds</span>
            </div>
            <div style="font-size:18px; font-weight:bold; color:#f39c12;">₹<?php echo number_format($total_external, 2); ?></div>
            <div style="font-size:11px; color:#999;">Other accounts</div>
        </div>
        
        <!-- Box 6: UDHAR -->
        <div style="background:white; padding:15px 18px; border-radius:10px; box-shadow:0 2px 8px rgba(0,0,0,0.06); border-left:4px solid #e74c3c;">
            <div style="display:flex; align-items:center; gap:8px; margin-bottom:3px;">
                <span style="font-size:18px;">📊</span>
                <span style="font-size:11px; color:#888; font-weight:600; text-transform:uppercase;">Total UDHAR</span>
            </div>
            <div style="font-size:18px; font-weight:bold; color:#e74c3c;">₹<?php echo number_format($total_udhar, 2); ?></div>
            <div style="font-size:11px; color:#999;">Personal loans</div>
        </div>
        
        <!-- Box 7: P&L -->
        <div style="background:white; padding:15px 18px; border-radius:10px; box-shadow:0 2px 8px rgba(0,0,0,0.06); border-left:4px solid #27ae60;">
            <div style="display:flex; align-items:center; gap:8px; margin-bottom:3px;">
                <span style="font-size:18px;">📈</span>
                <span style="font-size:11px; color:#888; font-weight:600; text-transform:uppercase;">Total P&L</span>
            </div>
            <div style="font-size:18px; font-weight:bold; <?php echo $total_profit >= 0 ? 'color:#27ae60;' : 'color:#e74c3c;'; ?>">
                ₹<?php echo number_format($total_profit, 2); ?>
            </div>
        </div>
        
        <!-- Box 8: Grand Total -->
        <div style="background:linear-gradient(135deg, #2c3e50, #1a2332); padding:15px 18px; border-radius:10px; box-shadow:0 2px 8px rgba(0,0,0,0.15); border-left:4px solid #f1c40f;">
            <div style="display:flex; align-items:center; gap:8px; margin-bottom:3px;">
                <span style="font-size:18px;">🌟</span>
                <span style="font-size:11px; color:rgba(255,255,255,0.6); font-weight:600; text-transform:uppercase;">Grand Total</span>
            </div>
            <div style="font-size:20px; font-weight:bold; color:#f1c40f;">₹<?php echo number_format($grand_total, 2); ?></div>
            <div style="font-size:10px; color:rgba(255,255,255,0.5);">All Funds + UDHAR + Pending</div>
        </div>
        
    </div>
    
    <!-- ============================================ -->
    <!-- PENDING RECEIVABLES - Small Display -->
    <!-- ============================================ -->
    <?php if($total_pending_receivable > 0): ?>
    <div style="background:#fff3cd; padding:12px 20px; border-radius:8px; border:1px solid #ffeeba; margin-bottom:20px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap;">
        <div>
            <span style="font-weight:bold; color:#856404;">⏳ Pending Receivables:</span>
            <span style="color:#e74c3c; font-weight:bold; font-size:16px;">₹<?php echo number_format($total_pending_receivable, 2); ?></span>
            <span style="color:#856404; font-size:13px; margin-left:10px;">(To be received from parties)</span>
        </div>
        <div style="font-size:12px; color:#856404;">
            <?php 
            $details_array = explode(', ', $pending_details);
            $limited_details = array_slice($details_array, 0, 3);
            echo implode(', ', $limited_details);
            if(count($details_array) > 3) {
                echo ' and ' . (count($details_array) - 3) . ' more';
            }
            ?>
        </div>
        <a href="report_pending.php" style="color:#856404; font-weight:bold; text-decoration:underline; font-size:13px;">View All →</a>
    </div>
    <?php endif; ?>
    
    <!-- ============================================ -->
    <!-- FUND SUMMARY ROW - 2 BIG BOXES -->
    <!-- ============================================ -->
    <div style="display:grid; grid-template-columns:1fr 1fr; gap:15px; margin-bottom:25px;">
        
        <!-- Total Funds Box -->
        <div style="background:linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding:18px 22px; border-radius:10px; color:white;">
            <div style="font-size:13px; opacity:0.8; text-transform:uppercase; letter-spacing:0.5px;">💰 Total Funds</div>
            <div style="font-size:26px; font-weight:bold; margin:5px 0;">₹<?php echo number_format($total_funds, 2); ?></div>
            <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:8px; font-size:12px; opacity:0.85; margin-top:5px;">
                <div>🏦 Wallet: ₹<?php echo number_format($total_wallet, 2); ?></div>
                <div>📦 Liquidity: ₹<?php echo number_format($total_liquidity_value, 2); ?></div>
                <div>📱 External: ₹<?php echo number_format($total_external, 2); ?></div>
            </div>
        </div>
        
        <!-- Grand Total Box -->
        <div style="background:linear-gradient(135deg, #f093fb 0%, #f5576c 100%); padding:18px 22px; border-radius:10px; color:white;">
            <div style="font-size:13px; opacity:0.8; text-transform:uppercase; letter-spacing:0.5px;">📊 Grand Total</div>
            <div style="font-size:26px; font-weight:bold; margin:5px 0;">₹<?php echo number_format($grand_total, 2); ?></div>
            <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:8px; font-size:12px; opacity:0.85; margin-top:5px;">
                <div>💰 Funds: ₹<?php echo number_format($total_funds, 2); ?></div>
                <div>📊 UDHAR: ₹<?php echo number_format($total_udhar, 2); ?></div>
                <div>⏳ Pending: ₹<?php echo number_format($total_pending_receivable, 2); ?></div>
            </div>
        </div>
        
    </div>
    
    <!-- ============================================ -->
    <!-- EXCHANGE RATES & QUICK ACTIONS -->
    <!-- ============================================ -->
    <div style="display:grid; grid-template-columns:1fr 1fr; gap:15px; margin-bottom:25px;">
        
        <!-- Exchange Rates -->
        <div style="background:white; padding:18px 20px; border-radius:10px; box-shadow:0 2px 8px rgba(0,0,0,0.06);">
            <h3 style="margin-bottom:12px; font-size:15px; color:#2c3e50;">📈 Exchange Rates</h3>
            <table style="width:100%; border-collapse:collapse; font-size:14px;">
                <tr style="border-bottom:1px solid #f0f0f0;">
                    <td style="padding:6px 0; font-weight:600;">CoinDCX</td>
                    <td style="padding:6px 0; text-align:right;">₹<?php echo number_format($rates['coindcx'], 2); ?></td>
                </tr>
                <tr style="border-bottom:1px solid #f0f0f0;">
                    <td style="padding:6px 0; font-weight:600;">CoinSwitch</td>
                    <td style="padding:6px 0; text-align:right;">₹<?php echo number_format($rates['coinswitch'], 2); ?></td>
                </tr>
                <tr style="border-bottom:1px solid #f0f0f0;">
                    <td style="padding:6px 0; font-weight:600;">Spread</td>
                    <td style="padding:6px 0; text-align:right; <?php echo ($rates['coinswitch'] - $rates['coindcx']) > 0 ? 'color:#27ae60;' : 'color:#e74c3c;'; ?>">
                        ₹<?php echo number_format($rates['coinswitch'] - $rates['coindcx'], 2); ?>
                    </td>
                </tr>
                <tr style="border-bottom:1px solid #f0f0f0;">
                    <td style="padding:6px 0; font-weight:600;">Today's P&L</td>
                    <td style="padding:6px 0; text-align:right; <?php echo $today_profit >= 0 ? 'color:#27ae60;' : 'color:#e74c3c;'; ?>">
                        ₹<?php echo number_format($today_profit, 2); ?>
                    </td>
                </tr>
                <tr>
                    <td style="padding:6px 0; font-weight:600;">Pending Trades</td>
                    <td style="padding:6px 0; text-align:right; color:#f39c12;"><?php echo $pending_trades; ?></td>
                </tr>
                <tr>
                    <td style="padding:6px 0; font-weight:600;">Total Trades</td>
                    <td style="padding:6px 0; text-align:right;"><?php echo $total_trades; ?></td>
                </tr>
            </table>
        </div>
        
        <!-- Quick Actions -->
        <div style="background:white; padding:18px 20px; border-radius:10px; box-shadow:0 2px 8px rgba(0,0,0,0.06);">
            <h3 style="margin-bottom:12px; font-size:15px; color:#2c3e50;">⚡ Quick Actions</h3>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px;">
                <a href="add_trade.php" style="display:block; padding:10px; text-align:center; background:#3498db; color:white; border-radius:6px; text-decoration:none; font-weight:500; font-size:13px;">➕ Add Trade</a>
                <a href="add_party.php" style="display:block; padding:10px; text-align:center; background:#2ecc71; color:white; border-radius:6px; text-decoration:none; font-weight:500; font-size:13px;">👤 Add Party</a>
                <a href="rates.php" style="display:block; padding:10px; text-align:center; background:#f39c12; color:white; border-radius:6px; text-decoration:none; font-weight:500; font-size:13px;">📈 Enter Rate</a>
                <a href="trades.php" style="display:block; padding:10px; text-align:center; background:#1abc9c; color:white; border-radius:6px; text-decoration:none; font-weight:500; font-size:13px;">📋 All Trades</a>
                <a href="add_liquidity.php" style="display:block; padding:10px; text-align:center; background:#95a5a6; color:white; border-radius:6px; text-decoration:none; font-weight:500; font-size:13px;">📦 Add Liquidity</a>
                <a href="wallet.php" style="display:block; padding:10px; text-align:center; background:#95a5a6; color:white; border-radius:6px; text-decoration:none; font-weight:500; font-size:13px;">💰 Wallet</a>
                <a href="funds.php" style="display:block; padding:10px; text-align:center; background:#8e44ad; color:white; border-radius:6px; text-decoration:none; font-weight:500; font-size:13px; grid-column: span 2;">💰 Fund Management</a>
            </div>
        </div>
        
    </div>
    
    <!-- ============================================ -->
    <!-- RECENT TRADES -->
    <!-- ============================================ -->
    <div style="background:white; padding:18px 20px; border-radius:10px; box-shadow:0 2px 8px rgba(0,0,0,0.06);">
        <h3 style="margin-bottom:12px; font-size:15px; color:#2c3e50;">📋 Recent Trades</h3>
        <div style="overflow-x:auto;">
            <table style="width:100%; border-collapse:collapse; font-size:13px;">
                <thead>
                    <tr style="background:#f8f9fa; border-bottom:2px solid #e9ecef;">
                        <th style="padding:8px 10px; text-align:left;">Trade No</th>
                        <th style="padding:8px 10px; text-align:left;">Buy Party</th>
                        <th style="padding:8px 10px; text-align:left;">Sell Party</th>
                        <th style="padding:8px 10px; text-align:left;">USDT</th>
                        <th style="padding:8px 10px; text-align:left;">P&L</th>
                        <th style="padding:8px 10px; text-align:left;">Received</th>
                        <th style="padding:8px 10px; text-align:left;">Pending</th>
                        <th style="padding:8px 10px; text-align:left;">Status</th>
                        <th style="padding:8px 10px; text-align:left;">Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php if(count($recent_trades) == 0): ?>
                    <tr>
                        <td colspan="9" style="padding:30px; text-align:center;">
                            <span style="font-size:18px;">📭</span><br>
                            <strong>No trades yet</strong><br>
                            <a href="add_trade.php" style="color:#3498db;">Add one now</a>
                        </td>
                    </tr>
                <?php else: ?>
                <?php foreach($recent_trades as $t): 
                    $pending_inr = floatval($t['sell_amount'] ?? 0) - floatval($t['total_received_inr'] ?? 0);
                    
                    if($pending_inr < 0) {
                        $status = 'overpaid';
                    } elseif($pending_inr == 0) {
                        $status = 'full_settled';
                    } elseif(floatval($t['total_received_inr'] ?? 0) > 0) {
                        $status = 'partial';
                    } else {
                        $status = 'no_payment';
                    }
                ?>
                <tr style="border-bottom:1px solid #f0f0f0;">
                    <td style="padding:8px 10px;"><strong><?php echo htmlspecialchars($t['trade_no'] ?? ''); ?></strong></td>
                    <td style="padding:8px 10px;"><?php echo htmlspecialchars($t['buy_party_name'] ?? 'N/A'); ?></td>
                    <td style="padding:8px 10px;"><?php echo htmlspecialchars($t['sell_party_name'] ?? 'N/A'); ?></td>
                    <td style="padding:8px 10px;"><?php echo number_format(floatval($t['usdt_quantity'] ?? 0), 2); ?></td>
                    <td style="padding:8px 10px; <?php echo (floatval($t['profit_loss'] ?? 0) >= 0) ? 'color:#27ae60;' : 'color:#e74c3c;'; ?>">
                        ₹<?php echo number_format(floatval($t['profit_loss'] ?? 0), 2); ?>
                    </td>
                    <td style="padding:8px 10px;">₹<?php echo number_format(floatval($t['total_received_inr'] ?? 0), 2); ?></td>
                    <td style="padding:8px 10px; color:#f39c12;">₹<?php echo number_format($pending_inr, 2); ?></td>
                    <td style="padding:8px 10px;">
                        <?php echo getStatusBadgeHtml($status); ?>
                    </td>
                    <td style="padding:8px 10px;">
                        <a href="view_trade.php?id=<?php echo $t['id']; ?>" style="display:inline-block; padding:4px 12px; background:#1abc9c; color:white; border-radius:4px; text-decoration:none; font-size:12px;">View</a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>