<?php
// ============================================
// ERROR REPORTING
// ============================================
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ============================================
// DATABASE FUNCTIONS
// ============================================

/**
 * Get latest exchange rates from database
 */
function getLatestRates($pdo) {
    $rates = [];
    try {
        $stmt = $pdo->query("SELECT usdt_rate FROM exchange_rates WHERE exchange = 'coindcx' ORDER BY entry_date DESC, entry_time DESC LIMIT 1");
        $row = $stmt->fetch();
        $rates['coindcx'] = $row ? floatval($row['usdt_rate']) : 0;
        
        $stmt = $pdo->query("SELECT usdt_rate FROM exchange_rates WHERE exchange = 'coinswitch' ORDER BY entry_date DESC, entry_time DESC LIMIT 1");
        $row = $stmt->fetch();
        $rates['coinswitch'] = $row ? floatval($row['usdt_rate']) : 0;
    } catch(PDOException $e) {
        $rates['coindcx'] = 0;
        $rates['coinswitch'] = 0;
    }
    return $rates;
}

/**
 * Get all parties
 */
function getParties($pdo) {
    try {
        $stmt = $pdo->query("SELECT id, name, party_code, phone, type, payment_mode FROM parties ORDER BY name");
        return $stmt->fetchAll();
    } catch(PDOException $e) {
        return [];
    }
}

/**
 * Get party name by ID
 */
