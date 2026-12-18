<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include 'db.php';
include 'functions.php';
include 'header.php';

try {
    $stmt = $pdo->query("
        SELECT t.*, 
               bp.name as buy_party_name, 
               sp.name as sell_party_name 
        FROM trades t
        LEFT JOIN parties bp ON t.buy_party_id = bp.id
        LEFT JOIN parties sp ON t.sell_party_id = sp.id
        WHERE t.payment_status NOT IN ('full_settled', 'overpaid') 
        ORDER BY t.trade_date DESC
    ");
    $trades = $stmt->fetchAll();
} catch(PDOException $e) {
    $trades = [];
}

$total_pending_inr = 0;
$total_pending_usdt = 0;
foreach($trades as $t) {
    $total_pending_inr += floatval($t['pending_inr'] ?? 0);
    $total_pending_usdt += floatval($t['pending_usdt'] ?? 0);
}
?>

<div class="container">
    <div class="page-title">
        <h2>⏳ Pending Report</h2>
    </div>
    
    <div class="stats-grid">
        <div class="stat-card" style="border-left:4px solid #f39c12;">
            <div class="stat-icon">💰</div>
            <div class="stat-info">
                <label>Total Pending INR</label>
                <span class="text-warning">₹<?php echo number_format($total_pending_inr, 2); ?></span>
            </div>
        </div>
        <div class="stat-card" style="border-left:4px solid #3498db;">
            <div class="stat-icon">🪙</div>
            <div class="stat-info">
                <label>Total Pending USDT</label>
                <span class="text-warning"><?php echo number_format($total_pending_usdt, 2); ?></span>
            </div>
        </div>
        <div class="stat-card" style="border-left:4px solid #e74c3c;">
            <div class="stat-icon">📊</div>
            <div class="stat-info">
                <label>Pending Trades</label>
                <span><?php echo count($trades); ?></span>
            </div>
        </div>
    </div>
    
    <div class="card">
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Trade No</th>
                        <th>Date</th>
                        <th>Sell Party</th>
                        <th>USDT</th>
                        <th>Total Amount</th>
                        <th>Received</th>
                        <th>Pending INR</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php if(count($trades) == 0): ?>
                    <tr>
                        <td colspan="9" class="text-center" style="padding:30px;">
                            <span style="font-size:18px;">✅</span><br>
                            <strong>No pending trades! All settled.</strong>
                        </td>
                    </tr>
                <?php else: ?>
                <?php foreach($trades as $t): 
                    // Calculate correct values with proper null checks
                    $usdt_qty = floatval($t['usdt_quantity'] ?? 0);
                    $sell_amount = floatval($t['sell_amount'] ?? 0);
                    $total_received = floatval($t['total_received_inr'] ?? 0);
                    $pending_inr = floatval($t['pending_inr'] ?? 0);
                    
                    // Determine correct status
                    if($pending_inr <= 0) {
                        $status = 'full_settled';
                    } elseif($total_received > 0) {
                        $status = 'partial';
                    } else {
                        $status = 'no_payment';
                    }
                ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($t['trade_no']); ?></strong></td>
                    <td><?php echo htmlspecialchars($t['trade_date']); ?></td>
                    <td><?php echo htmlspecialchars($t['sell_party_name'] ?? 'N/A'); ?></td>
                    <td><?php echo number_format($usdt_qty, 2); ?></td>
                    <td>₹<?php echo number_format($sell_amount, 2); ?></td>
                    <td>₹<?php echo number_format($total_received, 2); ?></td>
                    <td class="text-warning"><strong>₹<?php echo number_format($pending_inr, 2); ?></strong></td>
                    <td>
                        <?php 
                        // Use the calculated status
                        echo getStatusBadgeHtml($status);
                        ?>
                    </td>
                    <td>
                        <div class="action-buttons">
                            <a href="view_trade.php?id=<?php echo $t['id']; ?>" class="btn btn-info btn-sm">View</a>
                            <a href="add_payment.php?trade_id=<?php echo $t['id']; ?>" class="btn btn-primary btn-sm">💳 Pay</a>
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