<?php
session_start();
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/paypal_config.php';
require_once __DIR__ . '/stripe_config.php';

if (!isset($_SESSION['carrito'])) {
    $_SESSION['carrito'] = [];
}

function redirect_to_cart($extra = '') {
    $url = 'carrito.php' . ($extra ? ('?' . $extra) : '');
    header("Location: $url");
    exit();
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

function fetchProductWithStock(mysqli $conn, int $id): ?array {
    try {
        // Intentar traer con stock
        $stmt = $conn->prepare("SELECT id_producto, nombre, precio, imagen, stock FROM producto WHERE id_producto = ? LIMIT 1");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $res = $stmt->get_result();
        $prod = $res->fetch_assoc();
        $stmt->close();
        if ($prod) return $prod;
    } catch (Throwable $e) {
        // Si la columna stock no existe, hacemos fallback sin stock
    }
    $stmt2 = $conn->prepare("SELECT id_producto, nombre, precio, imagen FROM producto WHERE id_producto = ? LIMIT 1");
    $stmt2->bind_param('i', $id);
    $stmt2->execute();
    $res2 = $stmt2->get_result();
    $prod2 = $res2->fetch_assoc();
    $stmt2->close();
    if ($prod2) {
        $prod2['stock'] = PHP_INT_MAX; // stock ilimitado si no hay columna
        return $prod2;
    }
    return null;
}

if ($action === 'add') {
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $cantidad = isset($_POST['cantidad']) ? (int)$_POST['cantidad'] : 1;
    if ($id > 0 && $cantidad > 0) {
        $prod = fetchProductWithStock($conn, $id);
        if ($prod) {
            $stock = (int)($prod['stock'] ?? PHP_INT_MAX);
            $existente = (int)($_SESSION['carrito'][$id]['cantidad'] ?? 0);
            $disp = max(0, $stock - $existente);
            if ($disp <= 0) {
                redirect_to_cart('outofstock=1');
            }
            $toAdd = min($cantidad, $disp);
            if (!isset($_SESSION['carrito'][$id])) {
                $_SESSION['carrito'][$id] = [ 'id' => $id, 'cantidad' => 0 ];
            }
            $_SESSION['carrito'][$id]['cantidad'] += $toAdd;
            $clamped = ($toAdd < $cantidad) ? '&clamped=1' : '';
            redirect_to_cart('added=1' . $clamped);
        }
    }
    redirect_to_cart('error=1');
}

if ($action === 'update') {
    // cantidades[id] => qty
    if (!empty($_POST['cantidades']) && is_array($_POST['cantidades'])) {
        foreach ($_POST['cantidades'] as $id => $qty) {
            $id = (int)$id; $qty = (int)$qty;
            if ($id <= 0) continue;
            if ($qty <= 0) {
                unset($_SESSION['carrito'][$id]);
            } else {
                $prod = fetchProductWithStock($conn, $id);
                $stock = (int)($prod['stock'] ?? PHP_INT_MAX);
                $qty = min($qty, max(0, $stock));
                if ($qty <= 0) {
                    unset($_SESSION['carrito'][$id]);
                } else {
                    if (!isset($_SESSION['carrito'][$id])) {
                        $_SESSION['carrito'][$id] = ['id' => $id, 'cantidad' => 0];
                    }
                    $_SESSION['carrito'][$id]['cantidad'] = $qty;
                }
            }
        }
    }
    redirect_to_cart('updated=1');
}

if ($action === 'remove') {
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    if ($id > 0 && isset($_SESSION['carrito'][$id])) {
        unset($_SESSION['carrito'][$id]);
    }
    redirect_to_cart('removed=1');
}

if ($action === 'clear') {
    $_SESSION['carrito'] = [];
    redirect_to_cart('cleared=1');
}

// Datos del carrito para render
$items = $_SESSION['carrito'];
$ids = array_keys($items);
$productos = [];
$total = 0.0;

if (!empty($ids)) {
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $types = str_repeat('i', count($ids));
    $stmt = $conn->prepare("SELECT id_producto, nombre, precio, imagen FROM producto WHERE id_producto IN ($placeholders)");
    $stmt->bind_param($types, ...$ids);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $pid = (int)$row['id_producto'];
        $qty = (int)($items[$pid]['cantidad'] ?? 0);
        $row['cantidad'] = $qty;
        $row['subtotal'] = $qty * (float)$row['precio'];
        $productos[$pid] = $row;
    }
    $stmt->close();

    foreach ($productos as $p) {
        $total += (float)$p['subtotal'];
    }
}

