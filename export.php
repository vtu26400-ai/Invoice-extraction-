<?php
require_once 'config.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

// Set headers to download file rather than displayed
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=extracted_invoices_' . date('Y-m-d') . '.csv');

// Create a file pointer connected to the output stream
$output = fopen('php://output', 'w');

// Output the column headings
fputcsv($output, ['ID', 'Invoice No', 'Date', 'Vendor', 'Amount', 'Created At']);

// Fetch the data
$stmt = $pdo->query("SELECT id, invoice_no, date, vendor, amount, created_at FROM invoices ORDER BY created_at DESC");

// Loop over the rows, outputting them
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    fputcsv($output, $row);
}

fclose($output);
exit();
?>
