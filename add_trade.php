<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ============================================
// CHECK - NO REDIRECTS AT TOP
// ============================================
include 'db.php';
include 'functions.php';
include 'header.php';

// ============================================
// GET DATA - No redirects here
// ============================================
$parties = getParties($pdo);
$rates = getLatestRates($pdo);

// Get available liquidity
try {
    $stmt = $pdo->query("SELECT id, source_type, party_id, usdt_quantity, buy_rate, remaining_quantity FROM liquidity WHERE remaining_quantity > 0 ORDER BY buy_rate ASC");
    $liquidity = $stmt->fetchAll();
} catch(PDOException $e) {
    $liquidity = [];
}

// ============================================
// START HTML - No redirects after this
// ============================================
?>

<div class="container">
    <div class="page-title">
        <h2>➕ Add New Trade</h2>
        <a href="trades.php" class="btn btn-secondary">⬅️ Back</a>
    </div>
    
    <div class="card" style="background:#e8f4fd; padding:15px; margin-bottom:20px;">
        <h4>📊 Current Reference Rates</h4>
        <div class="row">
            <div><strong>CoinDCX:</strong> ₹<?php echo number_format($rates['coindcx'], 2); ?></div>
            <div><strong>CoinSwitch:</strong> ₹<?php echo number_format($rates['coinswitch'], 2); ?></div>
            <div><strong>Spread:</strong> <span class="<?php echo ($rates['coinswitch'] - $rates['coindcx']) > 0 ? 'profit' : 'loss'; ?>">₹<?php echo number_format($rates['coinswitch'] - $rates['coindcx'], 2); ?></span></div>
        </div>
    </div>
    
    <?php if(isset($_GET['error'])): ?>
        <div class="alert alert-danger">❌ <?php echo htmlspecialchars($_GET['error']); ?></div>
    <?php endif; ?>
    
    <div class="card">
        <form action="save_trade.php" method="POST" id="tradeForm">
            <!-- Trade Info -->
            <div class="form-row">
                <div class="form-group">
                    <label>Trade Date</label>
                    <input type="date" name="trade_date" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
                <div class="form-group">
                    <label>Trade No.</label>
                    <input type="text" name="trade_no" value="<?php echo generateTradeNo(); ?>" readonly>
                </div>
            </div>
            
            <!-- BUY SECTION -->
            <h3 style="color:#27ae60; border-bottom:2px solid #27ae60; padding-bottom:10px;">📥 BUY (Liquidity se li)</h3>
            
            <div class="form-group">
                <label>Select Liquidity *</label>
                <select name="liquidity_id" id="liquidity_id" required>
                    <option value="">-- Select --</option>
                    <?php foreach($liquidity as $l): ?>
                        <option value="<?php echo $l['id']; ?>"
                            data-rate="<?php echo $l['buy_rate']; ?>"
                            data-qty="<?php echo $l['remaining_quantity']; ?>"
                            data-party="<?php echo $l['party_id']; ?>"
                            data-source="<?php echo $l['source_type']; ?>">
                            <?php echo strtoupper($l['source_type']); ?> - 
                            <?php echo number_format($l['remaining_quantity'], 2); ?> USDT @ ₹<?php echo number_format($l['buy_rate'], 2); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if(count($liquidity) == 0): ?>
                    <small style="color:red;">⚠️ No liquidity available! <a href="add_liquidity.php">Add liquidity first</a></small>
                <?php endif; ?>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Buy Rate (₹ per USDT)</label>
                    <input type="text" name="buy_rate" id="buy_rate" readonly style="background:#f0f0f0; font-weight:bold; color:#27ae60;">
                </div>
                <div class="form-group">
                    <label>USDT to Sell *</label>
                    <input type="number" step="0.000001" name="usdt_quantity" id="usdt_quantity" required>
                    <small>Max: <span id="max_qty">0</span> USDT</small>
                </div>
                <div class="form-group">
                    <label>Buy Amount (INR)</label>
                    <input type="text" name="buy_amount" id="buy_amount" readonly style="background:#f0f0f0; font-weight:bold; color:#27ae60;">
                </div>
            </div>
            
            <input type="hidden" name="buy_party_id" id="buy_party_id" value="">
            <input type="hidden" name="buy_source_type" id="buy_source_type" value="liquidity">
            
            <!-- SELL SECTION -->
            <h3 style="color:#e74c3c; border-bottom:2px solid #e74c3c; padding-bottom:10px; margin-top:30px;">📤 SELL</h3>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Sell Party *</label>
                    <select name="sell_party_id" id="sell_party_id" required>
                        <option value="">-- Select --</option>
                        <?php foreach($parties as $p): ?>
                            <option value="<?php echo $p['id']; ?>"><?php echo $p['party_code'] . ' - ' . $p['name']; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Destination Type *</label>
                    <select name="sell_dest_type" required>
                        <option value="individual">Individual Party</option>
                        <option value="coindcx">CoinDCX</option>
                        <option value="coinswitch">CoinSwitch</option>
                        <option value="exchange">Other Exchange</option>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Sell Rate (₹ per USDT) *</label>
                    <input type="number" step="0.01" name="sell_rate" id="sell_rate" required>
                </div>
                <div class="form-group">
                    <label>Sell Amount (INR)</label>
                    <input type="text" name="sell_amount" id="sell_amount" readonly style="background:#f0f0f0; font-weight:bold; color:#27ae60; font-size:18px;">
                </div>
            </div>
            
            <!-- Party Balance -->
            <div style="background:#f8f9fa; padding:15px; border-radius:8px; margin:15px 0; border:1px solid #ddd;">
                <h4 style="margin:0; color:#2c3e50;">💰 Party Balance</h4>
                <div class="row" style="margin-top:10px;">
                    <div><strong>INR:</strong> <span id="party_inr_balance" style="font-size:18px; color:#27ae60;">₹0.00</span></div>
                    <div><strong>USDT:</strong> <span id="party_usdt_balance" style="font-size:18px; color:#3498db;">0.00</span></div>
                </div>
                <small id="balance_info" style="color:#888;">Select party to see balance</small>
            </div>
            
            <!-- Payment Status -->
            <div id="status_display" style="background:#d4edda; padding:15px; border-radius:8px; margin:15px 0; border:2px solid #c3e6cb;">
                <div class="row">
                    <div>
                        <strong>Status:</strong> 
                        <span id="auto_status" style="font-size:18px; color:#155724;">No Payment</span>
                    </div>
                    <div>
                        <strong>Pending:</strong> 
                        <span id="remaining_amount" style="font-size:18px;">₹0.00</span>
                    </div>
                </div>
                <input type="hidden" name="payment_status" id="payment_status_hidden" value="no_payment">
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Settlement Mode</label>
                    <select name="settlement_mode">
                        <option value="none">-- Select --</option>
                        <option value="easypay">EasyPay</option>
                        <option value="bank">Bank</option>
                        <option value="upi">UPI</option>
                        <option value="cash">Cash</option>
                        <option value="usdt_transfer">USDT Transfer</option>
                    </select>
                </div>
            </div>
            
            <div class="form-group">
                <label>Notes</label>
                <textarea name="notes" rows="3"></textarea>
            </div>
            
            <button type="submit" class="btn btn-primary" style="font-size:16px; padding:12px 30px;">💾 Save Trade</button>
            <a href="trades.php" class="btn btn-secondary">Cancel</a>
        </form>
    </div>
