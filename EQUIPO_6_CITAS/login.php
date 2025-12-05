<?php
session_start();
require_once 'Conexion.php';
require_once 'Auth.php';

// Crear instancia de autenticación
$auth = new Auth($conexion);

$error = '';

// Manejo de mensajes del sistema
$mensaje_sistema = '';

if (isset($_GET['logout']) && $_GET['logout'] == '1') {
    $mensaje_sistema = "<div class='success-message'><i class='fas fa-check-circle'></i> Sesión cerrada exitosamente.</div>";
} elseif (isset($_GET['timeout']) && $_GET['timeout'] == '1') {
    $mensaje_sistema = "<div class='error-message'><i class='fas fa-clock'></i> Sesión expirada. Por favor, inicie sesión nuevamente.</div>";
} elseif (isset($_GET['registro']) && $_GET['registro'] == 'exitoso') {
    $mensaje_sistema = "<div class='success-message'><i class='fas fa-check-circle'></i> ¡Registro exitoso! Ya puedes iniciar sesión.</div>";
} elseif (isset($_GET['acceso']) && $_GET['acceso'] == 'denegado') {
    $mensaje_sistema = "<div class='error-message'><i class='fas fa-exclamation-triangle'></i> Acceso denegado. Debes iniciar sesión.</div>";
}

