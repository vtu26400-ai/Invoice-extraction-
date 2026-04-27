<?php
require_once 'config.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);

    // Get file path before deleting
    $stmt = $pdo->prepare("SELECT file_path FROM invoices WHERE id = ?");
    $stmt->execute([$id]);
    $invoice = $stmt->fetch();

    if ($invoice) {
        if (file_exists($invoice['file_path'])) {
            unlink($invoice['file_path']); // Delete the physical file
        }

        // Delete from database
        $delStmt = $pdo->prepare("DELETE FROM invoices WHERE id = ?");
        if ($delStmt->execute([$id])) {
            header("Location: dashboard.php?msg=" . urlencode("Invoice record deleted successfully."));
            exit();
        }
    }
}

header("Location: dashboard.php?err=" . urlencode("Failed to delete record."));
exit();
?>
