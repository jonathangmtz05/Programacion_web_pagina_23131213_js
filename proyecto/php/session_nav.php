<?php
session_start();
header('Content-Type: text/html; charset=utf-8');

// Función para obtener el número de items en el carrito
function getCartItemCount() {
    if (isset($_SESSION['carrito']) && is_array($_SESSION['carrito'])) {
        return count($_SESSION['carrito']);
    }
    return 0;
}

// Generar la navegación basada en el estado de la sesión
?>
<nav class="nav-usuario">
    <?php if (!isset($_SESSION['usuario'])): ?>
        <!-- Usuario NO logueado -->
        <a href="php/login.php" class="nav-usuario-link">
            <i class="fas fa-user"></i>
            Iniciar Sesión
        </a>
        <a href="php/registrar.php" class="nav-usuario-link">
            <i class="fas fa-user-plus"></i>
            Registrarse
        </a>
    <?php else: ?>
        <!-- Usuario logueado -->
        <div class="usuario-info">
            <i class="fas fa-user-circle"></i>
            <span>Bienvenido, <?php echo htmlspecialchars($_SESSION['usuario']); ?></span>
        </div>
        <button onclick="window.location.href='php/logout.php'" class="cerrar-sesion">
            <i class="fas fa-sign-out-alt"></i>
            Cerrar Sesión
        </button>
    <?php endif; ?>
    
    <!-- Carrito siempre visible -->
    <a href="php/carrito.php" class="nav-usuario-link carrito-link">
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