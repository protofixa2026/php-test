<?php
// ============================================
// NO OUTPUT BEFORE THIS LINE - NOT EVEN SPACES
// ============================================
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start output buffering to catch any accidental output
ob_start();

include 'db.php';
include 'functions.php';

$trade_id = isset($_GET['trade_id']) ? intval($_GET['trade_id']) : 0;

if($trade_id == 0) {
    header("Location: trades.php?error=No trade selected");
    ob_end_flush();
    exit();
}

// Get trade details
$stmt = $pdo->prepare("
    SELECT t.*, 
           bp.name as buy_party_name, 
           sp.name as sell_party_name 
    FROM trades t
    LEFT JOIN parties bp ON t.buy_party_id = bp.id
    LEFT JOIN parties sp ON t.sell_party_id = sp.id
    WHERE t.id = ?
");
$stmt->execute([$trade_id]);
$trade = $stmt->fetch();

if(!$trade) {
    header("Location: trades.php?error=Trade not found");
    ob_end_flush();
    exit();
}

// Get all parties for dropdown
$parties = getParties($pdo);

// Get existing payments
try {
    $stmt = $pdo->prepare("SELECT * FROM trade_payments WHERE trade_id = ? ORDER BY transaction_date DESC");
    $stmt->execute([$trade_id]);
    $payments = $stmt->fetchAll();
} catch(PDOException $e) {
    $payments = [];
}

// Calculate totals
$total_received = 0;
$total_given = 0;
foreach($payments as $p) {
    if($p['payment_type'] == 'inr_received') {
        $total_received += $p['amount'];
    } elseif($p['payment_type'] == 'usdt_given' || $p['payment_type'] == 'inr_given') {
        $total_given += $p['amount'];
    }
}

$pending_inr = ($trade['sell_amount'] ?? 0) - $total_received;
$pending_usdt = ($trade['usdt_quantity'] ?? 0) - $total_given;

// Now include header - AFTER all logic and redirects
include 'header.php';
?>

<div class="container">
    <div class="page-title">
        <h2>➕ Add Payment to Trade</h2>
        <div>
            <a href="view_trade.php?id=<?php echo $trade_id; ?>" class="btn btn-secondary">⬅️ Back to Trade</a>
        </div>
    </div>
    
    <?php if(isset($_GET['error'])): ?>
        <div class="alert alert-danger">❌ <?php echo htmlspecialchars($_GET['error']); ?></div>
    <?php endif; ?>
    <?php if(isset($_GET['msg'])): ?>
        <div class="alert alert-success">✅ <?php echo htmlspecialchars($_GET['msg']); ?></div>
    <?php endif; ?>
    
    <!-- Trade Summary -->
    <div class="card" style="background:#f8f9fa;">
        <h3>📋 Trade Summary</h3>
        <div class="row">
            <div><strong>Trade No:</strong> <?php echo $trade['trade_no'] ?? 'N/A'; ?></div>
            <div><strong>Date:</strong> <?php echo $trade['trade_date'] ?? 'N/A'; ?></div>
            <div><strong>Buy Party:</strong> <?php echo $trade['buy_party_name'] ?? 'N/A'; ?></div>
            <div><strong>Sell Party:</strong> <?php echo $trade['sell_party_name'] ?? 'N/A'; ?></div>
            <div><strong>USDT Quantity:</strong> <?php echo number_format($trade['usdt_quantity'] ?? 0, 2); ?></div>
            <div><strong>Sell Amount:</strong> ₹<?php echo number_format($trade['sell_amount'] ?? 0, 2); ?></div>
            <div><strong>P&L:</strong> <span class="<?php echo ($trade['profit_loss'] ?? 0) >= 0 ? 'profit' : 'loss'; ?>">₹<?php echo number_format($trade['profit_loss'] ?? 0, 2); ?></span></div>
        </div>
    </div>
    
    <!-- Payment Summary -->
    <div class="stats-grid">
        <div class="stat-card" style="border-left:4px solid #27ae60;">
            <div class="stat-icon">💰</div>
            <div class="stat-info">
                <label>Total Received</label>
                <span style="color:#27ae60;">₹<?php echo number_format($total_received, 2); ?></span>
            </div>
        </div>
        <div class="stat-card" style="border-left:4px solid #f39c12;">
            <div class="stat-icon">⏳</div>
            <div class="stat-info">
                <label>Pending INR</label>
                <span style="color:#f39c12;">₹<?php echo number_format($pending_inr, 2); ?></span>
            </div>
        </div>
        <div class="stat-card" style="border-left:4px solid #3498db;">
            <div class="stat-icon">🪙</div>
            <div class="stat-info">
                <label>Pending USDT</label>
                <span style="color:#3498db;"><?php echo number_format($pending_usdt, 2); ?></span>
            </div>
        </div>
        <div class="stat-card" style="border-left:4px solid #e74c3c;">
            <div class="stat-icon">📊</div>
            <div class="stat-info">
                <label>Payments</label>
                <span><?php echo count($payments); ?></span>
            </div>
        </div>
    </div>
    
    <!-- Add Payment Form -->
    <div class="card">
        <h3>➕ Add Payment</h3>
        <form action="save_payment.php" method="POST">
            <input type="hidden" name="trade_id" value="<?php echo $trade_id; ?>">
            <input type="hidden" name="party_id" value="<?php echo $trade['sell_party_id'] ?? 0; ?>">
            
            <div class="form-row">
                <div class="form-group">
                    <label>Payment Type *</label>
                    <select name="payment_type" id="payment_type" required>
                        <option value="inr_received">📥 INR Received (Party se)</option>
                        <option value="usdt_given">📤 USDT Given (Party ko)</option>
                        <option value="inr_given">📤 INR Given (Party ko)</option>
                        <option value="advance">📊 Advance Payment</option>
                        <option value="adjustment">🔄 Adjustment</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Amount *</label>
                    <input type="number" step="0.01" name="amount" id="amount" required>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Currency</label>
                    <select name="currency" id="currency">
                        <option value="INR">INR</option>
                        <option value="USDT">USDT</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Payment Mode</label>
                    <select name="payment_mode">
                        <option value="easypay">EasyPay</option>
                        <option value="bank">Bank</option>
                        <option value="upi">UPI</option>
                        <option value="cash">Cash</option>
                        <option value="usdt_transfer">USDT Transfer</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Transaction Date</label>
                    <input type="date" name="transaction_date" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
            </div>
            
            <div class="form-group">
                <label>Notes</label>
                <textarea name="notes" rows="3" placeholder="e.g., Partial payment received, advance payment, etc."></textarea>
            </div>
            
            <button type="submit" class="btn btn-primary">💾 Save Payment</button>
            <a href="view_trade.php?id=<?php echo $trade_id; ?>" class="btn btn-secondary">Cancel</a>
        </form>
    </div>
    
    <!-- Payment History -->
    <div class="card">
        <h3>📋 Payment History</h3>
        <div class="table-responsive">
            <?php if(count($payments) == 0): ?>
                <p class="text-center" style="padding:20px;">No payments recorded yet</p>
            <?php else: ?>
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Type</th>
                        <th>Amount</th>
                        <th>Currency</th>
                        <th>Mode</th>
                        <th>Notes</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach($payments as $p): ?>
                <tr>
                    <td><?php echo date('d-M-Y', strtotime($p['transaction_date'])); ?></td>
                    <td>
                        <span class="badge <?php echo $p['payment_type'] == 'inr_received' ? 'badge-advance_received' : 'badge-advance_given_usdt'; ?>">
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
                    <td class="<?php echo $p['payment_type'] == 'inr_received' ? 'profit' : 'loss'; ?>">
                        <?php echo $p['payment_type'] == 'inr_received' ? '+' : '-'; ?>
                        <?php echo number_format($p['amount'], 2); ?>
                    </td>
                    <td><?php echo $p['currency']; ?></td>
                    <td><?php echo ucfirst($p['payment_mode']); ?></td>
                    <td><?php echo htmlspecialchars($p['notes']); ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
document.getElementById('payment_type').addEventListener('change', function() {
    var amountField = document.getElementById('amount');
    var pendingINR = <?php echo $pending_inr; ?>;
    var pendingUSDT = <?php echo $pending_usdt; ?>;
    
    if(this.value == 'inr_received') {
        amountField.placeholder = 'Enter amount (Max: ₹' + pendingINR.toFixed(2) + ')';
        document.getElementById('currency').value = 'INR';
    } else if(this.value == 'usdt_given') {
        amountField.placeholder = 'Enter amount (Max: ' + pendingUSDT.toFixed(2) + ' USDT)';
        document.getElementById('currency').value = 'USDT';
    } else {
        amountField.placeholder = 'Enter amount';
    }
});

window.onload = function() {
    document.getElementById('payment_type').dispatchEvent(new Event('change'));
};
</script>

<?php 
include 'footer.php';
// End output buffering
ob_end_flush();
?>