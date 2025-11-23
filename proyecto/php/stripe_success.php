<?php
session_start();
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/stripe_config.php';
require_once __DIR__ . '/receipt_helper.php';

$session_id = $_GET['session_id'] ?? null;
if (!$session_id) {
    http_response_code(400);
    echo 'Missing session_id';
    exit();
}

// Obtener sesión de Stripe
$ch = curl_init('https://api.stripe.com/v1/checkout/sessions/' . urlencode($session_id));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_USERPWD, STRIPE_SECRET . ':');
// Expand payment details
curl_setopt($ch, CURLOPT_URL, 'https://api.stripe.com/v1/checkout/sessions/' . urlencode($session_id) . '?expand[]=payment_intent');
$res = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
if ($res === false) { http_response_code(500); echo 'Error contactando Stripe'; exit(); }
$obj = json_decode($res, true);
if (!isset($obj['id']) || $http_code >= 400) {
    http_response_code(500);
    echo 'Stripe error: ' . htmlspecialchars(json_encode($obj));
    exit();
}

// Verificar que el pago esté completado
$paid = false;
if (!empty($obj['payment_status']) && $obj['payment_status'] === 'paid') $paid = true;
// Alternativamente, revisar payment_intent.status
if (!$paid && !empty($obj['payment_intent']['status']) && $obj['payment_intent']['status'] === 'succeeded') $paid = true;

if (!$paid) {
    http_response_code(400);
    echo 'Pago no completado';
    exit();
}

// Reconstruir productos desde la sesión (igual que en create_stripe_session)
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
    http_response_code(400);
    echo 'Carrito inválido';
    exit();
}

// Decrementar stock
$stockError = '';
if (!deduct_stock_transaction($conn, $productos, $stockError)) {
    http_response_code(500);
    echo 'No se pudo decrementar stock: ' . htmlspecialchars($stockError);
    exit();
}

// Obtener email del cliente desde Stripe session
// Preferir email del usuario en sesión si existe (para usuarios registrados)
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
// Si no hay usuario registrado en sesión, usar el email devuelto por Stripe
if (!$email) {
    $email = $obj['customer_details']['email'] ?? null;
    if (!empty($obj['customer_details']['name'])) $nombre = $obj['customer_details']['name'];
    if (!$nombre && !empty($obj['customer'])) $nombre = $obj['customer'];
}

$cliente = $nombre ?: 'Cliente';
$pdf_content = generar_pdf_recibo($cliente, $productos, $total);
$html_body = generar_html_recibo($cliente, $productos, $total);

// Intentar enviar correo
// Enviar correo preferentemente vía SMTP (mailer helper)
$sent = false;
if ($email) {
    require_once __DIR__ . '/email_config.php';
    require_once __DIR__ . '/mailer.php';
    $err = null;
    $sent = send_mail_with_pdf($email, 'Recibo de compra - SportX', $html_body, $pdf_content, $cliente, SHOP_FROM_EMAIL, $err);
    if (!$sent) {
        // fallback a mail() si falla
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

// Guardar información necesaria en sesión
$_SESSION['last_receipt_pdf'] = base64_encode($pdf_content);
$_SESSION['buyer_email'] = $email;

// Redirigir a la página de éxito común
header('Location: payment_success.php');
exit();
?>