</div>

<script>
// ============================================
// LIQUIDITY SELECT
// ============================================
document.getElementById('liquidity_id').addEventListener('change', function() {
    var selected = this.options[this.selectedIndex];
    if(selected.value) {
        var rate = selected.getAttribute('data-rate');
        var qty = selected.getAttribute('data-qty');
        var party = selected.getAttribute('data-party');
        var source = selected.getAttribute('data-source');
        
        document.getElementById('buy_rate').value = rate;
        document.getElementById('max_qty').textContent = parseFloat(qty).toFixed(2);
        document.getElementById('buy_party_id').value = party;
        document.getElementById('buy_source_type').value = source;
        document.getElementById('usdt_quantity').value = qty;
        
        calculateBuyAmount();
        calculateSell();
        updateStatus();
    }
});

// ============================================
// SELL PARTY CHANGE - Fetch Balance
// ============================================
document.getElementById('sell_party_id').addEventListener('change', function() {
    var party_id = this.value;
    if(party_id) {
        fetchPartyBalance(party_id);
    } else {
        document.getElementById('party_inr_balance').textContent = '₹0.00';
        document.getElementById('party_usdt_balance').textContent = '0.00';
        document.getElementById('balance_info').textContent = 'Select party to see balance';
    }
});

// ============================================
// FETCH PARTY BALANCE VIA AJAX
// ============================================
function fetchPartyBalance(party_id) {
    if(!party_id) return;
    
    document.getElementById('balance_info').textContent = '⏳ Loading...';
    
    fetch('get_party_balance.php?party_id=' + party_id + '&currency=INR')
        .then(response => response.json())
        .then(data => {
            document.getElementById('party_inr_balance').textContent = '₹' + data.inr_balance.toFixed(2);
            document.getElementById('party_usdt_balance').textContent = data.usdt_balance.toFixed(2);
            document.getElementById('balance_info').textContent = 'Balance loaded';
            updateStatus();
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('balance_info').textContent = '❌ Error loading balance';
        });
}

