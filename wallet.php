<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ============================================
// SIRF DB & FUNCTIONS INCLUDE (NO HEADER YET)
// ============================================
include 'db.php';
include 'functions.php';

// ============================================
// HELPER: UPDATE WALLET DIRECTLY (INLINE)
// ============================================
function doWalletUpdate($pdo, $wallet_type, $type, $amount, $source, $reference_id, $date, $notes) {
    $table = ($wallet_type == 'easypay') ? 'easypay_wallet' : 'bank_wallet';
    
    // Get current balance
    $stmt = $pdo->query("SELECT balance FROM $table ORDER BY id DESC LIMIT 1");
    $row = $stmt->fetch();
    $current = $row ? floatval($row['balance']) : 0;
    
    // Calculate new balance
    $new_balance = ($type == 'credit') ? $current + $amount : $current - $amount;
    
    // Prevent negative
    if ($new_balance < 0) {
        return false;
    }
    
    // 1. Insert into wallet table
    $stmt = $pdo->prepare("INSERT INTO $table (balance, updated_date) VALUES (?, ?)");
    $stmt->execute([$new_balance, $date]);
    
    // 2. Insert into transactions table
    $stmt = $pdo->prepare("
        INSERT INTO wallet_transactions 
        (wallet_type, type, amount, balance_after, source, reference_id, transaction_date, notes) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $wallet_type, 
        $type, 
        $amount, 
        $new_balance, 
        $source, 
        $reference_id, 
        $date, 
        $notes
    ]);
    
    return $new_balance;
}

// ============================================
// 1️⃣ HANDLE ADD MONEY (BEFORE ANY OUTPUT)
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_money') {
    $wallet_type = $_POST['wallet_type'] ?? '';
    $amount = (float)($_POST['amount'] ?? 0);
    $source = $_POST['source'] ?? '';
    $party_id = !empty($_POST['party_id']) ? (int)$_POST['party_id'] : null;
    $notes = trim($_POST['notes'] ?? '');
    
    $errors = [];
    if (!in_array($wallet_type, ['easypay', 'bank'])) $errors[] = 'Invalid wallet';
    if ($amount <= 0) $errors[] = 'Amount must be > 0';
    if (empty($source)) $errors[] = 'Source required';
    if ($source === 'party' && empty($party_id)) $errors[] = 'Party required';
    
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            
            $result = doWalletUpdate(
                $pdo, 
                $wallet_type, 
                'credit', 
                $amount, 
                $source, 
                ($source === 'party') ? $party_id : null, 
                date('Y-m-d'), 
                $notes
            );
            
            if ($result === false) {
                throw new Exception('Failed to update wallet');
            }
            
            // Party ledger update
            if ($source === 'party' && $party_id) {
                try {
                    $current_party_bal = getPartyBalance($pdo, $party_id, 'INR');
                    $new_party_bal = $current_party_bal + $amount;
                    
                    $stmt = $pdo->prepare("
                        INSERT INTO party_ledger 
                        (party_id, type, amount, currency, balance_after, description, reference_type, transaction_date, created_at)
                        VALUES (?, 'credit', ?, 'INR', ?, ?, 'wallet_credit', ?, NOW())
                    ");
                    $stmt->execute([$party_id, $amount, $new_party_bal, $notes, date('Y-m-d')]);
                } catch (PDOException $e) {}
            }
            
            $pdo->commit();
            header('Location: wallet.php?msg=' . urlencode('₹' . number_format($amount, 2) . ' added to ' . ucfirst($wallet_type)));
            exit;
            
        } catch (Exception $e) {
            $pdo->rollBack();
            header('Location: wallet.php?error=' . urlencode('Error: ' . $e->getMessage()));
            exit;
        }
    } else {
        header('Location: wallet.php?error=' . urlencode(implode(', ', $errors)));
        exit;
    }
}