function getPartyName($pdo, $id) {
    if(!$id) return 'Unknown';
    try {
        $stmt = $pdo->prepare("SELECT name FROM parties WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ? $row['name'] : 'Unknown';
    } catch(PDOException $e) {
        return 'Unknown';
    }
}

/**
 * Generate unique trade number
 */
function generateTradeNo() {
    return 'T-' . date('Ymd') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
}


// ============================================
// WALLET FUNCTIONS
// ============================================

/**
 * Get current wallet balance
 */
function getWalletBalance($pdo, $wallet_type) {
    $table = ($wallet_type == 'easypay') ? 'easypay_wallet' : 'bank_wallet';
    try {
        $stmt = $pdo->query("SELECT balance FROM $table ORDER BY id DESC LIMIT 1");
        $row = $stmt->fetch();
        return $row ? floatval($row['balance']) : 0;
    } catch(PDOException $e) {
        return 0;
    }
}

/**
 * Update wallet balance and log transaction
 */
function updateWallet($pdo, $wallet_type, $type, $amount, $source, $reference_id, $date, $notes) {
    $table = ($wallet_type == 'easypay') ? 'easypay_wallet' : 'bank_wallet';
    $current = getWalletBalance($pdo, $wallet_type);
    $new_balance = ($type == 'credit') ? $current + $amount : $current - $amount;
    
    // Update wallet
    $stmt = $pdo->prepare("INSERT INTO $table (balance, updated_date) VALUES (?, ?)");
    $stmt->execute([$new_balance, $date]);
    
    // Log transaction
    $stmt = $pdo->prepare("INSERT INTO wallet_transactions (wallet_type, type, amount, balance_after, source, reference_id, transaction_date, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$wallet_type, $type, $amount, $new_balance, $source, $reference_id, $date, $notes]);
    
    return $new_balance;
}

/**
 * Get wallet transaction history
 */
function getWalletTransactions($pdo, $limit = 50) {
    try {
        $stmt = $pdo->query("
            SELECT wt.*, p.name as party_name, p.party_code 
            FROM wallet_transactions wt
            LEFT JOIN parties p ON wt.reference_id = p.id
            ORDER BY wt.transaction_date DESC, wt.id DESC 
            LIMIT $limit
        ");
        return $stmt->fetchAll();
    } catch(PDOException $e) {
        return [];
    }
}


// ============================================
// PARTY LEDGER FUNCTIONS
// ============================================

/**
 * Get party balance for specific currency
 */
function getPartyBalance($pdo, $party_id, $currency = 'INR') {
    if(!$party_id) return 0;
    try {
        $stmt = $pdo->prepare("SELECT balance_after FROM party_ledger WHERE party_id = ? AND currency = ? ORDER BY id DESC LIMIT 1");
        $stmt->execute([$party_id, $currency]);
        $row = $stmt->fetch();
        return $row ? floatval($row['balance_after']) : 0;
    } catch(PDOException $e) {
        return 0;
    }
}

/**
 * Get complete party balance (INR + USDT)
 */
function getPartyCompleteBalance($pdo, $party_id) {
    $inr = getPartyBalance($pdo, $party_id, 'INR');
    $usdt = getPartyBalance($pdo, $party_id, 'USDT');
    return [
        'inr' => $inr,
        'usdt' => $usdt
    ];
}

/**
 * Update party ledger
 */
function updatePartyLedger($pdo, $party_id, $type, $amount, $currency, $date, $notes, $trade_id = null) {
    if(!$party_id || $amount <= 0) return;
    
    $current = getPartyBalance($pdo, $party_id, $currency);
    $new_balance = ($type == 'credit') ? $current + $amount : $current - $amount;
    
    try {
        $stmt = $pdo->prepare("INSERT INTO party_ledger (party_id, trade_id, type, amount, currency, balance_after, transaction_date, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$party_id, $trade_id, $type, $amount, $currency, $new_balance, $date, $notes]);
        return $new_balance;
    } catch(PDOException $e) {
        return $current;
    }
}

/**
 * Get party ledger entries
 */
function getPartyLedger($pdo, $party_id, $limit = 100) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM party_ledger WHERE party_id = ? ORDER BY transaction_date DESC, id DESC LIMIT ?");
        $stmt->execute([$party_id, $limit]);
        return $stmt->fetchAll();
    } catch(PDOException $e) {
        return [];
    }
}


// ============================================
// LIQUIDITY FUNCTIONS
// ============================================

/**
 * Add liquidity and deduct from wallet
 */
function addLiquidity($pdo, $source_type, $party_id, $wallet_source, $usdt_quantity, $buy_rate, $date, $notes) {
    $total_cost = $usdt_quantity * $buy_rate;
    
    // Deduct from wallet
    updateWallet($pdo, $wallet_source, 'debit', $total_cost, 'liquidity', null, $date, "Liquidity buy: $usdt_quantity USDT @ ₹$buy_rate");
    
    // Add liquidity
    $sql = "INSERT INTO liquidity (source_type, party_id, wallet_source, usdt_quantity, buy_rate, total_cost, remaining_quantity, liquidity_date, notes) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$source_type, $party_id, $wallet_source, $usdt_quantity, $buy_rate, $total_cost, $usdt_quantity, $date, $notes]);
    
    return $pdo->lastInsertId();
}

/**
 * Get available liquidity
 */
function getAvailableLiquidity($pdo) {
    try {
        $stmt = $pdo->query("SELECT id, source_type, party_id, usdt_quantity, buy_rate, remaining_quantity FROM liquidity WHERE remaining_quantity > 0 ORDER BY buy_rate ASC");
        return $stmt->fetchAll();
    } catch(PDOException $e) {
        return [];
    }
}

/**
 * Use liquidity for trade
 */
function useLiquidity($pdo, $liquidity_id, $usdt_quantity) {
    $stmt = $pdo->prepare("UPDATE liquidity SET used_quantity = used_quantity + ?, remaining_quantity = remaining_quantity - ? WHERE id = ?");
    $stmt->execute([$usdt_quantity, $usdt_quantity, $liquidity_id]);
    
    // Check if fully used
    $stmt = $pdo->prepare("SELECT remaining_quantity FROM liquidity WHERE id = ?");
    $stmt->execute([$liquidity_id]);
    $remaining = $stmt->fetch()['remaining_quantity'];
    if($remaining <= 0) {
        $stmt = $pdo->prepare("UPDATE liquidity SET status = 'fully_used' WHERE id = ?");
        $stmt->execute([$liquidity_id]);
    }
    return true;
}


// ============================================
// TRADE FUNCTIONS
// ============================================

/**
 * Get trade by ID
 */
function getTradeById($pdo, $trade_id) {
    try {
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
        return $stmt->fetch();
    } catch(PDOException $e) {
        return null;
    }
}

/**
 * Get all trades
 */
function getAllTrades($pdo) {
    try {
        $stmt = $pdo->query("
            SELECT t.*, 
                   bp.name as buy_name, 
                   sp.name as sell_name 
            FROM trades t
            LEFT JOIN parties bp ON t.buy_party_id = bp.id
            LEFT JOIN parties sp ON t.sell_party_id = sp.id
            ORDER BY t.trade_date DESC, t.id DESC
        ");
        return $stmt->fetchAll();
    } catch(PDOException $e) {
        return [];
    }
}

/**
 * Get trade payments
 */
function getTradePayments($pdo, $trade_id) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM trade_payments WHERE trade_id = ? ORDER BY transaction_date DESC");
        $stmt->execute([$trade_id]);
        return $stmt->fetchAll();
    } catch(PDOException $e) {
        return [];
    }
}

/**
 * Calculate trade payment summary
 */
function calculateTradeSummary($pdo, $trade_id) {
    $payments = getTradePayments($pdo, $trade_id);
    $total_received = 0;
    $total_given = 0;
    
    foreach($payments as $p) {
        if($p['payment_type'] == 'inr_received') {
            $total_received += $p['amount'];
        } elseif($p['payment_type'] == 'usdt_given' || $p['payment_type'] == 'inr_given') {
            $total_given += $p['amount'];
        }
    }
    
    return [
        'total_received' => $total_received,
        'total_given' => $total_given,
        'count' => count($payments)
    ];
}


// ============================================
// STATUS & BADGE FUNCTIONS
// ============================================

/**
 * Get payment status badge class
 */
function getPaymentStatusBadge($status) {
    $colors = [
        'no_payment' => 'badge-no_payment',
        'advance' => 'badge-advance_received',
        'advance_received' => 'badge-advance_received',
        'advance_given_usdt' => 'badge-advance_given_usdt',
        'advance_given_inn' => 'badge-advance_given_inn',
        'partial' => 'badge-partial',
        'full_settled' => 'badge-full_settled',
        'overpaid' => 'badge-overpaid',
        'adjustment' => 'badge-adjustment'
    ];
    return isset($colors[$status]) ? $colors[$status] : 'badge-no_payment';
}

/**
 * Get payment status label
 */
function getStatusLabel($status) {
    $labels = [
        'no_payment' => '❌ No Payment',
        'advance' => '📊 Advance',
        'advance_received' => '📥 Advance Received',
        'advance_given_usdt' => '📤 Advance Given (USDT)',
        'advance_given_inn' => '📤 Advance Given (INR)',
        'partial' => '⏳ Partial',
        'full_settled' => '✅ Full Settled',
        'overpaid' => '⚠️ Overpaid',
        'adjustment' => '🔄 Adjustment'
    ];
    return isset($labels[$status]) ? $labels[$status] : $status;
}


// ============================================
// REPORT FUNCTIONS
// ============================================

/**
 * Get total profit
 */
function getTotalProfit($pdo) {
    try {
        $stmt = $pdo->query("SELECT COALESCE(SUM(profit_loss), 0) as total FROM trades");
        $row = $stmt->fetch();
        return floatval($row['total']);
    } catch(PDOException $e) {
        return 0;
    }
}

/**
 * Get today's profit
 */
function getTodayProfit($pdo) {
    try {
        $stmt = $pdo->query("SELECT COALESCE(SUM(profit_loss), 0) as total FROM trades WHERE trade_date = CURDATE()");
        $row = $stmt->fetch();
        return floatval($row['total']);
    } catch(PDOException $e) {
        return 0;
    }
}

/**
 * Get monthly profit
 */
function getMonthProfit($pdo, $month, $year) {
    try {
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(profit_loss), 0) as total FROM trades WHERE MONTH(trade_date) = ? AND YEAR(trade_date) = ?");
        $stmt->execute([$month, $year]);
        $row = $stmt->fetch();
        return floatval($row['total']);
    } catch(PDOException $e) {
        return 0;
    }
}

