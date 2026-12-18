<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ============================================
// PROCESS ALL ACTIONS FIRST
// BEFORE ANY OUTPUT
// ============================================
include 'db.php';
include 'functions.php';

// Process actions before including header
$action = isset($_GET['action']) ? $_GET['action'] : '';

// Add External Account
if(isset($_POST['add_external'])) {
    $account_name = trim($_POST['account_name'] ?? '');
    $balance = floatval($_POST['balance'] ?? 0);
    if(!empty($account_name)) {
        $stmt = $pdo->prepare("INSERT INTO external_accounts (name, balance) VALUES (?, ?)");
        $stmt->execute([$account_name, $balance]);
        header("Location: funds.php?msg=Account added successfully ✅");
        exit();
    }
}

// Update External Account
if(isset($_POST['update_external'])) {
    $id = intval($_POST['id'] ?? 0);
    $account_name = trim($_POST['account_name'] ?? '');
    $balance = floatval($_POST['balance'] ?? 0);
    if($id > 0 && !empty($account_name)) {
        $stmt = $pdo->prepare("UPDATE external_accounts SET name = ?, balance = ? WHERE id = ?");
        $stmt->execute([$account_name, $balance, $id]);
        header("Location: funds.php?msg=Account updated successfully ✅");
        exit();
    }
}

// Delete External Account
if(isset($_GET['delete_external'])) {
    $id = intval($_GET['delete_external']);
    if($id > 0) {
        $stmt = $pdo->prepare("DELETE FROM external_accounts WHERE id = ?");
        $stmt->execute([$id]);
        header("Location: funds.php?msg=Account deleted successfully ✅");
        exit();
    }
}

// Add Udhar (Separate from Trade Parties)
if(isset($_POST['add_udhar'])) {
    $party_name = trim($_POST['udhar_party_name'] ?? '');
    $amount = floatval($_POST['amount'] ?? 0);
    $udhar_date = $_POST['udhar_date'] ?? date('Y-m-d');
    $notes = trim($_POST['notes'] ?? '');
    
    if(empty($party_name)) {
        header("Location: funds.php?error=Party name is required");
        exit();
    }
    
    if($amount <= 0) {
        header("Location: funds.php?error=Amount must be greater than 0");
        exit();
    }
    
    try {
        $stmt = $pdo->prepare("INSERT INTO udhar (party_name, amount, udhar_date, notes) VALUES (?, ?, ?, ?)");
        $stmt->execute([$party_name, $amount, $udhar_date, $notes]);
        header("Location: funds.php?msg=Udhar added successfully ✅");
        exit();
    } catch(PDOException $e) {
        header("Location: funds.php?error=" . urlencode($e->getMessage()));
        exit();
    }
}

// Delete Udhar (Mark as Paid)
if(isset($_GET['delete_udhar'])) {
    $id = intval($_GET['delete_udhar']);
    if($id > 0) {
        $stmt = $pdo->prepare("DELETE FROM udhar WHERE id = ?");
        $stmt->execute([$id]);
        header("Location: funds.php?msg=Udhar marked as paid ✅");
        exit();
    }
}

// ============================================
// NOW INCLUDE HEADER AFTER ALL REDIRECTS
// ============================================
include 'header.php';

// ============================================
// GET ALL DATA FOR DISPLAY
// ============================================

// 1. Wallet Balances
$easypay_balance = getWalletBalance($pdo, 'easypay');
$bank_balance = getWalletBalance($pdo, 'bank');
$total_wallet = $easypay_balance + $bank_balance;

// 2. Liquidity
$stmt = $pdo->query("SELECT SUM(remaining_quantity * buy_rate) as total_liquidity_value FROM liquidity WHERE status = 'active'");
$row = $stmt->fetch();
$total_liquidity_value = $row['total_liquidity_value'] ?? 0;

// 3. Total USDT
$stmt = $pdo->query("SELECT SUM(remaining_quantity) as total_usdt FROM liquidity WHERE status = 'active'");
$row = $stmt->fetch();
$total_usdt = $row['total_usdt'] ?? 0;

// 4. External accounts
$stmt = $pdo->query("SELECT * FROM external_accounts ORDER BY name");
$external_accounts = $stmt->fetchAll();

$total_external = 0;
foreach($external_accounts as $acc) {
    $total_external += floatval($acc['balance']);
}

// 5. Udhar (Separate - no trade party link)
$stmt = $pdo->query("SELECT * FROM udhar ORDER BY id DESC");
$udhar_list = $stmt->fetchAll();

$total_udhar = 0;
foreach($udhar_list as $u) {
    $total_udhar += floatval($u['amount']);
}

// 6. USDT Holdings
$stmt = $pdo->query("SELECT * FROM liquidity WHERE status = 'active' ORDER BY id DESC");
$usdt_holdings = $stmt->fetchAll();

// 7. Total Funds
$total_funds = $total_wallet + $total_liquidity_value + $total_external;
$grand_total = $total_funds + $total_udhar;
?>