// ============================================
// 2️⃣ HANDLE DEBIT MONEY
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'debit_money') {
    $wallet_type = $_POST['wallet_type'] ?? '';
    $amount = (float)($_POST['amount'] ?? 0);
    $debit_type = $_POST['debit_type'] ?? '';
    $party_id = !empty($_POST['party_id']) ? (int)$_POST['party_id'] : null;
    $notes = trim($_POST['notes'] ?? '');
    
    $errors = [];
    if (!in_array($wallet_type, ['easypay', 'bank'])) $errors[] = 'Invalid wallet';
    if ($amount <= 0) $errors[] = 'Amount must be > 0';
    if (empty($debit_type)) $errors[] = 'Debit type required';
    if (empty($notes)) $errors[] = 'Remark required';
    if ($debit_type === 'party' && empty($party_id)) $errors[] = 'Party required';
    
    $current_balance = getWalletBalance($pdo, $wallet_type);
    if ($amount > $current_balance) $errors[] = 'Insufficient balance! Available: ₹' . number_format($current_balance, 2);
    
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            
            $result = doWalletUpdate(
                $pdo, 
                $wallet_type, 
                'debit', 
                $amount, 
                $debit_type, 
                ($debit_type === 'party') ? $party_id : null, 
                date('Y-m-d'), 
                $notes
            );
            
            if ($result === false) {
                throw new Exception('Failed to update wallet');
            }
            
            // Party ledger update
            if ($debit_type === 'party' && $party_id) {
                try {
                    $current_party_bal = getPartyBalance($pdo, $party_id, 'INR');
                    $new_party_bal = $current_party_bal - $amount;
                    
                    $stmt = $pdo->prepare("
                        INSERT INTO party_ledger 
                        (party_id, type, amount, currency, balance_after, description, reference_type, transaction_date, created_at)
                        VALUES (?, 'debit', ?, 'INR', ?, ?, 'wallet_debit', ?, NOW())
                    ");
                    $stmt->execute([$party_id, $amount, $new_party_bal, $notes, date('Y-m-d')]);
                } catch (PDOException $e) {}
            }
            
            $pdo->commit();
            header('Location: wallet.php?msg=' . urlencode('₹' . number_format($amount, 2) . ' debited from ' . ucfirst($wallet_type)));
            exit;
            
        } catch (Exception $e) {
            $pdo->rollBack();
            header('Location: wallet.php?error=' . urlencode('Error: ' . $e->getMessage()));
            exit;
        }
    } else {
        header('Location: wallet.php?error=' . urlencode(implode(', ', $errors)));
        exit;
    }
}

// ============================================
// 3️⃣ HANDLE TRANSFER
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'transfer') {
    $from_wallet = $_POST['from_wallet'] ?? '';
    $to_wallet = $_POST['to_wallet'] ?? '';
    $amount = (float)($_POST['amount'] ?? 0);
    $notes = trim($_POST['notes'] ?? '');
    
    $errors = [];
    if (!in_array($from_wallet, ['easypay', 'bank'])) $errors[] = 'Invalid source wallet';
    if (!in_array($to_wallet, ['easypay', 'bank'])) $errors[] = 'Invalid destination wallet';
    if ($from_wallet === $to_wallet) $errors[] = 'Source and destination must be different';
    if ($amount <= 0) $errors[] = 'Amount must be > 0';
    
    $from_balance = getWalletBalance($pdo, $from_wallet);
    if ($amount > $from_balance) $errors[] = 'Insufficient balance! Available: ₹' . number_format($from_balance, 2);
    
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            
            $debit_result = doWalletUpdate(
                $pdo, 
                $from_wallet, 
                'debit', 
                $amount, 
                'transfer_out', 
                null, 
                date('Y-m-d'), 
                $notes ?: "Transfer to " . ucfirst($to_wallet)
            );
            
            if ($debit_result === false) {
                throw new Exception('Failed to debit from source');
            }
            
            $credit_result = doWalletUpdate(
                $pdo, 
                $to_wallet, 
                'credit', 
                $amount, 
                'transfer_in', 
                null, 
                date('Y-m-d'), 
                $notes ?: "Transfer from " . ucfirst($from_wallet)
            );
            
            if ($credit_result === false) {
                throw new Exception('Failed to credit to destination');
            }
            
            $pdo->commit();
            header('Location: wallet.php?msg=' . urlencode('₹' . number_format($amount, 2) . ' transferred from ' . ucfirst($from_wallet) . ' to ' . ucfirst($to_wallet)));
            exit;
            
        } catch (Exception $e) {
            $pdo->rollBack();
            header('Location: wallet.php?error=' . urlencode('Error: ' . $e->getMessage()));
            exit;
        }
    } else {
        header('Location: wallet.php?error=' . urlencode(implode(', ', $errors)));
        exit;
    }
}

