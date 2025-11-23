<?php
session_start();
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/stripe_config.php';
header('Content-Type: application/json');

if (empty($_SESSION['carrito']) || !is_array($_SESSION['carrito'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Carrito vacío']);
    exit();
}

$items = $_SESSION['carrito'];
$line_items = [];
$total = 0;
foreach ($items as $id => $it) {
    $id = (int)$id; $qty = (int)($it['cantidad'] ?? 0);
    if ($id <= 0 || $qty <= 0) continue;
    $stmt = $conn->prepare('SELECT id_producto, nombre, precio FROM producto WHERE id_producto = ? LIMIT 1');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($row = $res->fetch_assoc()) {
        $price = (int)round((float)$row['precio'] * 100); // cents
        $total += $price * $qty;
        $line_items[] = [
            'price_data' => [
                'currency' => 'mxn',
                'product_data' => ['name' => $row['nombre']],
                'unit_amount' => $price
            ],
            'quantity' => $qty
        ];
    }
    $stmt->close();
}

if (empty($line_items)) {
    http_response_code(400);
    echo json_encode(['error' => 'Productos inválidos']);
    exit();
}

// Construir payload para Stripe Checkout Session (form-encoded)
$post = [];
$post[] = 'payment_method_types[]=card';
foreach ($line_items as $i => $li) {
    $prefix = "line_items[$i]";
    $post[] = urlencode($prefix . "[price_data][currency]") . '=' . urlencode($li['price_data']['currency']);
    $post[] = urlencode($prefix . "[price_data][unit_amount]") . '=' . urlencode($li['price_data']['unit_amount']);
    $post[] = urlencode($prefix . "[price_data][product_data][name]") . '=' . urlencode($li['price_data']['product_data']['name']);
    $post[] = urlencode($prefix . "[quantity]") . '=' . urlencode($li['quantity']);
}
$post[] = 'mode=payment';
$post[] = 'success_url=' . urlencode(SHOP_BASE_URL . '/php/stripe_success.php?session_id={CHECKOUT_SESSION_ID}');
$post[] = 'cancel_url=' . urlencode(SHOP_BASE_URL . '/carrito.php');

// Si el usuario está logueado, intentar enviar su email a Stripe para pre-fill y para que
// la sesión contenga el email (facilita el envío del recibo)
if (!empty($_SESSION['id_usuario'])) {
    $uid = (int)$_SESSION['id_usuario'];
    $stmt = $conn->prepare('SELECT email, nombre FROM usuarios WHERE id_usuario = ? LIMIT 1');
    $stmt->bind_param('i', $uid);
    $stmt->execute();
    $resu = $stmt->get_result();
    if ($u = $resu->fetch_assoc()) {
        if (!empty($u['email'])) {
            $post[] = 'customer_email=' . urlencode($u['email']);
        }
    }
    $stmt->close();
}

$ch = curl_init('https://api.stripe.com/v1/checkout/sessions');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_USERPWD, STRIPE_SECRET . ':');
curl_setopt($ch, CURLOPT_POSTFIELDS, implode('&', $post));
$res = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($res === false) {
    http_response_code(500);
    echo json_encode(['error' => 'Error al crear sesión de Stripe']);
    exit();
}
$obj = json_decode($res, true);
if ($http_code >= 200 && $http_code < 300 && isset($obj['id'])) {
    echo json_encode(['id' => $obj['id']]);
    exit();
}
http_response_code(500);
echo json_encode(['error' => 'Stripe API error', 'raw' => $obj]);
exit();
?>