/**
 * Get party-wise profit
 */
function getPartyWiseProfit($pdo, $party_id) {
    try {
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(profit_loss), 0) as total FROM trades WHERE buy_party_id = ? OR sell_party_id = ?");
        $stmt->execute([$party_id, $party_id]);
        $row = $stmt->fetch();
        return floatval($row['total']);
    } catch(PDOException $e) {
        return 0;
    }
}

/**
 * Get pending trades count
 */
function getPendingTradesCount($pdo) {
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM trades WHERE payment_status NOT IN ('full_settled', 'overpaid')");
        $row = $stmt->fetch();
        return intval($row['total']);
    } catch(PDOException $e) {
        return 0;
    }
}

/**
 * Get total pending amount
 */
function getTotalPendingAmount($pdo) {
    try {
        $stmt = $pdo->query("SELECT COALESCE(SUM(pending_inr), 0) as total FROM trades");
        $row = $stmt->fetch();
        return floatval($row['total']);
    } catch(PDOException $e) {
        return 0;
    }
}


// ============================================
// VALIDATION FUNCTIONS
// ============================================

/**
 * Validate date format
 */
function validateDate($date, $format = 'Y-m-d') {
    $d = DateTime::createFromFormat($format, $date);
    return $d && $d->format($format) === $date;
}

