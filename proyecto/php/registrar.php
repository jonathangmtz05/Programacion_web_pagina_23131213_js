<?php
session_start();
include("conexion.php");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nombre = $_POST['nombre'];
    $email = $_POST['email'];
    $password = password_hash($_POST['contrasena'], PASSWORD_DEFAULT);

    // Revisar si el email ya existe
    $stmt = $conn->prepare("SELECT * FROM usuarios WHERE email=?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $resultado = $stmt->get_result();

    if($resultado->num_rows > 0) {
        $error = "El correo ya está registrado";
    } else {
        $rol = 'cliente'; // Siempre cliente al registrarse
        $stmt = $conn->prepare("INSERT INTO usuarios(nombre,email,contrasena,rol) VALUES(?,?,?,?)");
        $stmt->bind_param("ssss", $nombre, $email, $password, $rol);
        if($stmt->execute()){
            header("Location: login.php?registro=exitoso");
            exit();
        } else {
            $error = "Error al registrar: " . $conn->error;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro - SportX</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        .registro-container {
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

        .registro-card {
            margin: auto;
            width: 90%;
            max-width: 500px;
            background: var(--blanco);
            padding: 3rem;
            border-radius: 1rem;
            box-shadow: 0 8px 24px rgba(0,0,0,0.1);
        }

        .registro-header {
            text-align: center;
            margin-bottom: 3rem;
        }

        .registro-header h1 {
            color: var(--primario);
            font-size: 2.8rem;
            margin-bottom: 1rem;
        }

        .registro-header p {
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

        .password-requirements {
            margin-top: 0.8rem;
            font-size: 1.2rem;
            color: var(--gris);
            padding-left: 2rem;
        }

        .password-requirements i {
            color: var(--primario);
            margin-right: 0.5rem;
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
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 1rem;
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

        .registro-footer {
            text-align: center;
            margin-top: 2rem;
            color: var(--obscuro);
            font-size: 1.4rem;
        }

        .registro-footer a {
            color: var(--primario);
            text-decoration: none;
            font-weight: 600;
            margin-left: 0.5rem;
        }

        .registro-footer a:hover {
            text-decoration: underline;
        }

        @media (max-width: 480px) {
            .registro-card {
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
<div class="registro-container">
    <!-- Navegación superior -->
    <nav class="nav-top">
        <a href="../index.html" class="brand">
            <img src="../img/icon.ico" alt="SportX Logo">
            <span>SPORTX</span>
        </a>
        <a href="login.php" class="boton boton-secundario">
            <i class="fas fa-sign-in-alt"></i>
            Iniciar Sesión
        </a>
    </nav>

    <!-- Tarjeta de registro -->
    <div class="registro-card">
        <div class="registro-header">
            <h1>Crear Cuenta</h1>
            <p>Únete a nuestra comunidad deportiva</p>
        </div>

        <?php if(!empty($error)): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

    <form id="form-registrar" method="POST" action="">
            <div class="form-group">
                <label for="nombre">Nombre completo</label>
                <i class="fas fa-user"></i>
                <input type="text" id="nombre" name="nombre" required 
                       placeholder="Ingresa tu nombre">
            </div>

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
                       placeholder="Crea una contraseña segura"
                       pattern="(?=.*\d)(?=.*[a-z])(?=.*[A-Z]).{8,}"
                       title="Debe contener al menos 8 caracteres, incluyendo mayúsculas, minúsculas y números">
                <div class="password-requirements">
                    <p><i class="fas fa-check-circle"></i> Mínimo 8 caracteres</p>
                    <p><i class="fas fa-check-circle"></i> Al menos una mayúscula</p>
                    <p><i class="fas fa-check-circle"></i> Al menos un número</p>
                </div>
            </div>

            <button type="submit" class="submit-btn">
                <i class="fas fa-user-plus"></i>
                Crear Cuenta
            </button>
        </form>

        <div class="registro-footer">
            ¿Ya tienes cuenta?
            <a href="login.php">Inicia sesión aquí</a>
        </div>
    </div>
</div>
    </body>
    <script src="../js/validations.js"></script>
</html>
