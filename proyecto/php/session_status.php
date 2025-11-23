<?php
header('Content-Type: application/json; charset=utf-8');
session_start();

$response = [
    'logged_in' => false,
    'nombre' => null,
    'rol' => null,
    'carrito_count' => 0,
];

try {
    $carrito = $_SESSION['carrito'] ?? [];
    $count = 0;
    foreach ($carrito as $it) { $count += (int)($it['cantidad'] ?? 0); }
    $response['carrito_count'] = $count;

    if (isset($_SESSION['id_usuario'])) {
        $response['logged_in'] = true;
        $response['nombre'] = $_SESSION['nombre'] ?? null;
        $response['rol'] = $_SESSION['rol'] ?? null;
    }
} catch (Throwable $e) {
    // ignore; fallback values remain
}

echo json_encode($response);