$carrito_count = 0;
foreach ($items as $it) { $carrito_count += (int)($it['cantidad'] ?? 0); }
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carrito - SportX</title>
    <link rel="stylesheet" href="../css/normalize.css">
    <link rel="stylesheet" href="../css/styles.css">
    <style>
        body{font-family:Arial,sans-serif;background:#f5f5f5}
        .container{max-width:1100px;margin:20px auto;padding:20px;background:#fff;border-radius:8px}
        table{width:100%;border-collapse:collapse;margin-top:10px}
        th,td{padding:12px;text-align:left;border-bottom:1px solid #ddd}
        th{background:#0097A7;color:#fff}
        .btn{display:inline-block;padding:8px 14px;background:#0097A7;color:#fff;text-decoration:none;border-radius:4px}
        .btn:hover{background:#00838f}
        .btn-danger{background:#d32f2f}
        .btn-danger:hover{background:#b71c1c}
        .btn-sec{background:#757575}
        .btn-sec:hover{background:#616161}
        img.thumb{width:60px;height:60px;object-fit:cover;border-radius:4px}
        .acciones{display:flex;gap:10px;flex-wrap:wrap}
        .total{display:flex;justify-content:flex-end;gap:12px;align-items:center;margin-top:16px}
        input.qty{width:70px;padding:6px}
    </style>
</head>
<body>
<nav class="navegacion-principal contenedor" style="display:flex; gap:12px; justify-content:space-between; padding:12px;">
    <div style="display:flex; gap:12px;">
        <a href="../index.html" class="boton">Inicio</a>
        <a href="productos.php" class="boton">Productos</a>
    </div>
    <div style="display:flex; gap:12px;">
        <a href="carrito.php" class="boton">Carrito (<?= (int)$carrito_count ?>)</a>
        <?php if(isset($_SESSION['id_usuario'])): ?>
            <span>Hola, <?= htmlspecialchars($_SESSION['nombre']) ?></span>
            <?php if(($_SESSION['rol'] ?? '') === 'admin'): ?>
                <a href="dashboard.php" class="boton">Panel</a>
            <?php endif; ?>
            <a href="logout.php" class="boton">Salir</a>
        <?php else: ?>
            <a href="login.php" class="boton">Iniciar sesión</a>
            <a href="registrar.php" class="boton">Registrarse</a>
        <?php endif; ?>
    </div>
</nav>

<div class="container">
    <h1>Tu Carrito</h1>

    <?php if (isset($_GET['added'])): ?><p style="color:#2e7d32;">Producto agregado al carrito.</p><?php endif; ?>
    <?php if (isset($_GET['updated'])): ?><p style="color:#2e7d32;">Carrito actualizado.</p><?php endif; ?>
    <?php if (isset($_GET['removed'])): ?><p style="color:#2e7d32;">Producto eliminado.</p><?php endif; ?>
    <?php if (isset($_GET['cleared'])): ?><p style="color:#2e7d32;">Carrito vaciado.</p><?php endif; ?>
    <?php if (isset($_GET['error'])): ?><p style="color:#d32f2f;">No se pudo agregar el producto.</p><?php endif; ?>
    <?php if (isset($_GET['outofstock'])): ?><p style="color:#d32f2f;">Sin stock disponible para agregar.</p><?php endif; ?>
    <?php if (isset($_GET['clamped'])): ?><p style="color:#f57c00;">Se ajustó la cantidad al máximo permitido por stock.</p><?php endif; ?>

    <?php if (empty($productos)): ?>
        <p>No tienes productos en el carrito. <a href="productos.php">Explora el catálogo</a>.</p>
    <?php else: ?>
        <form method="post" action="carrito.php">
            <input type="hidden" name="action" value="update">
            <table>
                <tr>
                    <th>Producto</th>
                    <th>Precio</th>
                    <th>Cantidad</th>
                    <th>Subtotal</th>
                    <th></th>
                </tr>
                <?php foreach ($productos as $p): ?>
                    <tr>
                        <td style="display:flex; align-items:center; gap:10px;">
                            <img class="thumb" src="../<?= htmlspecialchars($p['imagen']) ?>" alt="<?= htmlspecialchars($p['nombre']) ?>" onerror="this.src='../img/placeholder.jpg'">
                            <span><?= htmlspecialchars($p['nombre']) ?></span>
                        </td>
                        <td>$<?= number_format((float)$p['precio'], 2) ?> MXN</td>
                        <td>
                            <input class="qty" type="number" min="0" name="cantidades[<?= (int)$p['id_producto'] ?>]" value="<?= (int)$p['cantidad'] ?>">
                        </td>
                        <td>$<?= number_format((float)$p['subtotal'], 2) ?> MXN</td>
                        <td>
                            <a class="btn btn-danger" href="carrito.php?action=remove&id=<?= (int)$p['id_producto'] ?>" onclick="return confirm('¿Eliminar este producto del carrito?')">Quitar</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </table>
            <div class="total">
                <strong>Total:</strong>
                <div style="font-size:1.2em; color:#0097A7; font-weight:bold;">$<?= number_format($total, 2) ?> MXN</div>
            </div>
            <div class="acciones" style="margin-top:14px;">
                <a class="btn" href="productos.php">Seguir comprando</a>
                <button class="btn" type="submit">Actualizar cantidades</button>
                <a class="btn btn-danger" href="carrito.php?action=clear" onclick="return confirm('¿Vaciar carrito?')">Vaciar carrito</a>
                <a class="btn btn-sec" href="recibo.php" onclick="return confirm('Se generará el recibo en PDF y se vaciará el carrito. ¿Continuar?')">Generar recibo (PDF)</a>
                <!-- PayPal button container -->
                <?php if (!empty($productos)): ?>
                    <div style="display:flex;gap:8px;align-items:center;margin-left:8px;">
                        <div id="paypal-button-container"></div>
                        <button id="stripe-pay-btn" class="btn" style="background:#6772e5;border:none;padding:10px 14px;color:#fff;border-radius:4px;">Pagar con tarjeta</button>
                    </div>
                <?php endif; ?>
            </div>
        </form>
    <?php endif; ?>
</div>
<?php if (!empty($productos)): ?>
    <!-- Cargar SDK de PayPal: reemplace YOUR_SANDBOX_CLIENT_ID por su client id de sandbox -->
    <script src="https://www.paypal.com/sdk/js?client-id=<?php echo PAYPAL_CLIENT_ID; ?>&currency=MXN"></script>
    <!-- Stripe.js para Checkout -->
    <script src="https://js.stripe.com/v3/"></script>
    <script>
        // Datos del carrito expuestos al JS
        const cartData = {
            total: <?= json_encode(number_format($total, 2, '.', '')) ?>,
            items: <?= json_encode(array_values(array_map(function($p){ return ['name'=>$p['nombre'],'unit_amount'=>number_format((float)$p['precio'],2,'.',''),'quantity'=>(int)$p['cantidad']]; }, $productos))) ?>
        };

        // Mostrar el botón de PayPal para todos (ahora permitimos checkout como invitado)
        paypal.Buttons({
                style: { layout: 'horizontal' },
                createOrder: function(data, actions) {
                    // Pedir al servidor crear la orden
                    return fetch('create_order.php', { method: 'post', credentials: 'same-origin' })
                        .then(function(res){ return res.json(); })
                        .then(function(data){
                            if (data && data.id) return data.id;
                            return actions.reject();
                        });
                },
                onApprove: function(data, actions) {
                    // Capturar la orden en el servidor y enviar recibo
                    return fetch('capture_order.php', {
                        method: 'post',
                        credentials: 'same-origin',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ orderID: data.orderID })
                    }).then(function(res){ return res.json(); })
                    .then(function(result){
                        if (result && (result.status === 'COMPLETED' || result.status === 'success')) {
                            // Redirigir a la página de éxito común
                            window.location.href = 'payment_success.php';
                        } else {
                            alert('Pago completado, pero ocurrió un problema al procesar el recibo: ' + (result.error || 'Desconocido'));
                        }
                    });
                },
                onError: function(err){
                    console.error('PayPal error', err);
                    alert('Error en el pago. Revisa la consola para más detalles.');
                }
            }).render('#paypal-button-container');

        // Stripe Checkout: botón para pagos con tarjeta
        const stripePublishable = <?= json_encode(STRIPE_PUBLISHABLE) ?>;
        const stripeBtn = document.getElementById('stripe-pay-btn');
        if (stripeBtn) {
            stripeBtn.addEventListener('click', function(e){
                e.preventDefault();
                if (!stripePublishable || stripePublishable.indexOf('REPLACE_ME') !== -1) {
                    alert('Clave pública de Stripe no configurada. Revise php/stripe_config.php');
                    return;
                }
                fetch('create_stripe_session.php', { method: 'post', credentials: 'same-origin' })
                    .then(r => r.json())
                    .then(j => {
                        if (j && j.id) {
                            const stripe = Stripe(stripePublishable);
                            stripe.redirectToCheckout({ sessionId: j.id }).then(function(result){
                                if (result && result.error) {
                                    console.error('Stripe redirect error', result.error);
                                    alert('Error iniciando Stripe Checkout: ' + (result.error.message || result.error));
                                }
                            });
                        } else {
                            alert('No se pudo iniciar el pago con tarjeta. Revisa la consola para detalles.');
                            console.error('create_stripe_session response:', j);
                        }
                    }).catch(err => { console.error('Fetch create_stripe_session failed', err); alert('Error iniciando pago con tarjeta'); });
            });
        }
    </script>
<?php endif; ?>
</body>
</html>