// ============================================
// BUY AMOUNT CALCULATION
// ============================================
document.getElementById('usdt_quantity').addEventListener('input', function() {
    calculateBuyAmount();
    calculateSell();
    updateStatus();
});

function calculateBuyAmount() {
    var qty = document.getElementById('usdt_quantity').value;
    var rate = document.getElementById('buy_rate').value;
    if(qty && rate) {
        var amount = parseFloat(qty) * parseFloat(rate);
        document.getElementById('buy_amount').value = '₹' + amount.toFixed(2);
    }
}

// ============================================
// SELL CALCULATION
// ============================================
document.getElementById('sell_rate').addEventListener('input', function() {
    calculateSell();
    updateStatus();
});

function calculateSell() {
    var qty = document.getElementById('usdt_quantity').value;
    var rate = document.getElementById('sell_rate').value;
    if(qty && rate) {
        var amount = parseFloat(qty) * parseFloat(rate);
        document.getElementById('sell_amount').value = '₹' + amount.toFixed(2);
    }
}

// ============================================
// UPDATE STATUS
// ============================================
function updateStatus() {
    var sellAmount = parseFloat(document.getElementById('sell_amount').value.replace('₹', '')) || 0;
    var inrBalance = parseFloat(document.getElementById('party_inr_balance').textContent.replace('₹', '')) || 0;
    var usdtBalance = parseFloat(document.getElementById('party_usdt_balance').textContent) || 0;
    
    var totalUsed = inrBalance;
    var remaining = sellAmount - totalUsed;
    
    var statusSpan = document.getElementById('auto_status');
    var remainingSpan = document.getElementById('remaining_amount');
    var statusHidden = document.getElementById('payment_status_hidden');
    var statusDiv = document.getElementById('status_display');
    
    remainingSpan.textContent = '₹' + remaining.toFixed(2);
    
    if(remaining <= 0 && sellAmount > 0) {
        statusSpan.textContent = '✅ Full Settled';
        statusSpan.style.color = '#155724';
        statusDiv.style.background = '#d4edda';
        statusDiv.style.borderColor = '#c3e6cb';
        statusHidden.value = 'full_settled';
    } else if(totalUsed > 0 && totalUsed < sellAmount) {
        statusSpan.textContent = '⏳ Partial (Balance: ₹' + inrBalance.toFixed(2) + ')';
        statusSpan.style.color = '#856404';
        statusDiv.style.background = '#fff3cd';
        statusDiv.style.borderColor = '#ffeeba';
        statusHidden.value = 'partial';
    } else if(totalUsed > 0) {
        statusSpan.textContent = '⚠️ Overpaid';
        statusSpan.style.color = '#721c24';
        statusDiv.style.background = '#f8d7da';
        statusDiv.style.borderColor = '#f5c6cb';
        statusHidden.value = 'overpaid';
    } else {
        statusSpan.textContent = '❌ No Payment';
        statusSpan.style.color = '#721c24';
        statusDiv.style.background = '#f8d7da';
        statusDiv.style.borderColor = '#f5c6cb';
        statusHidden.value = 'no_payment';
    }
}
</script>

<?php include 'footer.php'; ?>