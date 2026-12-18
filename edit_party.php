<?php include 'db.php'; include 'header.php';
$id = isset($_GET['id']) ? $_GET['id'] : 0;
$stmt = $pdo->prepare("SELECT * FROM parties WHERE id = ?");
$stmt->execute([$id]);
$party = $stmt->fetch();
if(!$party) { header("Location: parties.php"); exit(); }
?>
<div class="container">
    <div class="page-title">
        <h2>✏️ Edit Party: <?php echo $party['name']; ?></h2>
        <a href="parties.php" class="btn btn-secondary">⬅️ Back</a>
    </div>
    
    <div class="card">
        <form action="update_party.php" method="POST">
            <input type="hidden" name="id" value="<?php echo $party['id']; ?>">
            <div class="form-row">
                <div class="form-group">
                    <label>Party Code *</label>
                    <input type="text" name="party_code" value="<?php echo $party['party_code']; ?>" required>
                </div>
                <div class="form-group">
                    <label>Party Name *</label>
                    <input type="text" name="name" value="<?php echo $party['name']; ?>" required>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Phone</label>
                    <input type="text" name="phone" value="<?php echo $party['phone']; ?>">
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" value="<?php echo $party['email']; ?>">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Address</label>
                    <textarea name="address" rows="2"><?php echo $party['address']; ?></textarea>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Type</label>
                    <select name="type">
                        <option value="individual" <?php echo $party['type']=='individual'?'selected':''; ?>>Individual</option>
                        <option value="company" <?php echo $party['type']=='company'?'selected':''; ?>>Company</option>
                        <option value="exchange" <?php echo $party['type']=='exchange'?'selected':''; ?>>Exchange</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Payment Mode</label>
                    <select name="payment_mode">
                        <option value="easypay" <?php echo $party['payment_mode']=='easypay'?'selected':''; ?>>EasyPay</option>
                        <option value="bank" <?php echo $party['payment_mode']=='bank'?'selected':''; ?>>Bank</option>
                        <option value="upi" <?php echo $party['payment_mode']=='upi'?'selected':''; ?>>UPI</option>
                        <option value="cash" <?php echo $party['payment_mode']=='cash'?'selected':''; ?>>Cash</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>GST</label>
                    <input type="text" name="gst" value="<?php echo $party['gst']; ?>">
                </div>
            </div>
            <div class="form-group">
                <label>PAN</label>
                <input type="text" name="pan" value="<?php echo $party['pan']; ?>">
            </div>
            <button type="submit" class="btn btn-primary">💾 Update Party</button>
            <a href="parties.php" class="btn btn-secondary">Cancel</a>
        </form>
    </div>
</div>
<?php include 'footer.php'; ?>