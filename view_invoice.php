<?php
require_once 'config.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Fetch current details
$stmt = $pdo->prepare("SELECT * FROM invoices WHERE id = ?");
$stmt->execute([$id]);
$invoice = $stmt->fetch();

if (!$invoice) {
    header("Location: dashboard.php?err=" . urlencode("Invoice not found."));
    exit();
}

$status = isset($invoice['status']) ? $invoice['status'] : 'Pending';
$badgeClass = 'bg-secondary';
if ($status == 'Verified') $badgeClass = 'bg-primary';
if ($status == 'Paid') $badgeClass = 'bg-success';
if ($status == 'Rejected') $badgeClass = 'bg-danger';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice Details - #<?= htmlspecialchars($invoice['invoice_no']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        @media print {
            body * {
                visibility: hidden;
            }
            .print-container, .print-container * {
                visibility: visible;
            }
            .print-container {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-custom sticky-top no-print">
  <div class="container-fluid px-4">
    <a class="navbar-brand" href="dashboard.php"><i class="bi bi-receipt"></i> E-Bills AI</a>
    <div class="collapse navbar-collapse" id="navbarText">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <li class="nav-item"><a class="nav-link" href="dashboard.php">Dashboard</a></li>
      </ul>
      <span class="navbar-text">
        <span class="me-3">Welcome, <strong><?= htmlspecialchars($_SESSION['username']) ?></strong></span>
        <a href="logout.php" class="btn btn-sm btn-outline-danger">Logout</a>
      </span>
    </div>
  </div>
</nav>

<div class="container mt-5 fade-in print-container">
    <div class="d-flex justify-content-between align-items-center mb-4 no-print">
        <h2 class="fw-bold">Invoice Details</h2>
        <div>
            <button onclick="window.print()" class="btn btn-primary-custom text-white me-2"><i class="bi bi-printer"></i> Print</button>
            <a href="edit.php?id=<?= $invoice['id'] ?>" class="btn btn-warning"><i class="bi bi-pencil"></i> Edit</a>
            <a href="dashboard.php" class="btn btn-secondary ms-2">Back</a>
        </div>
    </div>

    <div class="row">
        <!-- Invoice Data Panel -->
        <div class="col-md-5 mb-4">
            <div class="glass-panel p-4 h-100">
                <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-4">
                    <h4 class="mb-0 text-primary-custom">Data Summary</h4>
                    <span class="badge <?= $badgeClass ?> fs-6"><?= htmlspecialchars($status) ?></span>
                </div>
                
                <table class="table table-borderless">
                    <tbody>
                        <tr>
                            <td class="text-muted fw-bold w-25">Invoice #</td>
                            <td class="fs-5"><?= htmlspecialchars($invoice['invoice_no'] ?: 'N/A') ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted fw-bold">Date</td>
                            <td class="fs-5"><?= htmlspecialchars($invoice['date'] ?: 'N/A') ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted fw-bold">Vendor</td>
                            <td class="fs-5"><?= htmlspecialchars($invoice['vendor'] ?: 'N/A') ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted fw-bold">Amount</td>
                            <td class="fs-4 text-success fw-bold"><?= htmlspecialchars($invoice['amount'] ?: 'N/A') ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted fw-bold">Uploaded</td>
                            <td><?= htmlspecialchars($invoice['created_at']) ?></td>
                        </tr>
                    </tbody>
                </table>
                
                <div class="mt-4 pt-3 border-top">
                    <h6 class="text-muted fw-bold mb-3">Raw Extracted Text:</h6>
                    <pre class="bg-light p-3 rounded border text-secondary" style="white-space: pre-wrap; font-size: 0.85rem; max-height: 250px; overflow-y: auto;"><?= htmlspecialchars($invoice['extracted_text']) ?></pre>
                </div>
            </div>
        </div>

        <!-- Document Preview Panel -->
        <div class="col-md-7 mb-4">
            <div class="glass-panel p-3 h-100 text-center bg-light">
                <h6 class="text-muted text-start mb-3">Original Document</h6>
                <?php
                    $ext = strtolower(pathinfo($invoice['file_path'], PATHINFO_EXTENSION));
                    if(in_array($ext, ['png', 'jpg', 'jpeg'])) {
                        echo '<img src="'.htmlspecialchars($invoice['file_path']).'" class="img-fluid border rounded" alt="Invoice Image" style="max-height: 800px; object-fit: contain;">';
                    } elseif ($ext == 'pdf') {
                        echo '<iframe src="'.htmlspecialchars($invoice['file_path']).'" width="100%" height="800px" class="border rounded"></iframe>';
                    } else {
                        echo '<p class="text-muted my-5">Preview not available for this file type.</p>';
                        echo '<a href="'.htmlspecialchars($invoice['file_path']).'" class="btn btn-info" target="_blank">Download File</a>';
                    }
                ?>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
