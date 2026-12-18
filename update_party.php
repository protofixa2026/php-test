<?php
include 'db.php';
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $sql = "UPDATE parties SET party_code=?, name=?, phone=?, email=?, address=?, type=?, payment_mode=?, gst=?, pan=? WHERE id=?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $_POST['party_code'], $_POST['name'], $_POST['phone'], $_POST['email'],
        $_POST['address'], $_POST['type'], $_POST['payment_mode'], $_POST['gst'], $_POST['pan'],
        $_POST['id']
    ]);
    header("Location: parties.php?msg=Party updated successfully");
    exit();
}
?>