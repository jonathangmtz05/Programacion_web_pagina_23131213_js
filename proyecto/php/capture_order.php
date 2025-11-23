<?php
session_start();
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/paypal_config.php';
require_once __DIR__ . '/receipt_helper.php';

header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$orderID = $data['orderID'] ?? null;
if (!$orderID) {
    http_response_code(400);
    echo json_encode(['error' => 'orderID missing']);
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
    echo json_encode(['error' => 'No se pudo obtener token PayPal']);
    exit();
}

$ch = curl_init(PAYPAL_BASE . '/v2/checkout/orders/' . urlencode($orderID) . '/capture');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Authorization: Bearer ' . $access
]);
$res = curl_exec($ch);
if ($res === false) {
    http_response_code(500);
    echo json_encode(['error' => 'Error al capturar orden']);
    exit();
}
$obj = json_decode($res, true);
curl_close($ch);

// Si la captura fue exitosa, generar recibo y enviar correo
if (!empty($obj['status']) && in_array($obj['status'], ['COMPLETED','APPROVED','SAVED'])) {
    // Reconstruir productos desde la sesión (consulta BD para precios reales)
    $items = $_SESSION['carrito'] ?? [];
    $productos = [];
    $total = 0.0;
    foreach ($items as $id => $it) {
        $id = (int)$id; $qty = (int)($it['cantidad'] ?? 0);
        if ($id <= 0 || $qty <= 0) continue;
        $stmt = $conn->prepare('SELECT id_producto, nombre, precio FROM producto WHERE id_producto = ? LIMIT 1');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $res2 = $stmt->get_result();
        if ($row = $res2->fetch_assoc()) {
            $row['cantidad'] = $qty;
            $row['subtotal'] = $qty * (float)$row['precio'];
            $productos[] = $row;
            $total += $row['subtotal'];
        }
        $stmt->close();
    }
    if (empty($productos)) {
        http_response_code(500);
        echo json_encode(['error' => 'Carrito vacío o productos no encontrados']);
        exit();
    }

    // Intentar decrementar stock en transacción
    $stockError = '';
    if (!deduct_stock_transaction($conn, $productos, $stockError)) {
        http_response_code(500);
        echo json_encode(['error' => 'No se pudo actualizar stock', 'detail' => $stockError]);
        exit();
    }

    // Obtener email y nombre del usuario; si es compra como invitado, extraer del response de PayPal
    $email = null; $nombre = null;
    if (!empty($_SESSION['id_usuario'])) {
        $uid = (int)$_SESSION['id_usuario'];
        $stmt = $conn->prepare('SELECT nombre,email FROM usuarios WHERE id_usuario = ? LIMIT 1');
        $stmt->bind_param('i', $uid);
        $stmt->execute();
        $resu = $stmt->get_result();
        if ($u = $resu->fetch_assoc()) { $nombre = $u['nombre']; $email = $u['email']; }
        $stmt->close();
    }
    // Si no hay usuario en sesión, tratar de obtener email/nombre del objeto de PayPal
    if (!$email && !empty($obj['payer'])) {
        $payer = $obj['payer'];
        $email = $payer['email_address'] ?? $payer['email'] ?? null;
        if (empty($nombre)) {
            $given = $payer['name']['given_name'] ?? null;
            $family = $payer['name']['surname'] ?? null;
            $nombre = trim(($given ?: '') . ' ' . ($family ?: '')) ?: null;
        }
    }

    $cliente = $nombre ?: 'Cliente';
    $pdf_content = generar_pdf_recibo($cliente, $productos, $total);
    $html_body = generar_html_recibo($cliente, $productos, $total);

    // Intentar enviar correo con adjunto PDF (multipart)
    $sent = false;
    if ($email) {
        require_once __DIR__ . '/email_config.php';
        require_once __DIR__ . '/mailer.php';
        $err = null;
        $sent = send_mail_with_pdf($email, 'Recibo de compra - SportX', $html_body, $pdf_content, $cliente, SHOP_FROM_EMAIL, $err);
        if (!$sent) {
            // fallback a mail() con el payload antiguo si el helper falla
            $boundary = uniqid('np');
            $filename = 'recibo_' . date('Ymd_His') . '.pdf';
            $headers = "MIME-Version: 1.0\r\n";
            $headers .= "From: SportX <" . (defined('SHOP_FROM_EMAIL') ? SHOP_FROM_EMAIL : 'no-reply@example.com') . ">\r\n";
            $headers .= "Content-Type: multipart/mixed; boundary=" . $boundary . "\r\n";

            $message = "--" . $boundary . "\r\n";
            $message .= "Content-Type: text/html; charset=UTF-8\r\n\r\n";
            $message .= $html_body . "\r\n";

            $message .= "--" . $boundary . "\r\n";
            $message .= "Content-Type: application/pdf; name=\"$filename\"\r\n";
            $message .= "Content-Transfer-Encoding: base64\r\n";
            $message .= "Content-Disposition: attachment; filename=\"$filename\"\r\n\r\n";
            $message .= chunk_split(base64_encode($pdf_content)) . "\r\n";
            $message .= "--" . $boundary . "--";

            $sent = @mail($email, 'Recibo de compra - SportX', $message, $headers);
        }
    }

    // Guardar información necesaria en sesión (igual que en stripe_success.php)
    $_SESSION['last_receipt_pdf'] = base64_encode($pdf_content);
    $_SESSION['buyer_email'] = $email;
    $_SESSION['carrito'] = []; // Vaciar carrito

    echo json_encode(['status' => 'COMPLETED', 'email_sent' => (bool)$sent]);
    exit();
}

// Si no fue exitoso devolver el objeto crudo para debugging
http_response_code(500);
echo json_encode(['error' => 'Pago no completado', 'raw' => $obj]);
exit();

?>
