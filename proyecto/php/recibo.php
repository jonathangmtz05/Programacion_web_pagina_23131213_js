<?php
session_start();
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/receipt_helper.php';
require_once __DIR__ . '/mailer.php';

// Si el carrito está vacío, regresar al carrito
if (empty($_SESSION['carrito']) || !is_array($_SESSION['carrito'])) {
    header('Location: carrito.php');
    exit();
}

// Cargar productos del carrito desde la BD para obtener nombre y precio actuales
$items = $_SESSION['carrito'];
$ids = array_map('intval', array_keys($items));
$productos = [];
$total = 0.0;

if (!empty($ids)) {
    // Sanitizar IDs y construir IN de enteros (evita problemas con bind_param y referencias)
    $ids = array_values(array_filter($ids, fn($v) => $v > 0));
    $in = implode(',', $ids);
    $sql = "SELECT id_producto, nombre, precio FROM producto WHERE id_producto IN ($in)";
    $res = $conn->query($sql);
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $pid = (int)$row['id_producto'];
            $qty = (int)($items[$pid]['cantidad'] ?? 0);
            $row['cantidad'] = $qty;
            $row['subtotal'] = $qty * (float)$row['precio'];
            $productos[$pid] = $row;
            $total += (float)$row['subtotal'];
        }
        $res->free();
    }
}

if (empty($productos)) {
    header('Location: carrito.php');
    exit();
}

// Antes de generar recibo, intentar decrementar stock (compra manual / sin PayPal)
// Preparar lista simple para la función de stock
$to_decrement = [];
foreach ($productos as $pid => $p) {
    $to_decrement[] = ['id_producto' => (int)$pid, 'cantidad' => (int)($p['cantidad'] ?? 0)];
}
$stockError = '';
if (!deduct_stock_transaction($conn, $to_decrement, $stockError)) {
    // Si no se puede decrementar el stock, redirigimos al carrito mostrando error básico
    // (En un sistema real podríamos mostrar una página más amigable)
    $_SESSION['error_msg'] = 'No se pudo procesar la compra: ' . $stockError;
    header('Location: carrito.php');
    exit();
}

$cliente = isset($_SESSION['id_usuario']) ? ($_SESSION['nombre'] ?? 'Cliente') : 'Invitado';
$pdf_content = generar_pdf_recibo($cliente, $productos, $total);

// Obtener el correo del usuario si está registrado
$user_email = '';
if (isset($_SESSION['id_usuario'])) {
    $stmt = $conn->prepare("SELECT email FROM usuario WHERE id_usuario = ?");
    if ($stmt) {
        $id = (int)$_SESSION['id_usuario'];
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->bind_result($email);
        if ($stmt->fetch()) {
            $user_email = $email;
        }
        $stmt->close();
    }
}

// Si tenemos el correo, intentar enviar el recibo
if ($user_email) {
    $html_content = generar_html_recibo($cliente, $productos, $total);
    
    // Agregar mensaje de introducción al correo
    $html_content = '
    <div style="font-family: Arial, sans-serif; max-width: 800px; margin: 0 auto; padding: 20px;">
        <p style="color: #2C3E50; font-size: 16px;">¡Gracias por tu compra en SportX!</p>
        <p style="color: #2C3E50; font-size: 14px;">Adjunto encontrarás el recibo de tu compra en formato PDF. También puedes ver los detalles a continuación:</p>
    </div>
    ' . $html_content;
    
    $error = '';
    $sent = send_mail_with_pdf(
        $user_email,
        '¡Gracias por tu compra en SportX! - Tu recibo',
        $html_content,
        $pdf_content,
        'SportX Shop',
        'sportx372@gmail.com',
        $error
    );
    
    if (!$sent) {
        // Guardar el error en un archivo de log
        error_log("Error enviando recibo por email a $user_email: $error", 3, __DIR__ . '/mail_errors.log');
        // Guardar el mensaje en la sesión para mostrarlo después
        $_SESSION['mail_error'] = "No se pudo enviar el recibo por correo. Por favor, guarda este PDF.";
    } else {
        $_SESSION['mail_success'] = "Se ha enviado una copia del recibo a tu correo electrónico.";
    }
}

// Vaciar carrito tras generar recibo
$_SESSION['carrito'] = [];

$filename = 'recibo_' . date('Ymd_His') . '.pdf';
header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="' . $filename . '"');
header('Content-Length: ' . strlen($pdf_content));
echo $pdf_content;
exit;
