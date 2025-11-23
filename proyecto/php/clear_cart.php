<?php
session_start();
// Simple script to clear the cart
$_SESSION['carrito'] = [];
http_response_code(200);
echo json_encode(['status' => 'ok']);
?>