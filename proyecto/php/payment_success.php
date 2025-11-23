<?php
session_start();
require_once __DIR__ . '/receipt_helper.php';

// Verificar que tengamos el PDF del recibo en la sesión
if (empty($_SESSION['last_receipt_pdf'])) {
    header('Location: carrito.php');
    exit();
}

// Obtener el email del comprador de la sesión si existe
$email = $_SESSION['buyer_email'] ?? null;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>¡Pago Completado! - SportX</title>
    <link rel="stylesheet" href="../css/normalize.css">
    <link rel="stylesheet" href="../css/styles.css">
    <link rel="stylesheet" href="../css/success.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="success-container">
        <div class="success-icon">
            <i class="fas fa-check-circle"></i>
        </div>
        
        <h1 class="success-title">¡Pago Completado!</h1>
        
        <p class="success-message">
            Gracias por tu compra. Tu pedido ha sido procesado exitosamente.
        </p>
        
        <?php if ($email): ?>
        <div class="success-email">
            <i class="fas fa-envelope"></i>
            Se ha enviado el recibo a: <strong><?php echo htmlspecialchars($email); ?></strong>
        </div>
        <?php endif; ?>
        
        <div class="success-actions">
            <a href="stripe_receipt_download.php" class="success-btn success-btn-primary">
                <i class="fas fa-file-pdf"></i> 
                Descargar Recibo (PDF)
            </a>
            <a href="../index.html" class="success-btn success-btn-secondary">
                <i class="fas fa-home"></i>
                Volver al Inicio
            </a>
        </div>
    </div>

    <script>
        // Limpiar carrito después de mostrar la página
        window.onload = function() {
            // Esperar un momento para asegurar que el usuario vea la página
            setTimeout(function() {
                fetch('clear_cart.php', { 
                    method: 'POST',
                    credentials: 'same-origin'
                });
            }, 1000);
        };
    </script>
</body>
</html>