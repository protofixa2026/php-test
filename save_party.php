<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include 'db.php';

if($_SERVER['REQUEST_METHOD'] != 'POST') {
    header("Location: add_party.php?error=Invalid request");
    exit();
}

// Check required fields
if(empty($_POST['party_code']) || empty($_POST['name'])) {
    header("Location: add_party.php?error=Party Code and Name are required");
    exit();
}

try {
    $sql = "INSERT INTO parties (party_code, name, phone, email, address, type, payment_mode, gst, pan) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $pdo->prepare($sql);
    $result = $stmt->execute([
        $_POST['party_code'], 
        $_POST['name'], 
        $_POST['phone'] ?? '', 
        $_POST['email'] ?? '',
        $_POST['address'] ?? '', 
        $_POST['type'] ?? 'individual', 
        $_POST['payment_mode'] ?? 'bank', 
        $_POST['gst'] ?? '', 
        $_POST['pan'] ?? ''
    ]);
    
    if($result) {
        // ✅ CORRECT REDIRECT - parties.php pe jaana chahiye
        header("Location: parties.php?msg=Party added successfully ✅");
        exit();
    } else {
        header("Location: add_party.php?error=Failed to save party");
        exit();
    }
    
} catch(PDOException $e) {
    header("Location: add_party.php?error=" . urlencode($e->getMessage()));
    exit();
}
?>