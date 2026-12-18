<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include 'db.php';
include 'functions.php';
include 'header.php';

$date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');

// Get trades for selected date
try {
    $stmt = $pdo->prepare("
        SELECT t.*, 
               bp.name as buy_party_name, 
               sp.name as sell_party_name 
        FROM trades t
        LEFT JOIN parties bp ON t.buy_party_id = bp.id
        LEFT JOIN parties sp ON t.sell_party_id = sp.id
        WHERE t.trade_date = ?
        ORDER BY t.id DESC
    ");
    $stmt->execute([$date]);
    $trades = $stmt->fetchAll();
} catch(PDOException $e) {
    $trades = [];
}

// Calculate totals
$total_profit = 0;
$total_usdt = 0;
$total_received = 0;
foreach($trades as $t) {
    $total_profit += floatval($t['profit_loss'] ?? 0);
    $total_usdt += floatval($t['usdt_quantity'] ?? 0);
    $total_received += floatval($t['total_received_inr'] ?? 0);
}

// Get available dates for dropdown
try {
    $stmt = $pdo->query("SELECT DISTINCT trade_date FROM trades ORDER BY trade_date DESC LIMIT 30");
    $dates = $stmt->fetchAll();
} catch(PDOException $e) {
    $dates = [];
}
?>

<div class="container">
    <div class="page-title">
        <h2>📊 Daily P&L Report</h2>
    </div>
    
    <!-- Filter -->
    <div class="filter-bar card">
        <form method="GET" class="form-row">
            <div class="form-group">
                <label>Select Date</label>
                <input type="date" name="date" value="<?php echo $date; ?>">
            </div>
            <div class="form-group" style="align-self:flex-end;">
                <button type="submit" class="btn btn-primary">View Report</button>
                <a href="report_daily.php" class="btn btn-secondary">Today</a>
            </div>
        </form>
    </div>
    
    <!-- Summary Cards -->
    <div class="stats-grid">
        <div class="stat-card" style="border-left:4px solid #27ae60;">
            <div class="stat-icon">📈</div>
            <div class="stat-info">
                <label>Total P&L</label>
                <span class="<?php echo $total_profit >= 0 ? 'profit' : 'loss'; ?>">
                    ₹<?php echo number_format($total_profit, 2); ?>
                </span>
            </div>
        </div>
        <div class="stat-card" style="border-left:4px solid #3498db;">
            <div class="stat-icon">🪙</div>
            <div class="stat-info">
                <label>Total USDT Traded</label>
                <span><?php echo number_format($total_usdt, 2); ?></span>
            </div>
        </div>
        <div class="stat-card" style="border-left:4px solid #f39c12;">
            <div class="stat-icon">💰</div>
            <div class="stat-info">
                <label>Total Received</label>
                <span>₹<?php echo number_format($total_received, 2); ?></span>
            </div>
        </div>
        <div class="stat-card" style="border-left:4px solid #e74c3c;">
            <div class="stat-icon">📊</div>
            <div class="stat-info">
                <label>Total Trades</label>
                <span><?php echo count($trades); ?></span>
            </div>
        </div>
    </div>
    
    <!-- Trades Table -->
    <div class="card">
        <h3>📋 Trade Details</h3>
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Trade No</th>
                        <th>Buy Party</th>
                        <th>Sell Party</th>
                        <th>USDT</th>
                        <th>Buy Rate</th>
                        <th>Sell Rate</th>
                        <th>P&L</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php if(count($trades) == 0): ?>
                    <tr>
                        <td colspan="8" class="text-center" style="padding:30px;">
                            <span style="font-size:18px;">📭</span><br>
                            <strong>No trades found for this date</strong>
                        </td>
                    </tr>
                <?php else: ?>
                <?php foreach($trades as $t): ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($t['trade_no'] ?? ''); ?></strong></td>
                    <td><?php echo htmlspecialchars($t['buy_party_name'] ?? 'N/A'); ?></td>
                    <td><?php echo htmlspecialchars($t['sell_party_name'] ?? 'N/A'); ?></td>
                    <td><?php echo number_format(floatval($t['usdt_quantity'] ?? 0), 2); ?></td>
                    <td>₹<?php echo number_format(floatval($t['buy_rate'] ?? 0), 2); ?></td>
                    <td>₹<?php echo number_format(floatval($t['sell_rate'] ?? 0), 2); ?></td>
                    <td class="<?php echo (floatval($t['profit_loss'] ?? 0) >= 0) ? 'profit' : 'loss'; ?>">
                        ₹<?php echo number_format(floatval($t['profit_loss'] ?? 0), 2); ?>
                    </td>
                    <td>
                        <?php 
                        $status = getTradeStatus($t);
                        echo getStatusBadgeHtml($status);
                        ?>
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