<?php
session_start();
if (empty($_SESSION['last_receipt_pdf'])) {
    header('Location: carrito.php');
    exit();
}
$pdf = base64_decode($_SESSION['last_receipt_pdf']);
$filename = 'recibo_' . date('Ymd_His') . '.pdf';
header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="' . $filename . '"');
header('Content-Length: ' . strlen($pdf));
echo $pdf;
exit();
?>