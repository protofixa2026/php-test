<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include 'db.php';
include 'functions.php';
include 'header.php';

$party_id = isset($_GET['party_id']) ? intval($_GET['party_id']) : 0;

if($party_id == 0) {
    header("Location: parties.php?error=No party selected");
    exit();
}

$stmt = $pdo->prepare("SELECT * FROM parties WHERE id = ?");
$stmt->execute([$party_id]);
$party = $stmt->fetch();

if(!$party) {
    header("Location: parties.php?error=Party not found");
    exit();
}

// Get ALL ledger entries - Distinct to avoid duplicates
$stmt = $pdo->prepare("
    SELECT 
        id,
        party_id,
        trade_id,
        type,
        amount,
        currency,
        balance_after,
        transaction_date,
        notes,
        created_at
    FROM party_ledger 
    WHERE party_id = ? 
    GROUP BY id
    ORDER BY transaction_date DESC, id DESC
");
$stmt->execute([$party_id]);
$ledger = $stmt->fetchAll();

// Get INR balance
$inr_balance = getPartyBalance($pdo, $party_id, 'INR');
$usdt_balance = getPartyBalance($pdo, $party_id, 'USDT');

// Get wallet transactions for this party
$stmt = $pdo->prepare("
    SELECT * FROM wallet_transactions 
    WHERE reference_id = ? 
    ORDER BY transaction_date DESC, id DESC
");
$stmt->execute([$party_id]);
$wallet_txns = $stmt->fetchAll();

// Get trade stats
$stmt = $pdo->prepare("SELECT COUNT(*) as total_trades, SUM(profit_loss) as total_profit FROM trades WHERE buy_party_id = ? OR sell_party_id = ?");
$stmt->execute([$party_id, $party_id]);
$stats = $stmt->fetch();

// Calculate current balance correctly - sum of all ledger entries
$current_inr_balance = 0;
foreach($ledger as $l) {
    if($l['currency'] == 'INR') {
        if($l['type'] == 'credit') {
            $current_inr_balance += floatval($l['amount']);
        } else {
            $current_inr_balance -= floatval($l['amount']);
        }
    }
}

$current_usdt_balance = 0;
foreach($ledger as $l) {
    if($l['currency'] == 'USDT') {
        if($l['type'] == 'credit') {
            $current_usdt_balance += floatval($l['amount']);
        } else {
            $current_usdt_balance -= floatval($l['amount']);
        }
    }
}
?>

<div class="container">
    <div class="page-title">
        <h2>📒 Party Ledger: <?php echo htmlspecialchars($party['name']); ?></h2>
        <div>
            <a href="parties.php" class="btn btn-secondary">⬅️ Back</a>
            <a href="wallet.php?party_id=<?php echo $party_id; ?>" class="btn btn-info">💰 Wallet</a>
        </div>
    </div>
    
    <!-- Balance Summary -->
    <div class="stats-grid">
        <div class="stat-card" style="border-left:4px solid #27ae60;">
            <div class="stat-icon">💰</div>
            <div class="stat-info">
                <label>INR Balance</label>
                <span class="<?php echo $current_inr_balance >= 0 ? 'profit' : 'loss'; ?>">
                    ₹<?php echo number_format($current_inr_balance, 2); ?>
                </span>
            </div>
        </div>
        <div class="stat-card" style="border-left:4px solid #3498db;">
            <div class="stat-icon">🪙</div>
            <div class="stat-info">
                <label>USDT Balance</label>
                <span class="<?php echo $current_usdt_balance >= 0 ? 'profit' : 'loss'; ?>">
                    <?php echo number_format($current_usdt_balance, 2); ?>
                </span>
            </div>
        </div>
        <div class="stat-card" style="border-left:4px solid #f39c12;">
            <div class="stat-icon">📊</div>
            <div class="stat-info">
                <label>Total Trades</label>
                <span><?php echo $stats['total_trades'] ?? 0; ?></span>
            </div>
        </div>
        <div class="stat-card" style="border-left:4px solid #e74c3c;">
            <div class="stat-icon">📈</div>
            <div class="stat-info">
                <label>Total P&L</label>
                <span class="<?php echo ($stats['total_profit'] ?? 0) >= 0 ? 'profit' : 'loss'; ?>">
                    ₹<?php echo number_format($stats['total_profit'] ?? 0, 2); ?>
                </span>
            </div>
        </div>
    </div>
    
    <!-- Wallet Transactions -->
    <?php if(count($wallet_txns) > 0): ?>
    <div class="card" style="border-left:4px solid #f39c12;">
        <h3>💰 Wallet Transactions (This Party)</h3>
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Wallet</th>
                        <th>Type</th>
                        <th>Amount</th>
                        <th>Balance After</th>
                        <th>Notes</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach($wallet_txns as $w): ?>
                <tr>
                    <td><?php echo date('d-M-Y', strtotime($w['transaction_date'])); ?></td>
                    <td><strong><?php echo ucfirst($w['wallet_type']); ?></strong></td>
                    <td>
                        <span class="badge <?php echo $w['type'] == 'credit' ? 'badge-advance_received' : 'badge-advance_given_usdt'; ?>">
                            <?php echo $w['type'] == 'credit' ? '📥 Credit' : '📤 Debit'; ?>
                        </span>
                    </td>
                    <td class="<?php echo $w['type'] == 'credit' ? 'profit' : 'loss'; ?>">
                        <?php echo $w['type'] == 'credit' ? '+' : '-'; ?>₹<?php echo number_format($w['amount'], 2); ?>
                    </td>
                    <td><strong>₹<?php echo number_format($w['balance_after'], 2); ?></strong></td>
                    <td><?php echo htmlspecialchars($w['notes']); ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Party Ledger -->
    <div class="card">
        <h3>📋 Party Ledger History</h3>
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Type</th>
                        <th>Amount</th>
                        <th>Currency</th>
                        <th>Balance After</th>
                        <th>Notes</th>
                        <th>Trade</th>
                    </tr>
                </thead>
                <tbody>
                <?php if(count($ledger) == 0): ?>
                    <tr>
                        <td colspan="7" class="text-center" style="padding:30px;">
                            <span style="font-size:18px;">📭</span><br>
                            <strong>No ledger entries found</strong>
                        </td>
                    </tr>
                <?php else: ?>
                <?php foreach($ledger as $l): ?>
                <tr>
                    <td><?php echo date('d-M-Y', strtotime($l['transaction_date'])); ?></td>
                    <td>
                        <span class="badge <?php echo $l['type'] == 'credit' ? 'badge-advance_received' : 'badge-advance_given_usdt'; ?>">
                            <?php echo $l['type'] == 'credit' ? '📥 Credit' : '📤 Debit'; ?>
                        </span>
                    </td>
                    <td class="<?php echo $l['type'] == 'credit' ? 'profit' : 'loss'; ?>">
                        <?php echo $l['type'] == 'credit' ? '+' : '-'; ?>
                        <?php echo number_format($l['amount'], 2); ?>
                    </td>
                    <td><strong><?php echo $l['currency']; ?></strong></td>
                    <td><strong><?php echo number_format($l['balance_after'], 2); ?></strong></td>
                    <td><?php echo htmlspecialchars($l['notes']); ?></td>
                    <td>
                        <?php if($l['trade_id']): ?>
                            <a href="view_trade.php?id=<?php echo $l['trade_id']; ?>" class="btn btn-info btn-sm">View</a>
                        <?php endif; ?>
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