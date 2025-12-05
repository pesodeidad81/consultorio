<?php
session_start();
require_once 'Conexion.php';
// Aunque Auth no se usa directamente en el registro, se incluye para asegurar el entorno
require_once 'Auth.php'; 

$mensaje = '';
$error = '';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nombre_completo = trim($_POST['nombre_completo'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $confirm_password = trim($_POST['confirm_password'] ?? '');

    // 1. Validaciones de Formulario
    if (empty($nombre_completo) || empty($username) || empty($password) || empty($confirm_password)) {
        $error = "Todos los campos son requeridos.";
    } elseif ($password !== $confirm_password) {
        $error = "Las contraseñas no coinciden.";
    } elseif (strlen($password) < 8) {
        $error = "La contraseña debe tener al menos 8 caracteres.";
    } elseif (!preg_match('/[a-z]/', $password)) {
        $error = "La contraseña debe contener al menos una letra minúscula.";
    } elseif (!preg_match('/[A-Z]/', $password)) {
        $error = "La contraseña debe contener al menos una letra mayúscula.";
    } elseif (!preg_match('/[0-9]/', $password)) {
        $error = "La contraseña debe contener al menos un número.";
    } elseif (!preg_match('/[^a-zA-Z0-9]/', $password)) {
        $error = "La contraseña debe contener al menos un carácter especial (!@#$%^&*, etc.).";
    } else {
        // Iniciar Transacción para asegurar la integridad de las dos tablas
        $conexion->begin_transaction();
        
        try {
            // 2. Verificar si el nombre de usuario ya existe
            $stmt_check = $conexion->prepare("SELECT id FROM usuarios WHERE nombre = ?");
            $stmt_check->bind_param("s", $username);
            $stmt_check->execute();
            $result_check = $stmt_check->get_result();

            if ($result_check->num_rows > 0) {
                throw new Exception("El nombre de usuario ya está en uso. Por favor, elija otro.");
            }
            $stmt_check->close();

            // 3. Crear hash de la contraseña y definir rol
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $rol = 'paciente';

            // 4. Insertar en la tabla 'usuarios'
            $stmt_user = $conexion->prepare("INSERT INTO usuarios (nombre, password, rol) VALUES (?, ?, ?)");
            $stmt_user->bind_param("sss", $username, $password_hash, $rol);
            if (!$stmt_user->execute()) {
                // Mejora de error: Muestra el error SQL exacto si la inserción falla
                throw new Exception("Error al crear la cuenta de usuario. ERROR SQL: " . $stmt_user->error);
            }
            $usuario_id = $conexion->insert_id;
            $stmt_user->close();

            // 5. Insertar en la tabla 'pacientes'
            $stmt_paciente = $conexion->prepare("INSERT INTO pacientes (nombre_completo, usuario_id) VALUES (?, ?)");
            $stmt_paciente->bind_param("si", $nombre_completo, $usuario_id);
            if (!$stmt_paciente->execute()) {
                // Mejora de error: Muestra el error SQL exacto si la inserción falla
                throw new Exception("Error al crear el perfil del paciente. ERROR SQL: " . $stmt_paciente->error);
            }
            $stmt_paciente->close();

            // 6. Confirmar la transacción
            $conexion->commit();
            
            // 7. Redirigir al login con mensaje de éxito
            header("Location: login.php?registro=exitoso");
            exit;

        } catch (Exception $e) {
            $conexion->rollback(); // Revertir cambios si algo falla
            $error = "Error al registrar: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro de Paciente - Consultorio Dolores</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Estilos CSS (se omiten por brevedad, asume los estilos anteriores) */
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; }
        body::before { content: ""; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: url("fondo.png") no-repeat center center fixed; background-size: cover; z-index: -2; }
        body::after { content: ""; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0, 0, 0, 0.3); z-index: -1; }
        .container { max-width: 500px; margin: 100px auto 50px auto; padding: 20px; }
        .header { position: fixed; top: 0; left: 0; width: 100%; padding: 15px 20px; text-align: center; z-index: 1000; background: rgba(255, 255, 255, 0.1); backdrop-filter: blur(12px); border-bottom: 1px solid rgba(255, 255, 255, 0.2); box-shadow: 0 4px 30px rgba(0, 0, 0, 0.1); }
        .header h1 { color: #f0f0f0; text-shadow: 0 1px 3px rgba(0,0,0,0.4); }
        .form-container { padding: 30px; background: rgba(255, 255, 255, 0.15); backdrop-filter: blur(10px); border: 1px solid rgba(255, 255, 255, 0.2); box-shadow: 0 4px 30px rgba(0, 0, 0, 0.1); border-radius: 12px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: bold; color: #f0f0f0; }
        .input-with-icon { position: relative; }
        .input-icon { position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: rgba(255, 255, 255, 0.7); font-size: 18px; }
        .form-group input { width: 100%; padding: 12px 15px 12px 45px; font-size: 16px; background: rgba(255, 255, 255, 0.2); border: 1px solid rgba(255, 255, 255, 0.3); border-radius: 8px; color: #f0f0f0; }
        .submit-button { padding: 12px 30px; border: none; border-radius: 8px; font-size: 16px; font-weight: bold; cursor: pointer; width: 100%; transition: all 0.3s; background: rgba(255, 255, 255, 0.2); border: 1px solid rgba(255, 255, 255, 0.3); color: #f0f0f0; }
        .submit-button:hover { background: #007bff; color: white; border-color: #007bff; transform: scale(1.02); }
        .error-message { background: rgba(220, 53, 69, 0.3); color: white; padding: 15px; border-radius: 8px; margin-bottom: 20px; text-align: center; border: 1px solid rgba(220, 53, 69, 0.5); }
        .requirements { background: rgba(255, 255, 255, 0.1); padding: 15px; border-radius: 8px; margin-bottom: 20px; color: #f0f0f0; font-size: 14px; }
        .requirements h4 { margin-bottom: 10px; color: #007bff; }
        .back-to-login { display: block; text-align: center; margin-top: 20px; color: #f0f0f0; text-decoration: none; font-size: 14px; transition: color 0.3s; }
        .back-to-login:hover { color: #007bff; }
    </style>
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-hospital"></i> Consultorio Dolores</h1>
    </div>

    <div class="container">
        <div class="form-container">
            <h2><i class="fas fa-user-plus"></i> Registro de Paciente</h2>
            
            <?php if ($error): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <div class="requirements">
                <h4><i class="fas fa-shield-alt"></i> Requisitos de Contraseña</h4>
                <p>Mínimo 8 caracteres, mayúscula, minúscula, número y un carácter especial.</p>
            </div>

            <form method="POST" action="">
                <div class="form-group">
                    <label for="nombre_completo">
                        <i class="fas fa-id-card"></i> Nombre Completo
                    </label>
                    <div class="input-with-icon">
                        <i class="fas fa-id-card input-icon"></i>
                        <input type="text" id="nombre_completo" name="nombre_completo" required placeholder="Su nombre y apellido">
                    </div>
                </div>

                <div class="form-group">
                    <label for="username">
                        <i class="fas fa-user"></i> Nombre de Usuario
                    </label>
                    <div class="input-with-icon">
                        <i class="fas fa-user input-icon"></i>
                        <input type="text" id="username" name="username" required placeholder="Usuario para iniciar sesión">
                    </div>
                </div>

                <div class="form-group">
                    <label for="password">
                        <i class="fas fa-lock"></i> Contraseña
                    </label>
                    <div class="input-with-icon">
                        <i class="fas fa-lock input-icon"></i>
                        <input type="password" id="password" name="password" required placeholder="Contraseña segura">
                    </div>
                </div>

                <div class="form-group">
                    <label for="confirm_password">
                        <i class="fas fa-lock"></i> Confirmar Contraseña
                    </label>
                    <div class="input-with-icon">
                        <i class="fas fa-lock input-icon"></i>
                        <input type="password" id="confirm_password" name="confirm_password" required placeholder="Repita la contraseña">
                    </div>
                </div>

                <button type="submit" class="submit-button">
                    <i class="fas fa-user-plus"></i> Registrarme
                </button>
            </form>

            <a href="login.php" class="back-to-login">
                <i class="fas fa-arrow-left"></i> Ya tengo cuenta, Iniciar Sesión
            </a>
        </div>
    </div>
</body>
</html>
<?php $conexion->close(); ?>