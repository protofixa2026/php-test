<?php include 'db.php'; include 'functions.php'; include 'header.php';

$stmt = $pdo->query("
    SELECT p.id, p.name, p.party_code,
           COUNT(DISTINCT t.id) as total_trades,
           SUM(t.usdt_quantity) as total_usdt,
           SUM(t.profit_loss) as total_profit,
           SUM(t.total_received_inr) as total_received,
           SUM(t.pending_inr) as total_pending
    FROM parties p
    LEFT JOIN trades t ON p.id = t.sell_party_id OR p.id = t.buy_party_id
    GROUP BY p.id
    ORDER BY total_profit DESC
");
$parties = $stmt->fetchAll();
?>

<div class="container">
    <div class="page-title">
        <h2>👤 Party-wise Report</h2>
    </div>
    
    <div class="card">
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Party</th>
                        <th>Code</th>
                        <th>Trades</th>
                        <th>USDT</th>
                        <th>Received</th>
                        <th>Pending</th>
                        <th>P&L</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach($parties as $p): ?>
                <tr>
                    <td><strong><?php echo $p['name']; ?></strong></td>
                    <td><?php echo $p['party_code']; ?></td>
                    <td><?php echo $p['total_trades'] ?? 0; ?></td>
                    <td><?php echo number_format($p['total_usdt'] ?? 0, 2); ?></td>
                    <td>₹<?php echo number_format($p['total_received'] ?? 0, 2); ?></td>
                    <td class="text-warning">₹<?php echo number_format($p['total_pending'] ?? 0, 2); ?></td>
                    <td class="<?php echo ($p['total_profit'] ?? 0) >= 0 ? 'profit' : 'loss'; ?>">
                        ₹<?php echo number_format($p['total_profit'] ?? 0, 2); ?>
                    </td>
                    <td>
                        <a href="party_ledger.php?party_id=<?php echo $p['id']; ?>" class="btn btn-info btn-sm">Ledger</a>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>