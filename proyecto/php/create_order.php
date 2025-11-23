<?php
session_start();
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/paypal_config.php';

header('Content-Type: application/json');

// Asegurar que haya productos en el carrito (permitir checkout como invitado)
if (empty($_SESSION['carrito']) || !is_array($_SESSION['carrito'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Carrito vacío']);
    exit();
}

// Construir items y calcular total consultando la BD (para evitar manipulación del cliente)
$productos = [];
$total = 0.0;
foreach ($_SESSION['carrito'] as $id => $it) {
    $id = (int)$id;
    $qty = (int)($it['cantidad'] ?? 0);
    if ($id <= 0 || $qty <= 0) continue;
    $stmt = $conn->prepare('SELECT id_producto, nombre, precio FROM producto WHERE id_producto = ? LIMIT 1');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($row = $res->fetch_assoc()) {
        $row['cantidad'] = $qty;
        $row['subtotal'] = $qty * (float)$row['precio'];
        $productos[] = $row;
        $total += $row['subtotal'];
    }
    $stmt->close();
}

if (empty($productos)) {
    http_response_code(400);
    echo json_encode(['error' => 'Carrito inválido']);
    exit();
}

function get_paypal_token() {
    $url = PAYPAL_BASE . '/v1/oauth2/token';
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_USERPWD, PAYPAL_CLIENT_ID . ':' . PAYPAL_SECRET);
    curl_setopt($ch, CURLOPT_POSTFIELDS, 'grant_type=client_credentials');
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Accept: application/json', 'Accept-Language: en_US']);
    $res = curl_exec($ch);
    if ($res === false) { return null; }
    $obj = json_decode($res, true);
    curl_close($ch);
    return $obj['access_token'] ?? null;
}

$access = get_paypal_token();
if (!$access) {
    http_response_code(500);
    echo json_encode(['error' => 'No se pudo obtener token de PayPal']);
    exit();
}

// Construir purchase_units e items para PayPal
$pp_items = [];
foreach ($productos as $p) {
    $pp_items[] = [
        'name' => $p['nombre'],
        'unit_amount' => [ 'currency_code' => PAYPAL_CURRENCY, 'value' => number_format((float)$p['precio'], 2, '.', '') ],
        'quantity' => (string)$p['cantidad']
    ];
}

$purchase_unit = [
    'amount' => [
        'currency_code' => PAYPAL_CURRENCY,
        'value' => number_format((float)$total, 2, '.', ''),
        'breakdown' => [ 'item_total' => [ 'currency_code' => PAYPAL_CURRENCY, 'value' => number_format((float)$total, 2, '.', '') ] ]
    ],
    'items' => $pp_items
];

$body = [
    'intent' => 'CAPTURE',
    'purchase_units' => [$purchase_unit],
    'application_context' => [
        'brand_name' => 'SportX',
        'shipping_preference' => 'NO_SHIPPING'
    ]
];

$ch = curl_init(PAYPAL_BASE . '/v2/checkout/orders');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Authorization: Bearer ' . $access
]);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
$res = curl_exec($ch);
if ($res === false) {
    http_response_code(500);
    echo json_encode(['error' => 'Error al crear la orden PayPal']);
    exit();
}
$obj = json_decode($res, true);
curl_close($ch);

if (isset($obj['id'])) {
    echo json_encode(['id' => $obj['id']]);
    exit();
}

http_response_code(500);
echo json_encode(['error' => 'Respuesta inesperada de PayPal', 'raw' => $obj]);
exit();

?>
