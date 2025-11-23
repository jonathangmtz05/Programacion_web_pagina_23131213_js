<?php
session_start();
include("conexion.php");

// Solo administradores
if (!isset($_SESSION['id_usuario']) || ($_SESSION['rol'] ?? '') !== 'admin') {
    header("Location: dashboard.php");
    exit();
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    header("Location: dashboard.php");
    exit();
}

$errores = [];

// Obtener listas de categorías y marcas
function obtenerOpciones($conn, $tabla, $idCampo)
{
    $items = [];
    $sql = "SELECT $idCampo AS id, nombre FROM $tabla ORDER BY nombre";
    if ($res = $conn->query($sql)) {
        while ($row = $res->fetch_assoc()) {
            $items[] = $row;
        }
        $res->free();
    }
    return $items;
}

$categorias = obtenerOpciones($conn, 'categoria', 'id_categoria');
$marcas = obtenerOpciones($conn, 'marca', 'id_marca');

function hasColumn(mysqli $conn, string $tabla, string $col): bool {
    try {
        $sql = "SHOW COLUMNS FROM $tabla LIKE '" . $conn->real_escape_string($col) . "'";
        $res = $conn->query($sql);
        $ok = $res && $res->num_rows > 0;
        if ($res) { $res->free(); }
        return $ok;
    } catch (Throwable $e) { return false; }
}

$hasStock = hasColumn($conn, 'producto', 'stock');

// Cargar producto actual
$selectSql = $hasStock
    ? "SELECT id_producto, nombre, descripcion, precio, id_categoria, id_marca, imagen, stock FROM producto WHERE id_producto = ? LIMIT 1"
    : "SELECT id_producto, nombre, descripcion, precio, id_categoria, id_marca, imagen FROM producto WHERE id_producto = ? LIMIT 1";
$stmt = $conn->prepare($selectSql);
$stmt->bind_param('i', $id);
$stmt->execute();
$producto = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$producto) {
    header("Location: dashboard.php");
    exit();
}

