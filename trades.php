<?php 
error_reporting(E_ALL);
ini_set('display_errors', 1);
include 'db.php'; 
include 'functions.php'; 
include 'header.php'; 

// Get all trades with complete details
try {
    $stmt = $pdo->query("
        SELECT t.*, 
               bp.name as buy_name, 
               sp.name as sell_name,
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
        ORDER BY t.trade_date DESC, t.id DESC
    ");
    $trades = $stmt->fetchAll();
} catch(PDOException $e) {
    $trades = [];
}
?>

<div class="container">
    <div class="page-title">
        <h2>📊 All Trades</h2>
        <a href="add_trade.php" class="btn btn-success">+ Add Trade</a>
    </div>
    
    <?php if(isset($_GET['msg'])): ?>
        <div class="alert alert-success">✅ <?php echo htmlspecialchars($_GET['msg']); ?></div>
    <?php endif; ?>
    <?php if(isset($_GET['error'])): ?>
        <div class="alert alert-danger">❌ <?php echo htmlspecialchars($_GET['error']); ?></div>
    <?php endif; ?>
    
    <div class="card">
        <div class="table-responsive">
            <table class="table table-striped" style="font-size:13px;">
                <thead>
                    <tr>
                        <th>Trade No</th>
                        <th>Date</th>
                        <th>Liquidity<br>Source</th>
                        <th>Buy<br>Rate</th>
                        <th>Buy<br>Amount</th>
                        <th>Wallet<br>Used</th>
                        <th>Sell Party</th>
                        <th>Sell<br>Rate</th>
                        <th>Sell<br>Amount</th>
                        <th>USDT</th>
                        <th>P&L</th>
                        <th>Received</th>
                        <th>Pending</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if(count($trades) == 0): ?>
                    <tr>
                        <td colspan="15" class="text-center" style="padding:30px;">
                            <span style="font-size:18px;">📭</span><br>
                            <strong>No trades yet</strong><br>
                            <a href="add_trade.php">Add one now</a>
                        </td>
                    </tr>
                <?php else: ?>
                <?php foreach($trades as $t): 
                    // Calculate correct status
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
                    
                    // Check if fully paid
                    $is_fully_paid = ($status == 'full_settled' || $status == 'overpaid');
                    
                    // Get liquidity details
                    $liquidity_source = strtoupper($t['liquidity_source'] ?? 'N/A');
                    $liquidity_rate = floatval($t['liquidity_buy_rate'] ?? 0);
                    $liquidity_wallet = strtoupper($t['liquidity_wallet'] ?? 'N/A');
                    $buy_amount = floatval($t['buy_amount'] ?? 0);
                    $sell_amount = floatval($t['sell_amount'] ?? 0);
                    $sell_rate = floatval($t['sell_rate'] ?? 0);
                    $usdt_qty = floatval($t['usdt_quantity'] ?? 0);
                    $profit_loss = floatval($t['profit_loss'] ?? 0);
                    $total_received = floatval($t['total_received_inr'] ?? 0);
                ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($t['trade_no'] ?? ''); ?></strong></td>
                    <td><?php echo htmlspecialchars($t['trade_date'] ?? ''); ?></td>
                    <td>
                        <strong><?php echo $liquidity_source; ?></strong>
                        <?php if($liquidity_rate > 0): ?>
                            <br><small style="color:#888;">@ ₹<?php echo number_format($liquidity_rate, 2); ?></small>
                        <?php endif; ?>
                    </td>
                    <td>₹<?php echo number_format($t['buy_rate'] ?? 0, 2); ?></td>
                    <td>₹<?php echo number_format($buy_amount, 2); ?></td>
                    <td><span style="text-transform:uppercase; font-weight:600; color:#3498db;"><?php echo $liquidity_wallet; ?></span></td>
                    <td>
                        <strong><?php echo htmlspecialchars($t['sell_name'] ?? 'N/A'); ?></strong>
                        <br><small style="color:#888;"><?php echo ucfirst(htmlspecialchars($t['sell_dest_type'] ?? '')); ?></small>
                    </td>
                    <td>₹<?php echo number_format($sell_rate, 2); ?></td>
                    <td>₹<?php echo number_format($sell_amount, 2); ?></td>
                    <td><?php echo number_format($usdt_qty, 2); ?></td>
                    <td class="<?php echo $profit_loss >= 0 ? 'profit' : 'loss'; ?>">
                        ₹<?php echo number_format($profit_loss, 2); ?>
                        <br><small style="color:#888;"><?php echo number_format(floatval($t['profit_percent'] ?? 0), 2); ?>%</small>
                    </td>
                    <td>₹<?php echo number_format($total_received, 2); ?></td>
                    <td class="text-warning">₹<?php echo number_format($pending_inr, 2); ?></td>
                    <td>
                        <?php echo getStatusBadgeHtml($status); ?>
                    </td>
                    <td>
                        <div class="action-buttons">
                            <a href="view_trade.php?id=<?php echo $t['id']; ?>" class="btn btn-info btn-sm">View</a>
                            <?php if(!$is_fully_paid): ?>
                                <a href="add_payment.php?trade_id=<?php echo $t['id']; ?>" class="btn btn-primary btn-sm">💳 Pay</a>
                            <?php else: ?>
                                <span style="font-size:11px; color:#27ae60; font-weight:bold;">✅ Paid</span>
                            <?php endif; ?>
                        </div>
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