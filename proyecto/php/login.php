<?php
session_start();
include("conexion.php");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];
    $password = $_POST['contrasena'];

    $stmt = $conn->prepare("SELECT * FROM usuarios WHERE email=?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $resultado = $stmt->get_result();

    if($resultado->num_rows > 0){
        $usuario = $resultado->fetch_assoc();
        if(password_verify($password, $usuario['contrasena'])){
            $_SESSION['id_usuario'] = $usuario['id_usuario'];
            $_SESSION['nombre'] = $usuario['nombre'];
            $_SESSION['rol'] = $usuario['rol'];
            header("Location: dashboard.php");
            exit();
        } else {
            $error = "Contraseña incorrecta";
        }
    } else {
        $error = "Usuario no encontrado";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - SportX</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        .login-container {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            background: linear-gradient(135deg, #f5f7fa 0%, #e4e9f2 100%);
        }

        .nav-top {
            padding: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: var(--blanco);
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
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

        .login-card {
            margin: auto;
            width: 90%;
            max-width: 400px;
            background: var(--blanco);
            padding: 3rem;
            border-radius: 1rem;
            box-shadow: 0 8px 24px rgba(0,0,0,0.1);
        }

        .login-header {
            text-align: center;
            margin-bottom: 3rem;
        }

        .login-header h1 {
            color: var(--primario);
            font-size: 2.8rem;
            margin-bottom: 1rem;
        }

        .login-header p {
            color: var(--gris);
            font-size: 1.6rem;
        }

        .form-group {
            margin-bottom: 2rem;
            position: relative;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.8rem;
            color: var(--obscuro);
            font-size: 1.4rem;
            font-weight: 500;
        }

        .form-group i {
            position: absolute;
            left: 1.2rem;
            top: 3.8rem;
            color: var(--gris);
        }

        .form-group input {
            width: 100%;
            padding: 1.2rem;
            padding-left: 4rem;
            border: 1px solid var(--gris);
            border-radius: 0.5rem;
            font-size: 1.4rem;
            transition: all 0.3s ease;
        }

        .form-group input:focus {
            border-color: var(--primario);
            box-shadow: 0 0 0 2px rgba(21, 101, 192, 0.1);
            outline: none;
        }

        .submit-btn {
            width: 100%;
            padding: 1.2rem;
            background: var(--primario);
            color: var(--blanco);
            border: none;
            border-radius: 0.5rem;
            font-size: 1.6rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .submit-btn:hover {
            background: var(--secundario);
            transform: translateY(-2px);
        }

        .alert {
            padding: 1.2rem;
            border-radius: 0.5rem;
            margin-bottom: 2rem;
            font-size: 1.4rem;
            font-weight: 500;
        }

        .alert-error {
            background: #ffebee;
            color: #c62828;
            border: 1px solid #ef9a9a;
        }

        .alert-success {
            background: #e8f5e9;
            color: #2e7d32;
            border: 1px solid #a5d6a7;
        }

        .login-footer {
            text-align: center;
            margin-top: 2rem;
            color: var(--obscuro);
            font-size: 1.4rem;
        }

        .login-footer a {
            color: var(--primario);
            text-decoration: none;
            font-weight: 600;
            margin-left: 0.5rem;
        }

        .login-footer a:hover {
            text-decoration: underline;
        }

        @media (max-width: 480px) {
            .login-card {
                padding: 2rem;
            }

            .nav-top {
                padding: 1.5rem;
            }

            .brand span {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>
<div class="login-container">
    <!-- Navegación superior -->
    <nav class="nav-top">
        <a href="../index.html" class="brand">
            <img src="../img/icon.ico" alt="SportX Logo">
            <span>SPORTX</span>
        </a>
        <a href="registrar.php" class="boton boton-secundario">
            <i class="fas fa-user-plus"></i>
            Crear cuenta
        </a>
    </nav>

    <!-- Tarjeta de login -->
    <div class="login-card">
        <div class="login-header">
            <h1>Bienvenido</h1>
            <p>Inicia sesión en tu cuenta</p>
        </div>

        <?php if(!empty($error)): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <?php if(isset($_GET['registro'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                Registro exitoso, inicia sesión
            </div>
        <?php endif; ?>

    <form id="form-login-page" method="POST" action="">
            <div class="form-group">
                <label for="email">Correo electrónico</label>
                <i class="fas fa-envelope"></i>
                <input type="email" id="email" name="email" required 
                       placeholder="ejemplo@correo.com">
            </div>

            <div class="form-group">
                <label for="password">Contraseña</label>
                <i class="fas fa-lock"></i>
                <input type="password" id="password" name="contrasena" required
                       placeholder="Ingresa tu contraseña">
            </div>

            <button type="submit" class="submit-btn">
                <i class="fas fa-sign-in-alt"></i>
                Iniciar Sesión
            </button>
        </form>

        <div class="login-footer">
            ¿No tienes cuenta?
            <a href="registrar.php">Regístrate aquí</a>
        </div>
    </div>
</div>
    </body>
    <script src="../js/validations.js"></script>
</html>
