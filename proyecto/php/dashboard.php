<?php
session_start();
// No mostrar errores en producción (activar solo para debug temporalmente)
// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);
// error_reporting(E_ALL);

include("conexion.php");

if(!isset($_SESSION['id_usuario'])){
    header("Location: login.php");
    exit();
}

$nombre = $_SESSION['nombre'];
$rol = $_SESSION['rol'];

// Procesar eliminación de producto (solo admin)
$deleteError = '';
if(isset($_GET['eliminar']) && ($rol === 'admin')){
    $id = intval($_GET['eliminar']);
    $stmt = $conn->prepare("DELETE FROM producto WHERE id_producto = ?");
    if($stmt){
        $stmt->bind_param('i', $id);
        if(!$stmt->execute()){
            $deleteError = 'Error al eliminar el producto: ' . htmlspecialchars($stmt->error);
        } else {
            // Redirect to avoid repeated deletes on refresh
            header("Location: dashboard.php");
            exit();
        }
        $stmt->close();
    } else {
        $deleteError = 'Error preparando la eliminación: ' . htmlspecialchars($conn->error);
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Control - SportX</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        body {
            font-family: 'Montserrat', Arial, sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #e4e9f2 100%);
            min-height: 100vh;
            margin: 0;
        }

        .dashboard-header {
            background: var(--blanco);
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            padding: 1.5rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 1rem;
            text-decoration: none;
            color: var(--obscuro);
        }

        .brand img {
            height: 4rem;
        }

        .brand span {
            font-size: 2.4rem;
            font-weight: 700;
        }

        .user-nav {
            display: flex;
            align-items: center;
            gap: 2rem;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 1rem;
            background: var(--primario);
            color: var(--blanco);
            padding: 0.8rem 1.5rem;
            border-radius: 2rem;
            font-weight: 500;
        }

        .user-info i {
            font-size: 1.8rem;
        }

        .dashboard-container {
            max-width: 1400px;
            margin: 2rem auto;
            padding: 0 2rem;
        }

        .dashboard-title {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 3rem;
        }

        .dashboard-title h1 {
            font-size: 2.8rem;
            color: var(--primario);
            margin: 0;
        }

        .btn-add {
            display: flex;
            align-items: center;
            gap: 1rem;
            background: var(--primario);
            color: var(--blanco);
            padding: 1rem 2rem;
            border-radius: 0.5rem;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-add:hover {
            background: var(--secundario);
            transform: translateY(-2px);
        }

        .products-table {
            background: var(--blanco);
            border-radius: 1rem;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            width: 100%;
            border-collapse: collapse;
        }

        .products-table th {
            background: var(--primario);
            color: var(--blanco);
            font-weight: 600;
            padding: 1.5rem;
            text-align: left;
            font-size: 1.4rem;
        }

        .products-table td {
            padding: 1.2rem 1.5rem;
            border-bottom: 1px solid #e0e0e0;
            font-size: 1.4rem;
            color: var(--obscuro);
        }

        .products-table tr:hover {
            background: rgba(21, 101, 192, 0.05);
        }

        .products-table tr:last-child td {
            border-bottom: none;
        }

        .thumb {
            width: 6rem;
            height: 6rem;
            object-fit: cover;
            border-radius: 0.8rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
        }

        .thumb:hover {
            transform: scale(1.1);
        }

        .price {
            font-weight: 600;
            color: var(--primario);
        }

        .actions {
            display: flex;
            gap: 1rem;
        }

        .btn-action {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.8rem 1.2rem;
            border-radius: 0.5rem;
            font-size: 1.3rem;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .btn-edit {
            background: #e3f2fd;
            color: var(--primario);
        }

        .btn-edit:hover {
            background: var(--primario);
            color: var(--blanco);
        }

        .btn-delete {
            background: #ffebee;
            color: #c62828;
        }

        .btn-delete:hover {
            background: #c62828;
            color: var(--blanco);
        }

        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: var(--gris);
        }

        .empty-state i {
            font-size: 5rem;
            margin-bottom: 2rem;
        }

        @media (max-width: 768px) {
            .dashboard-container {
                padding: 1rem;
            }

            .products-table {
                display: block;
                overflow-x: auto;
            }

            .user-nav {
                gap: 1rem;
            }

            .user-info {
                display: none;
            }
        }
    </style>
</head>
<body>
    <header class="dashboard-header">
        <a href="../index.html" class="brand">
            <img src="../img/icon.ico" alt="SportX Logo">
            <span>SPORTX</span>
        </a>
        <nav class="user-nav">
            <a href="productos.php" class="btn-action btn-edit">
                <i class="fas fa-store"></i>
                Ver Tienda
            </a>
            <div class="user-info">
                <i class="fas fa-user-circle"></i>
                <span><?= htmlspecialchars($nombre) ?></span>
            </div>
            <a href="logout.php" class="btn-action btn-delete">
                <i class="fas fa-sign-out-alt"></i>
                Cerrar sesión
            </a>
        </nav>
    </header>

<main class="dashboard-container">
    <div class="dashboard-title">
        <h1><?php echo $rol == 'admin' ? 'Panel de Administración' : 'Mi Cuenta'; ?></h1>
        <?php if($rol == 'admin'): ?>
            <a href="agregar_producto.php" class="btn-add">
                <i class="fas fa-plus-circle"></i>
                Agregar Nuevo Producto
            </a>
        <?php endif; ?>
    </div>

    <?php if(!empty($deleteError)): ?>
        <div style="margin-bottom:1.5rem;" class="mensaje mensaje-error">
            <?= $deleteError ?>
        </div>
    <?php endif; ?>

    <?php if($rol == 'admin'): ?>
        <?php
        $sql = "SELECT p.*, c.nombre AS categoria_nombre, m.nombre AS marca_nombre 
                FROM producto p
                LEFT JOIN categoria c ON p.id_categoria = c.id_categoria
                LEFT JOIN marca m ON p.id_marca = m.id_marca
                ORDER BY p.id_producto DESC";
        $result = $conn->query($sql);
        
        if($result && $result->num_rows > 0):
        ?>
            <table class="products-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Imagen</th>
                        <th>Nombre</th>
                        <th>Categoría</th>
                        <th>Marca</th>
                        <th>Precio</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td>#<?= str_pad($row['id_producto'], 4, '0', STR_PAD_LEFT); ?></td>
                        <td>
                            <img class="thumb" 
                                src="../<?= htmlspecialchars($row['imagen']) ?>" 
                                alt="<?= htmlspecialchars($row['nombre']) ?>"
                                onerror="this.src='../img/placeholder.jpg'">
                        </td>
                        <td>
                            <strong><?= htmlspecialchars($row['nombre']); ?></strong>
                        </td>
                        <td>
                            <span class="category">
                                <i class="fas fa-tag"></i>
                                <?= htmlspecialchars($row['categoria_nombre'] ?? 'Sin categoría'); ?>
                            </span>
                        </td>
                        <td>
                            <span class="brand">
                                <i class="fas fa-building"></i>
                                <?= htmlspecialchars($row['marca_nombre'] ?? 'Sin marca'); ?>
                            </span>
                        </td>
                        <td class="price">$<?= number_format($row['precio'], 2); ?> MXN</td>
                        <td class="actions">
                            <a href="editar_producto.php?id=<?= $row['id_producto'] ?>" 
                               class="btn-action btn-edit" 
                               title="Editar producto">
                                <i class="fas fa-edit"></i>
                                Editar
                            </a>
                            <a href="?eliminar=<?= $row['id_producto'] ?>" 
                               class="btn-action btn-delete"
                               title="Eliminar producto" 
                               onclick="return confirm('¿Estás seguro de que deseas eliminar este producto? Esta acción no se puede deshacer.')">
                                <i class="fas fa-trash-alt"></i>
                                Eliminar
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-box-open"></i>
                <h2>No hay productos</h2>
                <p>Comienza agregando algunos productos a tu inventario</p>
                <a href="agregar_producto.php" class="btn-add">
                    <i class="fas fa-plus-circle"></i>
                    Agregar Primer Producto
                </a>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <div class="user-dashboard">
            <div class="welcome-message">
                <h2>Bienvenido, <?= htmlspecialchars($nombre) ?></h2>
                <p>Aquí podrás ver tus pedidos y gestionar tu cuenta.</p>
            </div>
            <!-- Aquí puedes agregar más funcionalidades para usuarios normales -->
        </div>
    <?php endif; ?>

</main>
</body>
</html>
