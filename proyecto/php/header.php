<?php
session_start();

// Función para obtener el número de items en el carrito
function getCartItemCount() {
    if (isset($_SESSION['carrito']) && is_array($_SESSION['carrito'])) {
        return count($_SESSION['carrito']);
    }
    return 0;
}
?>

<header class="header">
    <h1 class="titulo">
        <img src="<?php echo $baseUrl; ?>img/icon.ico" alt="SportX Icon" style="height: 40px; vertical-align: middle; margin-right: 10px;">
        SPORTX <span></span>
    </h1>
    
    <nav class="nav-usuario">
        <?php if (!isset($_SESSION['usuario'])): ?>
            <!-- Usuario NO logueado -->
            <a href="<?php echo $baseUrl; ?>php/login.php" class="nav-usuario-link">
                <i class="fas fa-user"></i>
                Iniciar Sesión
            </a>
            <a href="<?php echo $baseUrl; ?>php/registrar.php" class="nav-usuario-link">
                <i class="fas fa-user-plus"></i>
                Registrarse
            </a>
        <?php else: ?>
            <!-- Usuario logueado -->
            <div class="usuario-info">
                <i class="fas fa-user-circle"></i>
                <span>Bienvenido, <?php echo htmlspecialchars($_SESSION['usuario']); ?></span>
            </div>
            <button onclick="window.location.href='<?php echo $baseUrl; ?>php/logout.php'" class="cerrar-sesion">
                <i class="fas fa-sign-out-alt"></i>
                Cerrar Sesión
            </button>
        <?php endif; ?>
        
        <!-- Carrito (visible siempre) -->
        <a href="<?php echo $baseUrl; ?>php/carrito.php" class="nav-usuario-link carrito-link">
            <i class="fas fa-shopping-cart"></i>
            Carrito
            <?php
            $cartCount = getCartItemCount();
            if ($cartCount > 0) {
                echo '<span class="carrito-contador">' . $cartCount . '</span>';
            }
            ?>
        </a>
    </nav>
</header>

<div class="nav-bg">
    <nav class="navegacion-principal contenedor">
        <a href="<?php echo $baseUrl; ?>">Inicio</a>
        <a href="<?php echo $baseUrl; ?>php/productos.php">Productos</a>
        <a href="#">Fútbol</a>
        <a href="#">Basketball</a>
        <a href="#">Natación</a>
        <a href="#">Contacto</a>
    </nav>
</div>