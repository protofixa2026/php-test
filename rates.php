<?php include 'db.php'; include 'functions.php'; include 'header.php'; $rates = getLatestRates($pdo); ?>
<div class="container">
    <h2>Exchange Rates Entry</h2>
    <div class="row">
        <div class="card"><h3>Current Rates</h3>
            <table class="table">
                <tr><td>CoinDCX</td><td>₹<?php echo number_format($rates['coindcx'], 2); ?></td></tr>
                <tr><td>CoinSwitch</td><td>₹<?php echo number_format($rates['coinswitch'], 2); ?></td></tr>
                <tr><td><strong>Spread</strong></td><td class="<?php echo ($rates['coinswitch'] - $rates['coindcx']) > 0 ? 'profit' : 'loss'; ?>">₹<?php echo number_format($rates['coinswitch'] - $rates['coindcx'], 2); ?></td></tr>
            </table>
        </div>
        <div class="card"><h3>Enter New Rate</h3>
            <form action="save_rate.php" method="POST">
                <div class="form-group"><label>Exchange</label>
                    <select name="exchange" required><option value="coindcx">CoinDCX</option><option value="coinswitch">CoinSwitch</option></select>
                </div>
                <div class="form-group"><label>USDT Rate (₹)</label>
                    <input type="number" step="0.01" name="usdt_rate" required>
                </div>
                <button type="submit" class="btn btn-primary">Save Rate</button>
            </form>
        </div>
    </div>
</div>
<?php include 'footer.php'; ?>