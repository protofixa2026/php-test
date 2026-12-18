<?php include 'db.php'; include 'functions.php'; include 'header.php'; ?>
<div class="container">
    <div class="page-title">
        <h2>💰 USDT Liquidity</h2>
        <a href="add_liquidity.php" class="btn btn-success">+ Add Liquidity</a>
    </div>
    
    <?php if(isset($_GET['msg'])): ?>
        <div class="alert alert-success"><?php echo $_GET['msg']; ?></div>
    <?php endif; ?>
    
    <div class="card">
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Source</th>
                        <th>Party</th>
                        <th>USDT</th>
                        <th>Buy Rate</th>
                        <th>Total Cost</th>
                        <th>Used</th>
                        <th>Remaining</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php 
                $stmt = $pdo->query("SELECT l.*, p.name as party_name FROM liquidity l LEFT JOIN parties p ON l.party_id = p.id ORDER BY l.id DESC");
                $liquidity = $stmt->fetchAll(); 
                ?>
                <?php foreach($liquidity as $l): ?>
                <tr>
                    <td><?php echo $l['id']; ?></td>
                    <td><strong><?php echo strtoupper($l['source_type']); ?></strong></td>
                    <td><?php echo $l['party_name'] ?? 'N/A'; ?></td>
                    <td><?php echo number_format($l['usdt_quantity'], 2); ?></td>
                    <td>₹<?php echo number_format($l['buy_rate'], 2); ?></td>
                    <td>₹<?php echo number_format($l['total_cost'], 2); ?></td>
                    <td><?php echo number_format($l['used_quantity'], 2); ?></td>
                    <td><strong><?php echo number_format($l['remaining_quantity'], 2); ?></strong></td>
                    <td>
                        <span class="badge <?php echo $l['remaining_quantity'] > 0 ? 'badge-advance_received' : 'badge-full_settled'; ?>">
                            <?php echo $l['remaining_quantity'] > 0 ? 'Available' : 'Fully Used'; ?>
                        </span>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include 'footer.php'; ?>