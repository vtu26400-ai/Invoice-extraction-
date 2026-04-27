<?php
require 'config.php';
$invoices = $pdo->query('SELECT * FROM invoices')->fetchAll(PDO::FETCH_ASSOC);
echo json_encode($invoices, JSON_PRETTY_PRINT);
?>
