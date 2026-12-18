<?php include 'db.php'; include 'functions.php'; include 'header.php';

$stmt = $pdo->query("
    SELECT source_type as exchange,
           COUNT(*) as total_trades,
           SUM(usdt_quantity) as total_usdt,
           SUM(source_amount) as total_buy,
           SUM(dest_amount) as total_sell,
           SUM(profit_loss) as total_profit
    FROM trades
    GROUP BY source_type
");
$exchanges = $stmt->fetchAll();

$stmt = $pdo->query("SELECT * FROM exchange_balances ORDER BY updated_date DESC LIMIT 2");
$balances = $stmt->fetchAll();
$balance_data = [];
foreach($balances as $b) {
    $balance_data[$b['exchange']] = $b;
}
?>

<div class="container">
    <div class="page-title">
        <h2>🏦 Exchange-wise Report</h2>
    </div>
    
    <div class="row">
        <div class="card">
            <h3>📊 Exchange Summary</h3>
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Exchange</th>
                            <th>Trades</th>
                            <th>USDT</th>
                            <th>Total Buy</th>
                            <th>Total Sell</th>
                            <th>P&L</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach($exchanges as $e): ?>
                    <tr>
                        <td><strong><?php echo strtoupper($e['exchange']); ?></strong></td>
                        <td><?php echo $e['total_trades']; ?></td>
                        <td><?php echo number_format($e['total_usdt'], 2); ?></td>
                        <td>₹<?php echo number_format($e['total_buy'], 2); ?></td>
                        <td>₹<?php echo number_format($e['total_sell'], 2); ?></td>
                        <td class="<?php echo $e['total_profit'] >= 0 ? 'profit' : 'loss'; ?>">
                            ₹<?php echo number_format($e['total_profit'], 2); ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <div class="card">
            <h3>💰 Current Balances</h3>
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr><th>Exchange</th><th>USDT</th><th>INR</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach($balance_data as $exchange => $data): ?>
                    <tr>
                        <td><strong><?php echo strtoupper($exchange); ?></strong></td>
                        <td><?php echo number_format($data['usdt_balance'] ?? 0, 2); ?></td>
                        <td>₹<?php echo number_format($data['inr_balance'] ?? 0, 2); ?></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>