/**
 * Validate amount
 */
function validateAmount($amount) {
    return is_numeric($amount) && $amount > 0;
}

/**
 * Validate party exists
 */
function partyExists($pdo, $party_id) {
    try {
        $stmt = $pdo->prepare("SELECT id FROM parties WHERE id = ?");
        $stmt->execute([$party_id]);
        return $stmt->fetch() ? true : false;
    } catch(PDOException $e) {
        return false;
    }
}


// ============================================
// FORMATTING FUNCTIONS
// ============================================

/**
 * Format currency
 */
function formatCurrency($amount, $currency = 'INR') {
    if($currency == 'INR') {
        return '₹' . number_format($amount, 2);
    } else {
        return number_format($amount, 2) . ' USDT';
    }
}

/**
 * Format date
 */
function formatDate($date, $format = 'd-M-Y') {
    if(!$date) return '';
    return date($format, strtotime($date));
}

/**
 * Format trade number
 */
function formatTradeNo($trade_no) {
    return '<strong>' . htmlspecialchars($trade_no) . '</strong>';
}


// ============================================
// DEBUG FUNCTIONS
// ============================================

/**
 * Debug function - print array
 */
function debug_print($data, $label = 'Debug') {
    echo "<pre style='background:#f4f4f4; padding:15px; border:1px solid #ddd; margin:10px 0; border-radius:4px;'>";
    echo "<strong>$label:</strong>\n";
    print_r($data);
    echo "</pre>";
}

/**
 * Log error
 */
function logError($message, $data = null) {
    $log = date('Y-m-d H:i:s') . " - " . $message;
    if($data) {
        $log .= "\n" . print_r($data, true);
    }
    error_log($log);
}


// ============================================
// INITIALIZATION FUNCTIONS
// ============================================

/**
 * Check if tables exist
 */
function checkTables($pdo) {
    $tables = ['parties', 'trades', 'liquidity', 'wallet_transactions', 'party_ledger', 'trade_payments'];
    $missing = [];
    
    foreach($tables as $table) {
        try {
            $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
            if(!$stmt->fetch()) {
                $missing[] = $table;
            }
        } catch(PDOException $e) {
            $missing[] = $table;
        }
    }
    
    return $missing;
}

/**
 * Initialize wallet if empty
 */
function initWallet($pdo) {
    $easypay = getWalletBalance($pdo, 'easypay');
    $bank = getWalletBalance($pdo, 'bank');
    
    if($easypay == 0) {
        try {
            $stmt = $pdo->prepare("INSERT INTO easypay_wallet (balance, updated_date) VALUES (0, CURDATE())");
            $stmt->execute();
        } catch(PDOException $e) {}
    }
    
    if($bank == 0) {
        try {
            $stmt = $pdo->prepare("INSERT INTO bank_wallet (balance, updated_date) VALUES (0, CURDATE())");
            $stmt->execute();
        } catch(PDOException $e) {}
    }
}

// ============================================
// COMPLETE STATUS FUNCTIONS
// ============================================

/**
 * Get trade status based on pending amount
 */
function getTradeStatus($trade) {
    $pending_inr = $trade['sell_amount'] - ($trade['total_received_inr'] ?? 0);
    
    if($pending_inr < 0) {
        return 'overpaid';
    } elseif($pending_inr == 0) {
        return 'full_settled';
    } elseif(($trade['total_received_inr'] ?? 0) > 0) {
        return 'partial';
    } else {
        return 'no_payment';
    }
}

/**
 * Get status badge with color
 */
function getStatusBadgeHtml($status) {
    $badge_class = getPaymentStatusBadge($status);
    $label = getStatusLabel($status);
    return '<span class="badge ' . $badge_class . '">' . $label . '</span>';
}

// ============================================
// CALL INITIALIZATION ON LOAD
// ============================================
// Note: This will run when functions.php is included
// Uncomment if needed
// if(isset($pdo)) {
//     initWallet($pdo);
// }

?>