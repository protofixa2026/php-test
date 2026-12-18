<?php 
error_reporting(E_ALL);
ini_set('display_errors', 1);
include 'db.php'; 
include 'header.php'; 
?>

<div class="container">
    <div class="page-title">
        <h2>➕ Add New Party</h2>
        <a href="parties.php" class="btn btn-secondary">⬅️ Back to Parties</a>
    </div>
    
    <?php if(isset($_GET['error'])): ?>
        <div class="alert alert-danger">❌ <?php echo htmlspecialchars($_GET['error']); ?></div>
    <?php endif; ?>
    
    <div class="card">
        <form action="save_party.php" method="POST">
            <div class="form-row">
                <div class="form-group">
                    <label>Party Code *</label>
                    <input type="text" name="party_code" value="P-<?php echo date('Y') . str_pad(rand(100,999),3,'0',STR_PAD_LEFT); ?>" required>
                </div>
                <div class="form-group">
                    <label>Party Name *</label>
                    <input type="text" name="name" required>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Phone</label>
                    <input type="text" name="phone">
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email">
                </div>
            </div>
            
            <div class="form-group">
                <label>Address</label>
                <textarea name="address" rows="2"></textarea>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Type</label>
                    <select name="type">
                        <option value="individual">Individual</option>
                        <option value="company">Company</option>
                        <option value="exchange">Exchange</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Payment Mode</label>
                    <select name="payment_mode">
                        <option value="easypay">EasyPay</option>
                        <option value="bank">Bank</option>
                        <option value="upi">UPI</option>
                        <option value="cash">Cash</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>GST (if any)</label>
                    <input type="text" name="gst">
                </div>
            </div>
            
            <div class="form-group">
                <label>PAN</label>
                <input type="text" name="pan">
            </div>
            
            <button type="submit" class="btn btn-primary">💾 Save Party</button>
            <a href="parties.php" class="btn btn-secondary">Cancel</a>
        </form>
    </div>
</div>

<?php include 'footer.php'; ?>