// Procesar login
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $usuario = trim($_POST['usuario'] ?? '');
    $password = trim($_POST['password'] ?? '');
    
    if (empty($usuario) || empty($password)) {
        $error = "Usuario y contraseña son requeridos.";
    } 
    
    // **CORRECCIÓN CLAVE: Usar Auth para verificar el hash de la base de datos**
    if (!$error && $auth->login($usuario, $password)) {
        // Redirigir según rol
        if ($auth->isDoctor() || $auth->isAdmin()) {
            header("Location: citas.php");
        } else {
            header("Location: index.php");
        }
        exit;
    } elseif (!$error) {
        $error = "Usuario o contraseña incorrectos.";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión - Consultorio Dolores</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* --- ESTILOS --- */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
        }

        body::before {
            content: "";
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: url("fondo.png") no-repeat center center fixed;
            background-size: cover;
            z-index: -2;
        }

        body::after {
            content: "";
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.3);
            z-index: -1;
        }

        .container {
            max-width: 1200px;
            margin: 130px auto 0 auto;
            padding: 20px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .header {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            padding: 15px 20px;
            text-align: center;
            z-index: 1000;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 4px 30px rgba(0, 0, 0, 0.1);
        }

        .header h1 {
            color: #f0f0f0;
            text-shadow: 0 1px 3px rgba(0,0,0,0.4);
        }

        .header p {
            color: #e0e0e0;
            text-shadow: 0 1px 3px rgba(0,0,0,0.4);
        }

        .form-container {
            padding: 30px;
            max-width: 500px;
            margin: 0 auto;
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 4px 30px rgba(0, 0, 0, 0.1);
            border-radius: 12px;
            animation: fadeIn 0.5s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #f0f0f0;
            text-shadow: 0 1px 3px rgba(0,0,0,0.4);
        }

        .input-with-icon {
            position: relative;
        }

        .input-icon {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: rgba(255, 255, 255, 0.7);
            font-size: 18px;
        }

        .form-group input {
            width: 100%;
            padding: 12px 15px 12px 45px;
            font-size: 16px;
            transition: all 0.3s;
            background: rgba(255, 255, 255, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.3);
            border-radius: 8px;
            color: #f0f0f0;
        }

        .form-group input::placeholder {
            color: rgba(255, 255, 255, 0.6);
        }

        .form-group input:focus {
            background: rgba(255, 255, 255, 0.3);
            border: 1px solid rgba(255, 255, 255, 0.5);
            outline: none;
            box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.2);
        }

        .show-password {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: rgba(255, 255, 255, 0.7);
            cursor: pointer;
            font-size: 18px;
            transition: color 0.3s;
        }

        .show-password:hover {
            color: #ffffff;
        }

        .submit-button {
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            width: 100%;
            transition: all 0.3s;
            background: rgba(255, 255, 255, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.3);
            color: #f0f0f0;
            text-shadow: 0 1px 2px rgba(0,0,0,0.2);
        }

        .submit-button:hover {
            background: #007bff;
            color: white;
            border-color: #007bff;
            transform: scale(1.02);
        }

        .secondary-button {
            padding: 12px;
            background: rgba(255, 255, 255, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.3);
            color: #f0f0f0;
            border-radius: 8px;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 15px;
            width: 100%;
            text-decoration: none;
            text-align: center;
            display: block;
        }

        .secondary-button:hover {
            background: #007bff;
            color: white;
            border-color: #007bff;
        }

        .error-message {
            background: rgba(220, 53, 69, 0.3);
            color: white;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
            border: 1px solid rgba(220, 53, 69, 0.5);
            animation: shake 0.5s;
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }

        .success-message {
            background: rgba(40, 167, 69, 0.3);
            color: white;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
            border: 1px solid rgba(40, 167, 69, 0.5);
        }

        .login-footer {
            text-align: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.2);
            color: rgba(255, 255, 255, 0.8);
            font-size: 14px;
        }

        .password-toggle {
            cursor: pointer;
            user-select: none;
            color: rgba(0, 123, 255, 0.8);
            font-size: 12px;
            display: inline-block;
            margin-left: 10px;
            transition: color 0.3s;
        }

        .password-toggle:hover {
            color: #007bff;
        }

        /* Estilos para mensajes del sistema */
        .system-message {
            background: rgba(23, 162, 184, 0.3);
            color: white;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
            border: 1px solid rgba(23, 162, 184, 0.5);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .container {
                margin: 120px auto 0 auto;
                padding: 15px;
            }
            
            .form-container {
                padding: 25px;
            }
            
            .header h1 {
                font-size: 1.8em;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-hospital"></i> Consultorio Dolores</h1>
        <p>Sistema de Gestión Médica</p>
    </div>

    <div class="container">
        <?php echo $mensaje_sistema; ?>

        <?php if ($error): ?>
            <div class="error-message">
                <i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <div class="form-container">
            <form method="POST" action="" id="loginForm">
                <div class="form-group">
                    <label for="usuario">
                        <i class="fas fa-user"></i> Usuario
                    </label>
                    <div class="input-with-icon">
                        <i class="fas fa-user input-icon"></i>
                        <input type="text" 
                               id="usuario" 
                               name="usuario" 
                               required 
                               autocomplete="username"
                               placeholder="Ingrese su usuario"
                               value="<?php echo isset($_POST['usuario']) ? htmlspecialchars($_POST['usuario']) : ''; ?>"
                               autofocus>
                    </div>
                </div>

                <div class="form-group">
                    <label for="password">
                        <i class="fas fa-lock"></i> Contraseña
                        <span class="password-toggle" onclick="togglePassword()">
                            <i class="fas fa-eye"></i> Mostrar
                        </span>
                    </label>
                    <div class="input-with-icon">
                        <i class="fas fa-lock input-icon"></i>
                        <input type="password" 
                               id="password" 
                               name="password" 
                               required 
                               autocomplete="current-password"
                               placeholder="Ingrese su contraseña">
                    </div>
                </div>

                <button type="submit" class="submit-button">
                    <i class="fas fa-sign-in-alt"></i> Iniciar Sesión
                </button>
            </form>

            <div class="login-footer">
                <p>¿No tienes una cuenta?</p>
                <a href="registro.php" class="secondary-button">
                    <i class="fas fa-user-plus"></i> Registrarse como Paciente
                </a>
                
                <p style="margin-top: 20px; font-size: 12px; color: rgba(255, 255, 255, 0.6);">
                    <i class="fas fa-shield-alt"></i> Sistema seguro - Versión 1.0
                </p>
            </div>
        </div>
    </div>

    <script>
        // Función para mostrar/ocultar contraseña
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const toggleText = document.querySelector('.password-toggle');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleText.innerHTML = '<i class="fas fa-eye-slash"></i> Ocultar';
            } else {
                passwordInput.type = 'password';
                toggleText.innerHTML = '<i class="fas fa-eye"></i> Mostrar';
            }
        }
        
        // Validación y carga al enviar
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const submitBtn = this.querySelector('.submit-button');
            const originalText = submitBtn.innerHTML;
            
            // Muestra el spinner inmediatamente
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Verificando...';
            submitBtn.disabled = true;
            
            return true;
        });
        
        // Prevenir reenvío del formulario
        if (window.history.replaceState) {
            window.history.replaceState(null, null, window.location.href);
        }
        
        // Atajo de teclado: Enter en password envía el formulario
        document.getElementById('password').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                document.getElementById('loginForm').submit();
            }
        });
    </script>
</body>
</html>
<?php 
if (isset($conexion)) {
    $conexion->close();
}
?>