// Valores iniciales
$nombre = $producto['nombre'];
$descripcion = $producto['descripcion'];
$precio = (float)$producto['precio'];
$id_categoria = (int)$producto['id_categoria'];
$id_marca = (int)$producto['id_marca'];
$imagenActual = $producto['imagen'];
$stock = $hasStock ? (int)($producto['stock'] ?? 0) : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');
    $precio = isset($_POST['precio']) ? (float)$_POST['precio'] : 0;
    $id_categoria = isset($_POST['id_categoria']) ? (int)$_POST['id_categoria'] : 0;
    $id_marca = isset($_POST['id_marca']) ? (int)$_POST['id_marca'] : 0;
    if ($hasStock) { $stock = isset($_POST['stock']) ? (int)$_POST['stock'] : 0; }

    if ($nombre === '') $errores[] = 'El nombre es obligatorio.';
    if ($precio <= 0) $errores[] = 'El precio debe ser mayor que 0.';
    if ($id_categoria <= 0) $errores[] = 'Selecciona una categoría.';
    if ($id_marca <= 0) $errores[] = 'Selecciona una marca.';

    // Manejo de imagen (opcional). Si sube nueva, reemplazamos ruta; si no, mantenemos.
    $nuevaImagenPath = $imagenActual; // default mantener
    if (!empty($_FILES['imagen']['name'])) {
        if ($_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
            $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
            $ext = strtolower(pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed)) {
                $errores[] = 'Formato de imagen no permitido. Usa JPG, PNG, WEBP o GIF.';
            } else {
                $uploadDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'img' . DIRECTORY_SEPARATOR . 'productos';
                if (!is_dir($uploadDir)) {
                    @mkdir($uploadDir, 0775, true);
                }
                $fileName = uniqid('prod_', true) . '.' . $ext;
                $destPath = $uploadDir . DIRECTORY_SEPARATOR . $fileName;
                if (!move_uploaded_file($_FILES['imagen']['tmp_name'], $destPath)) {
                    $errores[] = 'No se pudo guardar la imagen subida.';
                } else {
                    $nuevaImagenPath = 'img/productos/' . $fileName;
                }
            }
        } else {
            $errores[] = 'Error al subir la imagen (código ' . (int)$_FILES['imagen']['error'] . ').';
        }
    }

    if (empty($errores)) {
        if ($hasStock) {
            $stmt = $conn->prepare("UPDATE producto SET nombre = ?, descripcion = ?, precio = ?, id_categoria = ?, id_marca = ?, imagen = ?, stock = ? WHERE id_producto = ?");
        } else {
            $stmt = $conn->prepare("UPDATE producto SET nombre = ?, descripcion = ?, precio = ?, id_categoria = ?, id_marca = ?, imagen = ? WHERE id_producto = ?");
        }
        if ($stmt) {
            if ($hasStock) {
                $stmt->bind_param('ssdiisii', $nombre, $descripcion, $precio, $id_categoria, $id_marca, $nuevaImagenPath, $stock, $id);
            } else {
                $stmt->bind_param('ssdiisi', $nombre, $descripcion, $precio, $id_categoria, $id_marca, $nuevaImagenPath, $id);
            }
            if ($stmt->execute()) {
                header("Location: dashboard.php");
                exit();
            } else {
                $errores[] = 'Error al actualizar en la base de datos: ' . htmlspecialchars($stmt->error);
            }
            $stmt->close();
        } else {
            $errores[] = 'No se pudo preparar la actualización.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <title>Editar Producto - SportX</title>
    <link rel="stylesheet" href="../css/styles.css" />
    <style>
        body{font-family:Arial,sans-serif;background:#f5f5f5}
        .container{max-width:900px;margin:20px auto;padding:20px;background:#fff;border-radius:8px}
        form .campo{margin-bottom:14px}
        label{display:block;margin-bottom:6px;color:#333;font-weight:bold}
        input[type="text"],input[type="number"],textarea,select{width:100%;padding:10px;border:1px solid #ccc;border-radius:6px}
        textarea{min-height:100px}
        .fila{display:flex;gap:12px}
        .fila .col{flex:1}
        .btn{display:inline-block;padding:10px 16px;background:#0097A7;color:#fff;text-decoration:none;border-radius:6px;font-size:.95em;border:none;cursor:pointer}
        .btn:hover{background:#00838f}
        .btn-sec{background:#777}
        .btn-sec:hover{background:#666}
        .errores{background:#ffebee;color:#b71c1c;border:1px solid #ffcdd2;padding:10px;border-radius:6px;margin-bottom:16px}
        .thumb{width:90px;height:90px;object-fit:cover;border-radius:6px;border:1px solid #ddd}
    </style>
</head>
<body>
<nav class="navegacion-principal contenedor" style="display:flex; gap:12px; align-items:center; justify-content:flex-end; padding: 12px;">
    <a href="../index.html" class="boton">Inicio</a>
    <a href="dashboard.php" class="boton">Panel</a>
    <a href="logout.php" class="boton">Cerrar sesión</a>
</nav>

<div class="container">
    <h1>Editar Producto</h1>

    <?php if (!empty($errores)): ?>
        <div class="errores">
            <ul style="margin:0; padding-left:18px;">
                <?php foreach ($errores as $e): ?>
                    <li><?= htmlspecialchars($e) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form action="" method="post" enctype="multipart/form-data">
        <div class="campo">
            <label for="nombre">Nombre</label>
            <input type="text" id="nombre" name="nombre" required value="<?= htmlspecialchars($nombre) ?>" />
        </div>

        <div class="campo">
            <label for="descripcion">Descripción</label>
            <textarea id="descripcion" name="descripcion" placeholder="Detalles del producto..."><?= htmlspecialchars($descripcion) ?></textarea>
        </div>

        <div class="fila">
            <div class="campo col">
                <label for="precio">Precio (MXN)</label>
                <input type="number" id="precio" name="precio" required min="0" step="0.01" value="<?= htmlspecialchars((string)$precio) ?>" />
            </div>
            <?php if ($hasStock): ?>
            <div class="campo col">
                <label for="stock">Stock</label>
                <input type="number" id="stock" name="stock" min="0" step="1" value="<?= (int)$stock ?>" />
            </div>
            <?php endif; ?>
            <div class="campo col">
                <label for="id_categoria">Categoría</label>
                <select id="id_categoria" name="id_categoria" required>
                    <option value="">-- Selecciona --</option>
                    <?php foreach ($categorias as $c): ?>
                        <option value="<?= (int)$c['id'] ?>" <?= ((int)$id_categoria === (int)$c['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($c['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="campo col">
                <label for="id_marca">Marca</label>
                <select id="id_marca" name="id_marca" required>
                    <option value="">-- Selecciona --</option>
                    <?php foreach ($marcas as $m): ?>
                        <option value="<?= (int)$m['id'] ?>" <?= ((int)$id_marca === (int)$m['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($m['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="campo">
            <label>Imagen actual</label>
            <div>
                <img class="thumb" src="../<?= htmlspecialchars($imagenActual) ?>" alt="Imagen actual" onerror="this.src='../img/placeholder.jpg'" />
            </div>
        </div>

        <div class="campo">
            <label for="imagen">Nueva imagen (opcional)</label>
            <input type="file" id="imagen" name="imagen" accept=".jpg,.jpeg,.png,.webp,.gif" />
            <small>Si subes una nueva, reemplazará a la actual.</small>
        </div>

        <div style="display:flex; gap:10px; margin-top:10px;">
            <button type="submit" class="btn">Guardar cambios</button>
            <a class="btn btn-sec" href="dashboard.php">Cancelar</a>
        </div>
    </form>
</div>
</body>
</html>