<div class="container">
    <div class="page-title">
        <h2>💰 Fund Management</h2>
        <div>
            <a href="wallet.php" class="btn btn-info">💰 Wallet</a>
            <a href="liquidity.php" class="btn btn-warning">📦 Liquidity</a>
            <a href="funds.php" class="btn btn-secondary">🔄 Refresh</a>
        </div>
    </div>
    
    <?php if(isset($_GET['msg'])): ?>
        <div class="alert alert-success">✅ <?php echo htmlspecialchars($_GET['msg']); ?></div>
    <?php endif; ?>
    <?php if(isset($_GET['error'])): ?>
        <div class="alert alert-danger">❌ <?php echo htmlspecialchars($_GET['error']); ?></div>
    <?php endif; ?>
    
    <!-- ============================================ -->
    <!-- SUMMARY CARDS -->
    <!-- ============================================ -->
    <div class="stats-grid">
        <div class="stat-card" style="border-left:4px solid #3498db;">
            <div class="stat-icon">💰</div>
            <div class="stat-info">
                <label>Total Funds</label>
                <span style="color:#3498db; font-size:20px;">₹<?php echo number_format($total_funds, 2); ?></span>
                <small>Wallet + Liquidity + External</small>
            </div>
        </div>
        <div class="stat-card" style="border-left:4px solid #9b59b6;">
            <div class="stat-icon">🪙</div>
            <div class="stat-info">
                <label>USDT Value</label>
                <span style="color:#9b59b6; font-size:20px;">₹<?php echo number_format($total_liquidity_value, 2); ?></span>
                <small><?php echo number_format($total_usdt, 2); ?> USDT</small>
            </div>
        </div>
        <div class="stat-card" style="border-left:4px solid #e74c3c;">
            <div class="stat-icon">📊</div>
            <div class="stat-info">
                <label>Total UDHAR</label>
                <span style="color:#e74c3c; font-size:20px;">₹<?php echo number_format($total_udhar, 2); ?></span>
                <small>Personal loans given</small>
            </div>
        </div>
        <div class="stat-card" style="border-left:4px solid #27ae60;">
            <div class="stat-icon">📈</div>
            <div class="stat-info">
                <label>Grand Total</label>
                <span style="color:#27ae60; font-size:20px;">₹<?php echo number_format($grand_total, 2); ?></span>
                <small>Total Funds + UDHAR</small>
            </div>
        </div>
    </div>
    
    <!-- ============================================ -->
    <!-- WALLET BALANCES -->
    <!-- ============================================ -->
    <div class="card">
        <h3>🏦 Wallet Balances</h3>
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Wallet</th>
                        <th>Balance</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><strong>EasyPay</strong></td>
                        <td>₹<?php echo number_format($easypay_balance, 2); ?></td>
                        <td><a href="wallet.php" class="btn btn-info btn-sm">Manage</a></td>
                    </tr>
                    <tr>
                        <td><strong>Bank</strong></td>
                        <td>₹<?php echo number_format($bank_balance, 2); ?></td>
                        <td><a href="wallet.php" class="btn btn-info btn-sm">Manage</a></td>
                    </tr>
                    <tr style="font-weight:bold; background:#f8f9fa;">
                        <td><strong>Total Wallet</strong></td>
                        <td>₹<?php echo number_format($total_wallet, 2); ?></td>
                        <td></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- ============================================ -->
    <!-- USDT HOLDINGS -->
    <!-- ============================================ -->
    <div class="card" style="border-left:4px solid #9b59b6;">
        <h3>🪙 USDT Holdings</h3>
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Source</th>
                        <th>Quantity</th>
                        <th>Rate (₹)</th>
                        <th>Value (₹)</th>
                        <th>Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php if(count($usdt_holdings) == 0): ?>
                    <tr><td colspan="7" class="text-center">No USDT holdings</td></tr>
                <?php else: ?>
                <?php $i = 1; foreach($usdt_holdings as $u): ?>
                <tr>
                    <td><?php echo $i++; ?></td>
                    <td><?php echo strtoupper(htmlspecialchars($u['source_type'])); ?></td>
                    <td><?php echo number_format($u['remaining_quantity'], 4); ?></td>
                    <td>₹<?php echo number_format($u['buy_rate'], 4); ?></td>
                    <td>₹<?php echo number_format($u['remaining_quantity'] * $u['buy_rate'], 2); ?></td>
                    <td><?php echo date('d-m-Y', strtotime($u['liquidity_date'])); ?></td>
                    <td><span class="badge badge-advance_received">Active</span></td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- ============================================ -->
    <!-- EXTERNAL ACCOUNTS -->
    <!-- ============================================ -->
    <div class="card" style="border-left:4px solid #f39c12;">
        <h3>📱 External Accounts <small style="font-weight:normal; color:#888;">(Funds parked elsewhere)</small></h3>
        
        <!-- Add External Account Form -->
        <form method="POST" style="background:#f8f9fa; padding:15px; border-radius:8px; margin-bottom:15px;">
            <input type="hidden" name="add_external" value="1">
            <div class="form-row">
                <div class="form-group">
                    <label>Account Name</label>
                    <input type="text" name="account_name" placeholder="e.g., Paytm, Google Pay" required>
                </div>
                <div class="form-group">
                    <label>Balance (₹)</label>
                    <input type="number" step="0.01" name="balance" placeholder="0.00" required>
                </div>
                <div class="form-group" style="align-self:flex-end;">
                    <button type="submit" class="btn btn-success">➕ Add Account</button>
                </div>
            </div>
        </form>
        
        <!-- External Accounts List -->
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Account Name</th>
                        <th>Balance</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php if(count($external_accounts) == 0): ?>
                    <tr><td colspan="4" class="text-center">No external accounts added yet</td></tr>
                <?php else: ?>
                <?php $i = 1; foreach($external_accounts as $acc): ?>
                <tr>
                    <td><?php echo $i++; ?></td>
                    <td><strong><?php echo htmlspecialchars($acc['name']); ?></strong></td>
                    <td>₹<?php echo number_format($acc['balance'], 2); ?></td>
                    <td>
                        <form method="POST" style="display:inline-block;">
                            <input type="hidden" name="update_external" value="1">
                            <input type="hidden" name="id" value="<?php echo $acc['id']; ?>">
                            <input type="text" name="account_name" value="<?php echo htmlspecialchars($acc['name']); ?>" style="width:100px; padding:3px; border:1px solid #ddd; border-radius:3px;">
                            <input type="number" step="0.01" name="balance" value="<?php echo $acc['balance']; ?>" style="width:80px; padding:3px; border:1px solid #ddd; border-radius:3px;">
                            <button type="submit" class="btn btn-warning btn-sm">✏️</button>
                        </form>
                        <a href="funds.php?delete_external=<?php echo $acc['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this account?')">🗑️</a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <tr style="font-weight:bold; background:#f8f9fa;">
                    <td colspan="2"><strong>Total External</strong></td>
                    <td>₹<?php echo number_format($total_external, 2); ?></td>
                    <td></td>
                </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- ============================================ -->
    <!-- UDHAR MANAGEMENT - SEPARATE FROM TRADE -->
    <!-- ============================================ -->
    <div class="card" style="border-left:4px solid #e74c3c;">
        <h3>📊 Udhar Management <small style="font-weight:normal; color:#888;">(Personal loans given - Separate from Trade)</small></h3>
        
        <!-- Add Udhar Form -->
        <form method="POST" style="background:#f8f9fa; padding:15px; border-radius:8px; margin-bottom:15px;">
            <input type="hidden" name="add_udhar" value="1">
            <div class="form-row">
                <div class="form-group">
                    <label>Party Name *</label>
                    <input type="text" name="udhar_party_name" placeholder="e.g., Rahul, Neha, etc." required>
                </div>
                <div class="form-group">
                    <label>Amount (₹) *</label>
                    <input type="number" step="0.01" name="amount" placeholder="0.00" required>
                </div>
                <div class="form-group">
                    <label>Date</label>
                    <input type="date" name="udhar_date" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
                <div class="form-group" style="align-self:flex-end;">
                    <button type="submit" class="btn btn-danger">➕ Add Udhar</button>
                </div>
            </div>
            <div class="form-group">
                <label>Notes (Optional)</label>
                <input type="text" name="notes" placeholder="e.g., For emergency, personal loan, etc." style="width:100%; padding:8px; border:1px solid #ddd; border-radius:4px;">
            </div>
        </form>
        
        <!-- Udhar List -->
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Party Name</th>
                        <th>Amount</th>
                        <th>Date</th>
                        <th>Notes</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php if(count($udhar_list) == 0): ?>
                    <tr><td colspan="6" class="text-center">No udhar records found</td></tr>
                <?php else: ?>
                <?php $i = 1; foreach($udhar_list as $u): ?>
                <tr>
                    <td><?php echo $i++; ?></td>
                    <td><strong><?php echo htmlspecialchars($u['party_name']); ?></strong></td>
                    <td>₹<?php echo number_format($u['amount'], 2); ?></td>
                    <td><?php echo date('d-m-Y', strtotime($u['udhar_date'])); ?></td>
                    <td><?php echo htmlspecialchars($u['notes'] ?? ''); ?></td>
                    <td>
                        <a href="funds.php?delete_udhar=<?php echo $u['id']; ?>" class="btn btn-success btn-sm" onclick="return confirm('Mark this udhar as paid?')">✅ Paid</a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <tr style="font-weight:bold; background:#f8f9fa;">
                    <td colspan="2"><strong>Total Udhar</strong></td>
                    <td>₹<?php echo number_format($total_udhar, 2); ?></td>
                    <td colspan="3"></td>
                </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>