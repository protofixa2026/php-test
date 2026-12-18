<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include 'db.php';
include 'functions.php';
include 'header.php';

$parties = getParties($pdo);
$easypay = getWalletBalance($pdo, 'easypay');
$bank = getWalletBalance($pdo, 'bank');

// Check if CoinDCX exists
$stmt = $pdo->query("SELECT id FROM parties WHERE name LIKE '%CoinDCX%' LIMIT 1");
$coindcx = $stmt->fetch();
if(!$coindcx) {
    $stmt = $pdo->prepare("INSERT INTO parties (party_code, name, type, payment_mode) VALUES (?, ?, ?, ?)");
    $stmt->execute(['P-DCX', 'CoinDCX', 'exchange', 'bank']);
}

// Check if CoinSwitch exists
$stmt = $pdo->query("SELECT id FROM parties WHERE name LIKE '%CoinSwitch%' LIMIT 1");
$coinswitch = $stmt->fetch();
if(!$coinswitch) {
    $stmt = $pdo->prepare("INSERT INTO parties (party_code, name, type, payment_mode) VALUES (?, ?, ?, ?)");
    $stmt->execute(['P-CSW', 'CoinSwitch', 'exchange', 'bank']);
}
?>

<div class="container">
    <div class="page-title">
        <h2>➕ Add USDT Liquidity</h2>
        <a href="liquidity.php" class="btn btn-secondary">⬅️ Back</a>
    </div>
    
    <!-- Show wallet balances with transfer hint -->
    <div class="stats-grid" style="margin-bottom:20px;">
        <div class="stat-card" style="border-left:4px solid #f39c12;">
            <div class="stat-icon">📱</div>
            <div class="stat-info">
                <label>EasyPay Balance</label>
                <span style="color:#f39c12; font-size:20px;">₹<?php echo number_format($easypay, 2); ?></span>
                <?php if($easypay > 0): ?>
                    <small><a href="wallet.php" style="color:#3498db;">↗️ Transfer to Bank</a></small>
                <?php endif; ?>
            </div>
        </div>
        <div class="stat-card" style="border-left:4px solid #2ecc71;">
            <div class="stat-icon">🏦</div>
            <div class="stat-info">
                <label>Bank Balance</label>
                <span style="color:#2ecc71; font-size:20px;">₹<?php echo number_format($bank, 2); ?></span>
                <?php if($bank > 0): ?>
                    <small><a href="wallet.php" style="color:#3498db;">↗️ Transfer to EasyPay</a></small>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <?php if(isset($_GET['error'])): ?>
        <div class="alert alert-danger">❌ <?php echo htmlspecialchars($_GET['error']); ?></div>
    <?php endif; ?>
    
    <div class="card">
        <form action="save_liquidity.php" method="POST">
            <div class="form-row">
                <div class="form-group">
                    <label>Source Type *</label>
                    <select name="source_type" id="source_type" required>
                        <option value="coindcx">CoinDCX</option>
                        <option value="coinswitch">CoinSwitch</option>
                        <option value="individual">Individual Party</option>
                    </select>
                </div>
                <div class="form-group" id="party_div" style="display:none;">
                    <label>Select Party</label>
                    <select name="party_id">
                        <option value="">-- Select --</option>
                        <?php foreach($parties as $p): ?>
                            <option value="<?php echo $p['id']; ?>"><?php echo $p['party_code'] . ' - ' . $p['name']; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Wallet Source *</label>
                    <select name="wallet_source" required>
                        <option value="easypay">EasyPay</option>
                        <option value="bank">Bank</option>
                    </select>
                    <small>Select which wallet to deduct from</small>
                </div>
                <div class="form-group">
                    <label>USDT Quantity *</label>
                    <input type="number" step="0.000001" name="usdt_quantity" id="usdt_qty" required>
                </div>
                <div class="form-group">
                    <label>Buy Rate (₹ per USDT) *</label>
                    <input type="number" step="0.01" name="buy_rate" id="buy_rate" required>
                </div>
            </div>
            
            <div class="form-group">
                <label>Total Cost (Auto)</label>
                <input type="text" id="total_cost" readonly style="background:#f0f0f0; font-weight:bold; color:#e74c3c; font-size:18px;">
                <small>This will be deducted from your selected wallet</small>
            </div>
            
            <div class="form-group">
                <label>Date</label>
                <input type="date" name="liquidity_date" value="<?php echo date('Y-m-d'); ?>" required>
            </div>
            
            <div class="form-group">
                <label>Notes</label>
                <textarea name="notes" rows="3" placeholder="e.g., Bought from CoinDCX @ 85.50 using Bank"></textarea>
            </div>
            
            <button type="submit" class="btn btn-primary">💾 Add Liquidity</button>
            <a href="liquidity.php" class="btn btn-secondary">Cancel</a>
        </form>
    </div>
</div>

<script>
document.getElementById('usdt_qty').addEventListener('input', calculateTotal);
document.getElementById('buy_rate').addEventListener('input', calculateTotal);

function calculateTotal() {
    var qty = document.getElementById('usdt_qty').value;
    var rate = document.getElementById('buy_rate').value;
    if(qty && rate) {
        var total = parseFloat(qty) * parseFloat(rate);
        document.getElementById('total_cost').value = '₹' + total.toFixed(2);
    } else {
        document.getElementById('total_cost').value = '';
    }
}

document.getElementById('source_type').addEventListener('change', function() {
    var partyDiv = document.getElementById('party_div');
    if(this.value == 'individual') {
        partyDiv.style.display = 'block';
    } else {
        partyDiv.style.display = 'none';
        document.querySelector('select[name="party_id"]').value = '';
    }
});
</script>

<?php include 'footer.php'; ?>