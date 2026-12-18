<?php
include 'db.php';
$id = isset($_GET['id']) ? $_GET['id'] : 0;
if($id) {
    try {
        $stmt = $pdo->prepare("DELETE FROM parties WHERE id = ?");
        $stmt->execute([$id]);
        header("Location: parties.php?msg=Party deleted successfully");
    } catch(Exception $e) {
        header("Location: parties.php?error=Cannot delete - Party has existing trades");
    }
} else {
    header("Location: parties.php");
}
exit();
?>