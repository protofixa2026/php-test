<?php include 'db.php'; include 'functions.php'; include 'header.php';

$month = isset($_GET['month']) ? $_GET['month'] : date('m');
$year = isset($_GET['year']) ? $_GET['year'] : date('Y');

$stmt = $pdo->prepare("SELECT * FROM trades WHERE MONTH(trade_date) = ? AND YEAR(trade_date) = ? ORDER BY trade_date DESC");
$stmt->execute([$month, $year]);
$trades = $stmt->fetchAll();

$total_profit = 0;
$total_usdt = 0;
$total_trades = count($trades);
foreach($trades as $t) {
    $total_profit += $t['profit_loss'];
    $total_usdt += $t['usdt_quantity'];
}

// Daily breakdown
$daily = [];
foreach($trades as $t) {
    $d = $t['trade_date'];
    if(!isset($daily[$d])) $daily[$d] = ['profit' => 0, 'count' => 0];
    $daily[$d]['profit'] += $t['profit_loss'];
    $daily[$d]['count']++;
}
?>

<div class="container">
    <div class="page-title">
        <h2>📈 Monthly P&L Report - <?php echo date('F Y', strtotime("$year-$month-01")); ?></h2>
    </div>
    
    <div class="filter-bar">
        <form method="GET" class="form-row">
            <div class="form-group">
                <label>Month</label>
                <select name="month">
                    <?php for($m=1; $m<=12; $m++): ?>
                        <option value="<?php echo str_pad($m,2,'0',STR_PAD_LEFT); ?>" <?php echo $month==str_pad($m,2,'0',STR_PAD_LEFT)?'selected':''; ?>>
                            <?php echo date('F', mktime(0,0,0,$m,1)); ?>
                        </option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Year</label>
                <select name="year">
                    <?php for($y=date('Y'); $y>=2020; $y--): ?>
                        <option value="<?php echo $y; ?>" <?php echo $year==$y?'selected':''; ?>><?php echo $y; ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="form-group" style="align-self:flex-end;">
                <button type="submit" class="btn btn-primary">View Report</button>
                <a href="report_monthly.php" class="btn btn-secondary">Current</a>
            </div>
        </form>
    </div>
    
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">📈</div>
            <div class="stat-info">
                <label>Total P&L</label>
                <span class="<?php echo $total_profit >= 0 ? 'profit' : 'loss'; ?>">₹<?php echo number_format($total_profit, 2); ?></span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">🪙</div>
            <div class="stat-info">
                <label>Total USDT</label>
                <span><?php echo number_format($total_usdt, 2); ?></span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">📊</div>
            <div class="stat-info">
                <label>Total Trades</label>
                <span><?php echo $total_trades; ?></span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">📅</div>
            <div class="stat-info">
                <label>Trading Days</label>
                <span><?php echo count($daily); ?></span>
            </div>
        </div>
    </div>
    
    <div class="row">
        <div class="card">
            <h3>📊 Daily Breakdown</h3>
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead><tr><th>Date</th><th>Trades</th><th>P&L</th></tr></thead>
                    <tbody>
                    <?php foreach($daily as $date => $data): ?>
                    <tr>
                        <td><?php echo date('d-M-Y', strtotime($date)); ?></td>
                        <td><?php echo $data['count']; ?></td>
                        <td class="<?php echo $data['profit'] >= 0 ? 'profit' : 'loss'; ?>">₹<?php echo number_format($data['profit'], 2); ?></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <div class="card">
            <h3>📋 All Trades</h3>
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead><tr><th>Date</th><th>Party</th><th>USDT</th><th>P&L</th></tr></thead>
                    <tbody>
                    <?php foreach($trades as $t): ?>
                    <tr>
                        <td><?php echo $t['trade_date']; ?></td>
                        <td><?php echo getPartyName($pdo, $t['party_id']); ?></td>
                        <td><?php echo number_format($t['usdt_quantity'], 2); ?></td>
                        <td class="<?php echo $t['profit_loss'] >= 0 ? 'profit' : 'loss'; ?>">₹<?php echo number_format($t['profit_loss'], 2); ?></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>