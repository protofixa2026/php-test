<?php
include 'db.php';
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $stmt = $pdo->prepare("INSERT INTO exchange_rates (exchange, usdt_rate, entry_date, entry_time) VALUES (?, ?, CURDATE(), CURTIME())");
    $stmt->execute([$_POST['exchange'], $_POST['usdt_rate']]);
    header("Location: rates.php?msg=Rate saved successfully");
    exit();
}
?>