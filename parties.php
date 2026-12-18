<?php 
error_reporting(E_ALL);
ini_set('display_errors', 1);
include 'db.php'; 
include 'functions.php'; 
include 'header.php'; 

// Get all parties with complete stats
try {
    $stmt = $pdo->query("
        SELECT 
            p.*,
            COUNT(DISTINCT t.id) as total_trades,
            SUM(t.usdt_quantity) as total_usdt,
            SUM(t.profit_loss) as total_profit,
            MAX(t.trade_date) as last_trade_date,
            (SELECT balance_after FROM party_ledger WHERE party_id = p.id AND currency = 'INR' ORDER BY id DESC LIMIT 1) as inr_balance,
            (SELECT balance_after FROM party_ledger WHERE party_id = p.id AND currency = 'USDT' ORDER BY id DESC LIMIT 1) as usdt_balance
        FROM parties p
        LEFT JOIN trades t ON p.id = t.sell_party_id OR p.id = t.buy_party_id
        GROUP BY p.id
        ORDER BY p.name
    ");
    $parties = $stmt->fetchAll();
} catch(PDOException $e) {
    $parties = [];
}

// Calculate totals
$total_parties = count($parties);
$total_inr_balance = 0;
$total_usdt_balance = 0;
$total_trades_all = 0;
$total_profit_all = 0;

foreach($parties as $p) {
    $total_inr_balance += floatval($p['inr_balance'] ?? 0);
    $total_usdt_balance += floatval($p['usdt_balance'] ?? 0);
    $total_trades_all += intval($p['total_trades'] ?? 0);
    $total_profit_all += floatval($p['total_profit'] ?? 0);
}
?>

<div class="container">
    <div class="page-title">
        <h2>👥 All Parties</h2>
        <a href="add_party.php" class="btn btn-success">+ Add New Party</a>
    </div>
    
    <?php if(isset($_GET['msg'])): ?>
        <div class="alert alert-success">✅ <?php echo htmlspecialchars($_GET['msg']); ?></div>
    <?php endif; ?>
    <?php if(isset($_GET['error'])): ?>
        <div class="alert alert-danger">❌ <?php echo htmlspecialchars($_GET['error']); ?></div>
    <?php endif; ?>
    
    <!-- ============================================ -->
    <!-- STATS SUMMARY -->
    <!-- ============================================ -->
    <div style="display:grid; grid-template-columns:repeat(5, 1fr); gap:15px; margin-bottom:25px;">
        <div style="background:white; padding:15px; border-radius:10px; box-shadow:0 2px 8px rgba(0,0,0,0.06); text-align:center; border-left:4px solid #3498db;">
            <div style="font-size:12px; color:#888;">Total Parties</div>
            <div style="font-size:22px; font-weight:bold; color:#3498db;"><?php echo $total_parties; ?></div>
        </div>
        <div style="background:white; padding:15px; border-radius:10px; box-shadow:0 2px 8px rgba(0,0,0,0.06); text-align:center; border-left:4px solid #27ae60;">
            <div style="font-size:12px; color:#888;">Total INR Balance</div>
            <div style="font-size:22px; font-weight:bold; color:#27ae60;">₹<?php echo number_format($total_inr_balance, 2); ?></div>
        </div>
        <div style="background:white; padding:15px; border-radius:10px; box-shadow:0 2px 8px rgba(0,0,0,0.06); text-align:center; border-left:4px solid #9b59b6;">
            <div style="font-size:12px; color:#888;">Total USDT Balance</div>
            <div style="font-size:22px; font-weight:bold; color:#9b59b6;"><?php echo number_format($total_usdt_balance, 2); ?></div>
        </div>
        <div style="background:white; padding:15px; border-radius:10px; box-shadow:0 2px 8px rgba(0,0,0,0.06); text-align:center; border-left:4px solid #f39c12;">
            <div style="font-size:12px; color:#888;">Total Trades</div>
            <div style="font-size:22px; font-weight:bold; color:#f39c12;"><?php echo $total_trades_all; ?></div>
        </div>
        <div style="background:white; padding:15px; border-radius:10px; box-shadow:0 2px 8px rgba(0,0,0,0.06); text-align:center; border-left:4px solid #e74c3c;">
            <div style="font-size:12px; color:#888;">Total P&L</div>
            <div style="font-size:22px; font-weight:bold; color:#e74c3c;">₹<?php echo number_format($total_profit_all, 2); ?></div>
        </div>
    </div>
    
    <!-- ============================================ -->
    <!-- PARTIES TABLE -->
    <!-- ============================================ -->
    <div class="card">
        <div class="table-responsive">
            <table class="table table-striped" style="font-size:13px;">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Name</th>
                        <th>Type</th>
                        <th>Payment Mode</th>
                        <th>INR Balance</th>
                        <th>USDT Balance</th>
                        <th>Trades</th>
                        <th>P&L</th>
                        <th>Last Trade</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if(count($parties) == 0): ?>
                    <tr>
                        <td colspan="10" class="text-center" style="padding:30px;">
                            <span style="font-size:18px;">📭</span><br>
                            <strong>No parties found</strong><br>
                            <a href="add_party.php">Add one now</a>
                        </td>
                    </tr>
                <?php else: ?>
                <?php foreach($parties as $p): 
                    $inr_bal = floatval($p['inr_balance'] ?? 0);
                    $usdt_bal = floatval($p['usdt_balance'] ?? 0);
                    $profit = floatval($p['total_profit'] ?? 0);
                    $trades = intval($p['total_trades'] ?? 0);
                    $last_trade = $p['last_trade_date'] ?? 'Never';
                ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($p['party_code'] ?? ''); ?></strong></td>
                    <td>
                        <strong><?php echo htmlspecialchars($p['name'] ?? ''); ?></strong>
                        <br><small style="color:#888;"><?php echo htmlspecialchars($p['phone'] ?? 'N/A'); ?></small>
                    </td>
                    <td>
                        <span class="badge badge-info" style="background:#e8f4fd; color:#3498db; padding:3px 10px; border-radius:12px; font-size:11px;">
                            <?php echo ucfirst(htmlspecialchars($p['type'] ?? 'individual')); ?>
                        </span>
                    </td>
                    <td>
                        <span style="text-transform:uppercase; font-weight:600; color:#2c3e50;"><?php echo htmlspecialchars($p['payment_mode'] ?? 'bank'); ?></span>
                    </td>
                    <td>
                        <span style="<?php echo $inr_bal >= 0 ? 'color:#27ae60;' : 'color:#e74c3c;'; ?> font-weight:bold;">
                            ₹<?php echo number_format($inr_bal, 2); ?>
                        </span>
                        <?php if($inr_bal < 0): ?>
                            <br><small style="color:#e74c3c;">(Payable)</small>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span style="<?php echo $usdt_bal >= 0 ? 'color:#27ae60;' : 'color:#e74c3c;'; ?> font-weight:bold;">
                            <?php echo number_format($usdt_bal, 2); ?>
                        </span>
                    </td>
                    <td style="text-align:center; font-weight:bold;">
                        <?php echo $trades; ?>
                    </td>
                    <td class="<?php echo $profit >= 0 ? 'profit' : 'loss'; ?>">
                        ₹<?php echo number_format($profit, 2); ?>
                    </td>
                    <td style="font-size:12px;">
                        <?php 
                        if($last_trade != 'Never') {
                            $last_date = new DateTime($last_trade);
                            $now = new DateTime();
                            $diff = $now->diff($last_date);
                            echo date('d-m-Y', strtotime($last_trade));
                            if($diff->days <= 7) {
                                echo ' <span style="color:#27ae60; font-size:10px;">🟢 Recent</span>';
                            } elseif($diff->days <= 30) {
                                echo ' <span style="color:#f39c12; font-size:10px;">🟡 ' . $diff->days . 'd ago</span>';
                            } else {
                                echo ' <span style="color:#e74c3c; font-size:10px;">🔴 ' . $diff->days . 'd ago</span>';
                            }
                        } else {
                            echo '<span style="color:#888;">Never</span>';
                        }
                        ?>
                    </td>
                    <td>
                        <div class="action-buttons">
                            <a href="edit_party.php?id=<?php echo $p['id']; ?>" class="btn btn-warning btn-sm">✏️</a>
                            <a href="party_ledger.php?party_id=<?php echo $p['id']; ?>" class="btn btn-info btn-sm">📒</a>
                            <a href="delete_party.php?id=<?php echo $p['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this party?')">🗑️</a>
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