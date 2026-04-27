<?php
require_once 'config.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

$search = isset($_GET['search']) ? $_GET['search'] : '';
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : '';
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : '';

// Retrieve invoices
$query = "SELECT * FROM invoices WHERE 1=1";
$params = [];

if ($search) {
    $query .= " AND (invoice_no LIKE ? OR vendor LIKE ? OR date LIKE ?)";
    $searchTerm = "%$search%";
    $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm]);
}

if ($start_date) {
    $query .= " AND DATE(created_at) >= ?";
    $params[] = $start_date;
}

if ($end_date) {
    $query .= " AND DATE(created_at) <= ?";
    $params[] = $end_date;
}

$query .= " ORDER BY created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$invoices = $stmt->fetchAll();

// Analytics Queries
$stmtTotal = $pdo->query("SELECT COUNT(*) as count, SUM(CAST(REPLACE(REPLACE(amount, '$', ''), ',', '') AS DECIMAL(10,2))) as total_sum FROM invoices");
$analytics = $stmtTotal->fetch();
$totalInvoices = $analytics['count'] ?: 0;
$totalSum = number_format((float)$analytics['total_sum'], 2, '.', '');

$stmtMonth = $pdo->query("SELECT COUNT(*) FROM invoices WHERE MONTH(created_at) = MONTH(CURRENT_DATE()) AND YEAR(created_at) = YEAR(CURRENT_DATE())");
$monthInvoices = $stmtMonth->fetchColumn() ?: 0;

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - E-Bills Extraction</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-custom sticky-top">
  <div class="container-fluid px-4">
    <a class="navbar-brand" href="dashboard.php">
        <i class="bi bi-receipt"></i> E-Bills AI
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarText" aria-controls="navbarText" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarText">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <li class="nav-item">
          <a class="nav-link active" href="dashboard.php">Dashboard</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="upload.php">Upload Invoices</a>
        </li>
      </ul>
      <span class="navbar-text">
        <span class="me-3">Welcome, <strong><?= htmlspecialchars($_SESSION['username']) ?></strong></span>
        <a href="logout.php" class="btn btn-sm btn-outline-danger">Logout</a>
      </span>
    </div>
  </div>
</nav>

<div class="container mt-5 fade-in">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold">Extracted Invoices</h2>
        <div>
            <a href="export.php" class="btn btn-success me-2"><i class="bi bi-file-earmark-excel"></i> Download CSV</a>
            <a href="upload.php" class="btn btn-primary-custom text-white"><i class="bi bi-cloud-upload"></i> Upload New</a>
        </div>
    </div>

    <!-- Analytics Cards -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="glass-panel p-4 text-center">
                <h5 class="text-muted">Total Invoices</h5>
                <h3 class="fw-bold text-primary-custom"><?= $totalInvoices ?></h3>
            </div>
        </div>
        <div class="col-md-4">
            <div class="glass-panel p-4 text-center">
                <h5 class="text-muted">Total Amount Extracted</h5>
                <h3 class="fw-bold text-success">$<?= $totalSum ?></h3>
            </div>
        </div>
        <div class="col-md-4">
            <div class="glass-panel p-4 text-center">
                <h5 class="text-muted">Uploaded This Month</h5>
                <h3 class="fw-bold text-info"><?= $monthInvoices ?></h3>
            </div>
        </div>
    </div>

    <!-- Search Form -->
    <div class="glass-panel p-3 mb-4">
        <form method="GET" action="dashboard.php" class="row g-2 align-items-center">
            <div class="col-md-5">
                <input type="text" name="search" class="form-control" placeholder="Search by Invoice No, Vendor, or Date..." value="<?= htmlspecialchars($search) ?>">
            </div>
            <div class="col-md-2">
                <input type="date" name="start_date" class="form-control" value="<?= htmlspecialchars($start_date) ?>" title="Start Date">
            </div>
            <div class="col-md-2">
                <input type="date" name="end_date" class="form-control" value="<?= htmlspecialchars($end_date) ?>" title="End Date">
            </div>
            <div class="col-md-3 d-flex">
                <button type="submit" class="btn btn-primary-custom text-white w-100 me-2">Filter</button>
                <?php if($search || $start_date || $end_date): ?>
                    <a href="dashboard.php" class="btn btn-light w-100">Clear</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <?php if (isset($_GET['msg'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($_GET['msg']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    <?php if (isset($_GET['err'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($_GET['err']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <!-- Data Table -->
    <div class="table-responsive">
        <table class="table table-glass">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Invoice No</th>
                    <th>Date</th>
                    <th>Vendor</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th>File</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if(count($invoices) > 0): ?>
                    <?php foreach($invoices as $inv): ?>
                    <tr>
                        <td><?= $inv['id'] ?></td>
                        <td class="fw-bold"><?= htmlspecialchars($inv['invoice_no'] ?: 'Not Found') ?></td>
                        <td><?= htmlspecialchars($inv['date'] ?: 'Not Found') ?></td>
                        <td><?= htmlspecialchars($inv['vendor'] ?: 'Not Found') ?></td>
                        <td class="text-success fw-bold"><?= htmlspecialchars($inv['amount'] ?: 'Not Found') ?></td>
                        <td>
                            <?php 
                                $status = isset($inv['status']) ? $inv['status'] : 'Pending';
                                $badgeClass = 'bg-secondary';
                                if ($status == 'Verified') $badgeClass = 'bg-primary';
                                if ($status == 'Paid') $badgeClass = 'bg-success';
                                if ($status == 'Rejected') $badgeClass = 'bg-danger';
                            ?>
                            <span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($status) ?></span>
                        </td>
                        <td>
                            <a href="<?= htmlspecialchars($inv['file_path']) ?>" target="_blank" class="btn btn-sm btn-outline-info" title="View Original Image"><i class="bi bi-image"></i></a>
                        </td>
                        <td>
                            <a href="view_invoice.php?id=<?= $inv['id'] ?>" class="btn btn-sm btn-outline-primary" title="View Details"><i class="bi bi-eye"></i></a>
                            <a href="edit.php?id=<?= $inv['id'] ?>" class="btn btn-sm btn-outline-warning" title="Edit Record"><i class="bi bi-pencil"></i></a>
                            <a href="delete.php?id=<?= $inv['id'] ?>" class="btn btn-sm btn-outline-danger" title="Delete Record" onclick="return confirm('Are you sure you want to delete this record?');"><i class="bi bi-trash"></i></a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">No invoices found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