// ============================================
// 4️⃣ AB DATA FETCH KAREIN (NO OUTPUT YET)
// ============================================
$easypay_balance = getWalletBalance($pdo, 'easypay');
$bank_balance = getWalletBalance($pdo, 'bank');
$parties = getParties($pdo);

try {
    $stmt = $pdo->query("
        SELECT wt.*, p.name as party_name, p.party_code 
        FROM wallet_transactions wt
        LEFT JOIN parties p ON wt.reference_id = p.id
        ORDER BY wt.transaction_date DESC, wt.id DESC 
        LIMIT 50
    ");
    $transactions = $stmt->fetchAll();
} catch(PDOException $e) {
    $transactions = [];
}

// ============================================
// 5️⃣ AB HEADER INCLUDE KAREIN (Output shuru)
// ============================================
include 'header.php';
?>

<div class="container">
    <div class="page-title">
        <h2>💰 Wallet Management</h2>
        <div>
            <a href="wallet.php" class="btn btn-info">🔄 Refresh</a>
        </div>
    </div>
    
    <?php if(isset($_GET['msg'])): ?>
        <div class="alert alert-success">✅ <?php echo htmlspecialchars($_GET['msg']); ?></div>
    <?php endif; ?>
    <?php if(isset($_GET['error'])): ?>
        <div class="alert alert-danger">❌ <?php echo htmlspecialchars($_GET['error']); ?></div>
    <?php endif; ?>
    
    <!-- BALANCE CARDS -->
    <div class="stats-grid">
        <div class="stat-card" style="border-left:4px solid #f39c12;">
            <div class="stat-icon">📱</div>
            <div class="stat-info">
                <label>EasyPay Balance</label>
                <span style="color:#f39c12; font-size:24px;">₹<?php echo number_format($easypay_balance, 2); ?></span>
            </div>
        </div>
        <div class="stat-card" style="border-left:4px solid #2ecc71;">
            <div class="stat-icon">🏦</div>
            <div class="stat-info">
                <label>Bank Balance</label>
                <span style="color:#2ecc71; font-size:24px;">₹<?php echo number_format($bank_balance, 2); ?></span>
            </div>
        </div>
        <div class="stat-card" style="border-left:4px solid #3498db;">
            <div class="stat-icon">💰</div>
            <div class="stat-info">
                <label>Total Balance</label>
                <span style="color:#3498db; font-size:24px;">₹<?php echo number_format($easypay_balance + $bank_balance, 2); ?></span>
            </div>
        </div>
    </div>
    
    <!-- ADD MONEY -->
    <div class="card" style="border-left:4px solid #2ecc71;">
        <h3>📥 Add Money to Wallet</h3>
        <form method="POST" action="wallet.php">
            <input type="hidden" name="action" value="add_money">
            <div class="form-row">
                <div class="form-group">
                    <label>Wallet *</label>
                    <select name="wallet_type" required>
                        <option value="easypay">EasyPay</option>
                        <option value="bank">Bank</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Amount (INR) *</label>
                    <input type="number" step="0.01" name="amount" placeholder="Enter amount" required>
                </div>
                <div class="form-group">
                    <label>Source *</label>
                    <select name="source" id="source_type" required>
                        <option value="party">Party Payment</option>
                        <option value="self">🔹 Self Fund (Initial/Personal)</option>
                        <option value="bank_transfer">Bank Transfer</option>
                        <option value="cash">Cash</option>
                        <option value="upi">UPI</option>
                    </select>
                </div>
            </div>
            
            <div class="form-group" id="party_div">
                <label>Select Party *</label>
                <select name="party_id">
                    <option value="">-- Select Party --</option>
                    <?php foreach($parties as $p): ?>
                        <option value="<?php echo $p['id']; ?>">
                            <?php echo $p['party_code'] . ' - ' . $p['name']; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <small>⚠️ Party ke ledger me ye transaction add ho jayegi</small>
            </div>
            
            <div id="self_fund_note" style="display:none; background:#d4edda; padding:10px; border-radius:4px; margin-bottom:15px; border:1px solid #c3e6cb;">
                <strong>🔹 Self Fund Mode:</strong> Ye aapki personal funding hai. Isse party ledger update nahi hoga.
            </div>
            
            <div class="form-group">
                <label>Notes</label>
                <input type="text" name="notes" id="notes_field" placeholder="e.g., Party Rajesh paid ₹50,000 advance" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:4px;">
            </div>
            
            <button type="submit" class="btn btn-primary" style="font-size:16px; padding:12px 30px; background:#27ae60; border-color:#27ae60;">💾 Add Money</button>
        </form>
    </div>
    
    <!-- DEBIT MONEY -->
    <div class="card" style="border-left:4px solid #e74c3c;">
        <h3>📤 Debit / Withdraw Money from Wallet</h3>
        <form method="POST" action="wallet.php">
            <input type="hidden" name="action" value="debit_money">
            <div class="form-row">
                <div class="form-group">
                    <label>Wallet *</label>
                    <select name="wallet_type" id="debit_wallet_type" required>
                        <option value="easypay">EasyPay</option>
                        <option value="bank">Bank</option>
                    </select>
                    <small id="debit_balance_hint" style="color:#f39c12;">Available: ₹<?php echo number_format($easypay_balance, 2); ?></small>
                </div>
                <div class="form-group">
                    <label>Amount (INR) *</label>
                    <input type="number" step="0.01" name="amount" id="debit_amount" placeholder="Enter amount" required>
                </div>
                <div class="form-group">
                    <label>Debit Type *</label>
                    <select name="debit_type" id="debit_type" required>
                        <option value="party">Party Payment (Advance Given)</option>
                        <option value="expense">Business Expense</option>
                        <option value="self_withdraw">🔹 Self Withdrawal</option>
                        <option value="bank_transfer">Bank Transfer</option>
                        <option value="cash">Cash Withdrawal</option>
                        <option value="upi">UPI Payment</option>
                        <option value="other">Other</option>
                    </select>
                </div>
            </div>
            
            <div class="form-group" id="debit_party_div">
                <label>Select Party *</label>
                <select name="party_id">
                    <option value="">-- Select Party --</option>
                    <?php foreach($parties as $p): ?>
                        <option value="<?php echo $p['id']; ?>">
                            <?php echo $p['party_code'] . ' - ' . $p['name']; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <small>⚠️ Party ke ledger me debit entry add ho jayegi</small>
            </div>
            
            <div id="debit_self_note" style="display:none; background:#f8d7da; padding:10px; border-radius:4px; margin-bottom:15px; border:1px solid #f5c6cb;">
                <strong>🔹 Self Withdrawal:</strong> Sirf wallet balance decrease hoga.
            </div>
            
            <div id="debit_expense_note" style="display:none; background:#fff3cd; padding:10px; border-radius:4px; margin-bottom:15px; border:1px solid #ffeaa7;">
                <strong>💼 Business Expense:</strong> Sirf wallet balance decrease hoga.
            </div>
            
            <div class="form-group">
                <label>Remark / Notes *</label>
                <input type="text" name="notes" id="debit_notes" placeholder="e.g., Paid to Rajesh ₹25,000 via EasyPay" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:4px;" required>
                <small style="color:#888;">⚠️ Remark compulsory hai debit ke liye</small>
            </div>
            
            <button type="submit" class="btn btn-danger" style="font-size:16px; padding:12px 30px; background:#e74c3c; border-color:#e74c3c;">📤 Debit Money</button>
        </form>
    </div>
    
    <!-- TRANSFER -->
    <div class="card" style="border-left:4px solid #3498db;">
        <h3>🔄 Transfer Between Wallets</h3>
        <form method="POST" action="wallet.php">
            <input type="hidden" name="action" value="transfer">
            <div class="form-row">
                <div class="form-group">
                    <label>From Wallet *</label>
                    <select name="from_wallet" id="from_wallet" required>
                        <option value="easypay">EasyPay</option>
                        <option value="bank">Bank</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>To Wallet *</label>
                    <select name="to_wallet" id="to_wallet" required>
                        <option value="bank">Bank</option>
                        <option value="easypay">EasyPay</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Amount (INR) *</label>
                    <input type="number" step="0.01" name="amount" placeholder="Enter amount" required>
                </div>
            </div>
            <div class="form-group">
                <label>Notes</label>
                <input type="text" name="notes" placeholder="e.g., Transfer from EasyPay to Bank" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:4px;">
            </div>
            <button type="submit" class="btn btn-info" style="font-size:16px; padding:12px 30px;">🔄 Transfer Now</button>
        </form>
    </div>
    
    <!-- TRANSACTION HISTORY -->
    <div class="card">
        <h3>📋 Wallet Transactions</h3>
        <div class="table-responsive">
            <?php if(count($transactions) == 0): ?>
                <p class="text-center" style="padding:20px;">No transactions yet</p>
            <?php else: ?>
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Wallet</th>
                        <th>Party/Self</th>
                        <th>Type</th>
                        <th>Amount</th>
                        <th>Balance After</th>
                        <th>Notes</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach($transactions as $t): ?>
                <tr>
                    <td><?php echo date('d-M-Y', strtotime($t['transaction_date'])); ?></td>
                    <td><strong><?php echo ucfirst($t['wallet_type']); ?></strong></td>
                    <td>
                        <?php if($t['source'] == 'self'): ?>
                            <span style="color:#27ae60; font-weight:bold;">🔹 Self Fund</span>
                        <?php elseif($t['source'] == 'self_withdraw'): ?>
                            <span style="color:#e74c3c; font-weight:bold;">🔹 Self Withdrawal</span>
                        <?php elseif($t['source'] == 'expense'): ?>
                            <span style="color:#f39c12; font-weight:bold;">💼 Expense</span>
                        <?php elseif($t['source'] == 'transfer_out'): ?>
                            <span style="color:#3498db; font-weight:bold;">🔄 Transfer Out</span>
                        <?php elseif($t['source'] == 'transfer_in'): ?>
                            <span style="color:#3498db; font-weight:bold;">🔄 Transfer In</span>
                        <?php elseif($t['party_name']): ?>
                            <a href="party_ledger.php?party_id=<?php echo $t['reference_id']; ?>">
                                <?php echo $t['party_name']; ?>
                            </a>
                        <?php else: ?>
                            <span style="color:#999;"><?php echo htmlspecialchars($t['source']); ?></span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="badge <?php echo $t['type'] == 'credit' ? 'badge-advance_received' : 'badge-advance_given_usdt'; ?>">
                            <?php echo $t['type'] == 'credit' ? '📥 Credit' : '📤 Debit'; ?>
                        </span>
                    </td>
                    <td class="<?php echo $t['type'] == 'credit' ? 'profit' : 'loss'; ?>">
                        <?php echo $t['type'] == 'credit' ? '+' : '-'; ?>₹<?php echo number_format($t['amount'], 2); ?>
                    </td>
                    <td><strong>₹<?php echo number_format($t['balance_after'], 2); ?></strong></td>
                    <td><?php echo htmlspecialchars($t['notes']); ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
// ADD MONEY - SOURCE TOGGLE
document.getElementById('source_type').addEventListener('change', function() {
    var partyDiv = document.getElementById('party_div');
    var selfNote = document.getElementById('self_fund_note');
    var notesField = document.getElementById('notes_field');
    
    if(this.value == 'party') {
        partyDiv.style.display = 'block';
        selfNote.style.display = 'none';
        notesField.placeholder = 'e.g., Party Rajesh paid ₹50,000 advance';
    } else if(this.value == 'self') {
        partyDiv.style.display = 'none';
        selfNote.style.display = 'block';
        notesField.placeholder = 'e.g., Initial funding ₹1,00,000 from personal saving';
    } else {
        partyDiv.style.display = 'none';
        selfNote.style.display = 'none';
        notesField.placeholder = 'e.g., Bank transfer ₹25,000';
    }
});

// DEBIT - TYPE TOGGLE
document.getElementById('debit_type').addEventListener('change', function() {
    var partyDiv = document.getElementById('debit_party_div');
    var selfNote = document.getElementById('debit_self_note');
    var expenseNote = document.getElementById('debit_expense_note');
    var notesField = document.getElementById('debit_notes');
    
    partyDiv.style.display = 'none';
    selfNote.style.display = 'none';
    expenseNote.style.display = 'none';
    
    if(this.value == 'party') {
        partyDiv.style.display = 'block';
        notesField.placeholder = 'e.g., Paid to Rajesh ₹25,000 via EasyPay';
    } else if(this.value == 'self_withdraw') {
        selfNote.style.display = 'block';
        notesField.placeholder = 'e.g., Personal withdrawal ₹10,000';
    } else if(this.value == 'expense') {
        expenseNote.style.display = 'block';
        notesField.placeholder = 'e.g., Office rent payment ₹15,000';
    } else if(this.value == 'bank_transfer') {
        notesField.placeholder = 'e.g., Bank transfer to HDFC ₹50,000';
    } else if(this.value == 'cash') {
        notesField.placeholder = 'e.g., Cash withdrawal ₹20,000';
    } else if(this.value == 'upi') {
        notesField.placeholder = 'e.g., UPI payment to vendor ₹5,000';
    } else {
        notesField.placeholder = 'Enter remark...';
    }
});

// DEBIT - WALLET BALANCE HINT
document.getElementById('debit_wallet_type').addEventListener('change', function() {
    var hint = document.getElementById('debit_balance_hint');
    if(this.value == 'easypay') {
        hint.textContent = 'Available: ₹<?php echo number_format($easypay_balance, 2); ?>';
        hint.style.color = '#f39c12';
    } else {
        hint.textContent = 'Available: ₹<?php echo number_format($bank_balance, 2); ?>';
        hint.style.color = '#2ecc71';
    }
});

// DEBIT - AMOUNT VALIDATION
document.getElementById('debit_amount').addEventListener('input', function() {
    var wallet = document.getElementById('debit_wallet_type').value;
    var amount = parseFloat(this.value) || 0;
    var easypayBalance = <?php echo $easypay_balance; ?>;
    var bankBalance = <?php echo $bank_balance; ?>;
    var available = wallet == 'easypay' ? easypayBalance : bankBalance;
    
    if(amount > available) {
        this.style.borderColor = '#e74c3c';
        this.style.backgroundColor = '#fff5f5';
    } else {
        this.style.borderColor = '#ddd';
        this.style.backgroundColor = '#fff';
    }
});

// TRANSFER - AUTO SWAP
document.getElementById('from_wallet').addEventListener('change', function() {
    var toWallet = document.getElementById('to_wallet');
    if(this.value == 'easypay') {
        toWallet.value = 'bank';
    } else {
        toWallet.value = 'easypay';
    }
});

// INITIAL STATE
window.onload = function() {
    var source = document.getElementById('source_type');
    if(source.value == 'party') {
        document.getElementById('party_div').style.display = 'block';
    }
    
    var debitType = document.getElementById('debit_type');
    if(debitType.value == 'party') {
        document.getElementById('debit_party_div').style.display = 'block';
    }
};
</script>

<?php include 'footer.php'; ?>