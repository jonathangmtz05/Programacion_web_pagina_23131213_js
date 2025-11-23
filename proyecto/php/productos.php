<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Productos - SportX</title>
    <link rel="stylesheet" href="../css/normalize.css">
    <link rel="stylesheet" href="../css/styles.css">
    <link rel="icon" href="../img/icon.ico" type="image/x-icon">
    <style>
        .productos-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:20px;margin:30px 0}
        .card-producto{background:#fff;border-radius:8px;box-shadow:0 2px 8px rgba(0,0,0,.1);overflow:hidden;transition:transform .3s}
        .card-producto:hover{transform:translateY(-5px);box-shadow:0 4px 16px rgba(0,0,0,.15)}
        .card-producto img{width:100%;height:200px;object-fit:cover}
        .card-info{padding:15px}
        .card-info h3{margin:0 0 8px;font-size:1.1em;color:#333}
        .card-info p{margin:5px 0;color:#666;font-size:.9em}
        .card-precio{font-size:1.3em;color:#0097A7;font-weight:bold;margin:10px 0}
        .filtros{display:flex;gap:15px;margin:20px 0;flex-wrap:wrap}
        .filtros select{padding:10px;border:1px solid #ccc;border-radius:6px;font-size:1em}
        .tag{display:inline-block;padding:4px 8px;border-radius:4px;font-size:.85em;margin-top:8px}
        .tag-categoria{background:#e3f2fd;color:#1976d2}
        .tag-marca{background:#f3e5f5;color:#7b1fa2}
    </style>
</head>
<body>
<?php
session_start();
require_once __DIR__ . '/conexion.php';

// Obtener filtros
$filtro_categoria = isset($_GET['categoria']) ? intval($_GET['categoria']) : 0;
$filtro_marca = isset($_GET['marca']) ? intval($_GET['marca']) : 0;

// Contador de carrito
$carrito = $_SESSION['carrito'] ?? [];
$carrito_count = 0;
foreach ($carrito as $it) {
    $carrito_count += (int)($it['cantidad'] ?? 0);
}

// Consulta de productos
$sql = "SELECT p.*, c.nombre AS categoria_nombre, m.nombre AS marca_nombre 
        FROM producto p
        LEFT JOIN categoria c ON p.id_categoria = c.id_categoria
        LEFT JOIN marca m ON p.id_marca = m.id_marca
        WHERE 1=1";

if ($filtro_categoria > 0) {
    $sql .= " AND p.id_categoria = " . $filtro_categoria;
}
if ($filtro_marca > 0) {
    $sql .= " AND p.id_marca = " . $filtro_marca;
}

$sql .= " ORDER BY p.id_producto DESC";
$result = $conn->query($sql);

// Obtener categorías y marcas para filtros
$categorias = $conn->query("SELECT * FROM categoria ORDER BY nombre");
$marcas = $conn->query("SELECT * FROM marca ORDER BY nombre");
?>

<!-- Navegación -->
<nav class="navegacion-principal contenedor" style="display:flex; gap:12px; justify-content:space-between; padding:12px;">
    <div style="display:flex; gap:12px;">
        <a href="../index.html" class="boton">Inicio</a>
        <a href="productos.php" class="boton">Productos</a>
    </div>
    <div style="display:flex; gap:12px;">
        <?php if(isset($_SESSION['id_usuario'])): ?>
            <span>Hola, <?php echo htmlspecialchars($_SESSION['nombre']); ?></span>
            <?php if(($_SESSION['rol'] ?? '') === 'admin'): ?>
                <a href="dashboard.php" class="boton">Panel</a>
            <?php endif; ?>
            <a href="carrito.php" class="boton">Carrito (<?= (int)$carrito_count ?>)</a>
            <a href="logout.php" class="boton">Salir</a>
        <?php else: ?>
            <a href="carrito.php" class="boton">Carrito (<?= (int)$carrito_count ?>)</a>
            <a href="login.php" class="boton">Iniciar sesión</a>
            <a href="registrar.php" class="boton">Registrarse</a>
        <?php endif; ?>
    </div>
</nav>

<main class="contenedor">
    <h1 style="text-align:center; margin:30px 0; color:#0097A7;">Catálogo de Productos</h1>

    <!-- Filtros -->
    <form method="GET" class="filtros">
        <select name="categoria" onchange="this.form.submit()">
            <option value="0">Todas las categorías</option>
            <?php while($cat = $categorias->fetch_assoc()): ?>
                <option value="<?= $cat['id_categoria'] ?>" <?= $filtro_categoria == $cat['id_categoria'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($cat['nombre']) ?>
                </option>
            <?php endwhile; ?>
        </select>

        <select name="marca" onchange="this.form.submit()">
            <option value="0">Todas las marcas</option>
            <?php while($mar = $marcas->fetch_assoc()): ?>
                <option value="<?= $mar['id_marca'] ?>" <?= $filtro_marca == $mar['id_marca'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($mar['nombre']) ?>
                </option>
            <?php endwhile; ?>
        </select>

        <?php if($filtro_categoria > 0 || $filtro_marca > 0): ?>
            <a href="productos.php" class="boton">Limpiar filtros</a>
        <?php endif; ?>
    </form>

    <!-- Grid de productos -->
    <div class="productos-grid">
        <?php if($result && $result->num_rows > 0): ?>
            <?php while($producto = $result->fetch_assoc()): ?>
                <div class="card-producto">
                    <img src="../<?= htmlspecialchars($producto['imagen']) ?>" 
                         alt="<?= htmlspecialchars($producto['nombre']) ?>"
                         onerror="this.src='../img/placeholder.jpg'">
                    <div class="card-info">
                        <h3><?= htmlspecialchars($producto['nombre']) ?></h3>
                        <p><?= htmlspecialchars(substr($producto['descripcion'], 0, 80)) ?>...</p>
                        <div class="card-precio">$<?= number_format($producto['precio'], 2) ?> MXN</div>
                        
                        <?php if($producto['categoria_nombre']): ?>
                            <span class="tag tag-categoria"><?= htmlspecialchars($producto['categoria_nombre']) ?></span>
                        <?php endif; ?>
                        
                        <?php if($producto['marca_nombre']): ?>
                            <span class="tag tag-marca"><?= htmlspecialchars($producto['marca_nombre']) ?></span>
                        <?php endif; ?>

                        <?php 
                            $stock = isset($producto['stock']) ? (int)$producto['stock'] : null; 
                            $agotado = ($stock !== null && $stock <= 0);
                            $maxAttr = ($stock !== null && $stock > 0) ? 'max="'.(int)$stock.'"' : '';
                        ?>

                        <?php if($stock !== null): ?>
                            <div style="margin-top:8px;color:<?= $agotado ? '#b71c1c' : '#2e7d32' ?>;font-weight:bold;">Stock: <?= (int)$stock ?> <?= $agotado ? '(Agotado)' : '' ?></div>
                        <?php endif; ?>

                        <form action="carrito.php" method="post" style="margin-top:12px; display:flex; gap:8px; align-items:center;">
                            <input type="hidden" name="action" value="add">
                            <input type="hidden" name="id" value="<?= (int)$producto['id_producto'] ?>">
                            <input type="number" name="cantidad" value="1" min="1" <?= $maxAttr ?> style="width:72px; padding:6px;">
                            <button type="submit" class="boton" <?= $agotado ? 'disabled' : '' ?>>Agregar al carrito</button>
                        </form>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p style="grid-column:1/-1;text-align:center;color:#999;padding:40px 0;">
                No se encontraron productos con los filtros seleccionados.
            </p>
        <?php endif; ?>
    </div>
</main>

<footer class="footer" style="margin-top:50px;">
    <p>Todos los derechos reservados SportX © <?= date('Y') ?></p>
</footer>
</body>
</html>
