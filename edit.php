<?php
require_once 'config.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$msg = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id = intval($_POST['id']);
    $invoice_no = $_POST['invoice_no'];
    $date = $_POST['date'];
    $vendor = $_POST['vendor'];
    $amount = $_POST['amount'];
    $status = $_POST['status'];

    $stmt = $pdo->prepare("UPDATE invoices SET invoice_no = ?, date = ?, vendor = ?, amount = ?, status = ? WHERE id = ?");
    if ($stmt->execute([$invoice_no, $date, $vendor, $amount, $status, $id])) {
        header("Location: dashboard.php?msg=" . urlencode("Invoice updated successfully."));
        exit();
    } else {
        $msg = "Error updating database.";
    }
}

// Fetch current details
$stmt = $pdo->prepare("SELECT * FROM invoices WHERE id = ?");
$stmt->execute([$id]);
$invoice = $stmt->fetch();

if (!$invoice) {
    header("Location: dashboard.php?err=" . urlencode("Invoice not found."));
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Invoice - E-Bills Extraction</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container mt-5">
    <div class="glass-panel p-5 fade-in" style="max-width: 600px; margin: 0 auto;">
        <h3 class="fw-bold mb-4">Edit Extracted Data</h3>
        
        <?php if($msg): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($msg) ?></div>
        <?php endif; ?>

        <form method="POST" action="edit.php">
            <input type="hidden" name="id" value="<?= $invoice['id'] ?>">
            
            <div class="mb-3">
                <label class="form-label text-muted">Invoice No</label>
                <input type="text" name="invoice_no" class="form-control" value="<?= htmlspecialchars($invoice['invoice_no'] ?? '') ?>">
            </div>
            
            <div class="mb-3">
                <label class="form-label text-muted">Date</label>
                <input type="text" name="date" class="form-control" value="<?= htmlspecialchars($invoice['date'] ?? '') ?>">
            </div>
            
            <div class="mb-3">
                <label class="form-label text-muted">Vendor Name</label>
                <input type="text" name="vendor" class="form-control" value="<?= htmlspecialchars($invoice['vendor'] ?? '') ?>">
            </div>
            
            <div class="mb-3">
                <label class="form-label text-muted">Total Amount</label>
                <input type="text" name="amount" class="form-control" value="<?= htmlspecialchars($invoice['amount'] ?? '') ?>">
            </div>
            
            <div class="mb-4">
                <label class="form-label text-muted">Status</label>
                <select name="status" class="form-select">
                    <option value="Pending" <?= (isset($invoice['status']) && $invoice['status'] == 'Pending') ? 'selected' : '' ?>>Pending</option>
                    <option value="Verified" <?= (isset($invoice['status']) && $invoice['status'] == 'Verified') ? 'selected' : '' ?>>Verified</option>
                    <option value="Paid" <?= (isset($invoice['status']) && $invoice['status'] == 'Paid') ? 'selected' : '' ?>>Paid</option>
                    <option value="Rejected" <?= (isset($invoice['status']) && $invoice['status'] == 'Rejected') ? 'selected' : '' ?>>Rejected</option>
                </select>
            </div>
            
            <div class="d-flex justify-content-between mt-4">
                <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary-custom text-white">Save Changes</button>
            </div>
        </form>
    </div>
</div>
</body>
</html>
