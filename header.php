<?php
// ============================================
// NO OUTPUT BEFORE THIS LINE - NO SPACES
// ============================================
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OTC Arbitrage Manager</title>
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background:#f4f6f9; color:#333; }
        .container { max-width:1200px; margin:0 auto; padding:0 15px; }
        .navbar { background:#2c3e50; color:white; padding:10px 0; box-shadow:0 2px 5px rgba(0,0,0,0.1); position:sticky; top:0; z-index:1000; }
        .navbar .container { display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; }
        .nav-brand a { color:white; font-size:22px; font-weight:bold; text-decoration:none; }
        .nav-menu { display:flex; list-style:none; gap:3px; flex-wrap:wrap; }
        .nav-menu a { color:white; text-decoration:none; padding:8px 12px; display:block; transition:0.3s; font-size:13px; border-radius:4px; }
        .nav-menu a:hover { background:#34495e; }
        .nav-menu a.active { background:#3498db; }
        .dropdown { position:relative; display:inline-block; }
        .dropdown-content { display:none; position:absolute; background:#34495e; min-width:180px; box-shadow:0 8px 16px rgba(0,0,0,0.2); border-radius:4px; z-index:1001; }
        .dropdown:hover .dropdown-content { display:block; }
        .dropdown-content a { color:white; padding:10px 15px; text-decoration:none; display:block; font-size:13px; }
        .dropdown-content a:hover { background:#2c3e50; }
        .main-content { min-height:calc(100vh - 140px); padding:30px 0; }
        
        .stats-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(170px,1fr)); gap:20px; margin-bottom:30px; }
        .stat-card { background:white; padding:20px; border-radius:8px; box-shadow:0 2px 10px rgba(0,0,0,0.05); display:flex; align-items:center; gap:15px; }
        .stat-icon { font-size:30px; }
        .stat-info label { display:block; font-size:11px; color:#777; text-transform:uppercase; }
        .stat-info span { font-size:20px; font-weight:bold; }
        .profit { color:#27ae60; } .loss { color:#e74c3c; } .text-warning { color:#f39c12; } .text-info { color:#3498db; }
        
        .card { background:white; padding:20px; border-radius:8px; box-shadow:0 2px 10px rgba(0,0,0,0.05); margin-bottom:20px; }
        .card h3 { margin-bottom:15px; color:#2c3e50; border-bottom:2px solid #3498db; padding-bottom:10px; }
        .row { display:grid; grid-template-columns:1fr 1fr; gap:20px; }
        @media (max-width:768px) { .row { grid-template-columns:1fr; } }
        
        .form-group { margin-bottom:15px; }
        .form-group label { display:block; font-weight:600; margin-bottom:5px; color:#555; font-size:14px; }
        .form-group input, .form-group select, .form-group textarea { width:100%; padding:10px; border:1px solid #ddd; border-radius:4px; font-size:14px; }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus { border-color:#3498db; outline:none; box-shadow:0 0 5px rgba(52,152,219,0.3); }
        .form-row { display:grid; grid-template-columns:1fr 1fr 1fr; gap:15px; }
        @media (max-width:768px) { .form-row { grid-template-columns:1fr; } }
        
        .btn { display:inline-block; padding:10px 20px; border:none; border-radius:4px; font-size:14px; cursor:pointer; text-decoration:none; transition:0.3s; }
        .btn-primary { background:#3498db; color:white; } .btn-primary:hover { background:#2980b9; }
        .btn-success { background:#2ecc71; color:white; } .btn-success:hover { background:#27ae60; }
        .btn-warning { background:#f39c12; color:white; } .btn-warning:hover { background:#e67e22; }
        .btn-danger { background:#e74c3c; color:white; } .btn-danger:hover { background:#c0392b; }
        .btn-info { background:#1abc9c; color:white; } .btn-info:hover { background:#16a085; }
        .btn-secondary { background:#95a5a6; color:white; } .btn-secondary:hover { background:#7f8c8d; }
        .btn-sm { padding:5px 12px; font-size:12px; }
        .btn-group { display:flex; gap:10px; flex-wrap:wrap; }
        
        .table { width:100%; border-collapse:collapse; }
        .table th, .table td { padding:10px 12px; text-align:left; border-bottom:1px solid #eee; }
        .table th { background:#f8f9fa; font-weight:600; font-size:13px; }
        .table-striped tbody tr:nth-child(odd) { background:#f8f9fa; }
        .table-striped tbody tr:hover { background:#e8f4fd; }
        .table-responsive { overflow-x:auto; }
        
        .badge { display:inline-block; padding:3px 10px; border-radius:12px; font-size:11px; font-weight:600; }
        .badge-no_payment { background:#95a5a6; color:white; }
        .badge-advance_received { background:#f39c12; color:white; }
        .badge-advance_given_usdt { background:#3498db; color:white; }
        .badge-advance_given_inn { background:#1abc9c; color:white; }
        .badge-partial { background:#e67e22; color:white; }
        .badge-full_settled { background:#27ae60; color:white; }
        .badge-overpaid { background:#e74c3c; color:white; }
        .badge-adjustment { background:#8e44ad; color:white; }
        
        .alert { padding:15px; border-radius:4px; margin-bottom:20px; }
        .alert-success { background:#d4edda; color:#155724; border:1px solid #c3e6cb; }
        .alert-danger { background:#f8d7da; color:#721c24; border:1px solid #f5c6cb; }
        .alert-warning { background:#fff3cd; color:#856404; border:1px solid #ffeeba; }
        .alert-info { background:#d1ecf1; color:#0c5460; border:1px solid #bee5eb; }
        
        .page-title { display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; flex-wrap:wrap; }
        .page-title h2 { color:#2c3e50; }
        
        footer { background:#2c3e50; color:white; text-align:center; padding:15px 0; margin-top:30px; }
        .text-center { text-align:center; }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <div class="nav-brand"><a href="index.php">💰 OTC Arbitrage</a></div>
            <div class="nav-menu">
                <a href="index.php">Dashboard</a>
                <div class="dropdown">
                    <a href="#">Parties ▼</a>
                    <div class="dropdown-content">
                        <a href="parties.php">All Parties</a>
                        <a href="add_party.php">+ Add Party</a>
                    </div>
                </div>
                <div class="dropdown">
                    <a href="#">Trades ▼</a>
                    <div class="dropdown-content">
                        <a href="trades.php">All Trades</a>
                        <a href="add_trade.php">+ Add Trade</a>
                    </div>
                </div>
                <div class="dropdown">
                    <a href="#">Liquidity ▼</a>
                    <div class="dropdown-content">
                        <a href="liquidity.php">💰 View Liquidity</a>
                        <a href="add_liquidity.php">➕ Add Liquidity</a>
                    </div>
                </div>
                <div class="dropdown">
                    <a href="#">Wallet ▼</a>
                    <div class="dropdown-content">
                        <a href="wallet.php">💰 Wallet Balance</a>
                        <a href="add_wallet.php">➕ Add Money</a>
                    </div>
                </div>
                <div class="dropdown">
                    <a href="#">Funds ▼</a>
                    <div class="dropdown-content">
                        <a href="funds.php">💰 Fund Management</a>
                    </div>
                </div>
                <div class="dropdown">
                    <a href="#">Reports ▼</a>
                    <div class="dropdown-content">
                        <a href="report_daily.php">📊 Daily P&L</a>
                        <a href="report_monthly.php">📈 Monthly P&L</a>
                        <a href="report_party.php">👤 Party-wise</a>
                        <a href="report_pending.php">⏳ Pending</a>
                    </div>
                </div>
                <?php
                $navUser = function_exists('currentUser') ? currentUser() : null;
                if ($navUser):
                ?>
                <div class="dropdown">
                    <a href="#"><?php echo htmlspecialchars($navUser['name'] ?: $navUser['email']); ?> ▼</a>
                    <div class="dropdown-content">
                        <a href="logout.php">Logout</a>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </nav>
    <div class="main-content">