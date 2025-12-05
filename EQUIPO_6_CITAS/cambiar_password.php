<?php
session_start();
require_once 'Conexion.php';

// Verificar que sea el doctor
if (!isset($_SESSION['usuario']) || $_SESSION['usuario'] !== 'dr.gerardo' || $_SESSION['rol'] !== 'doctor') {
    header("Location: login.php");
    exit;
}

$mensaje = '';
$error = '';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $password_actual = trim($_POST['password_actual'] ?? '');
    $nueva_password = trim($_POST['nueva_password'] ?? '');
    $confirmar_password = trim($_POST['confirmar_password'] ?? '');
    
    // Validaciones
    if (empty($password_actual) || empty($nueva_password) || empty($confirmar_password)) {
        $error = "Todos los campos son requeridos.";
    } elseif ($nueva_password !== $confirmar_password) {
        $error = "Las nuevas contraseñas no coinciden.";
    } elseif (strlen($nueva_password) < 8) {
        $error = "La nueva contraseña debe tener al menos 8 caracteres.";
    } elseif (!preg_match('/[a-z]/', $nueva_password)) {
        $error = "La nueva contraseña debe contener al menos una letra minúscula.";
    } elseif (!preg_match('/[A-Z]/', $nueva_password)) {
        $error = "La nueva contraseña debe contener al menos una letra mayúscula.";
    } elseif (!preg_match('/[0-9]/', $nueva_password)) {
        $error = "La nueva contraseña debe contener al menos un número.";
    } elseif (!preg_match('/[^a-zA-Z0-9]/', $nueva_password)) {
        $error = "La nueva contraseña debe contener al menos un carácter especial (!@#$%^&*, etc.).";
    } else {
        // Verificar contraseña actual
        $stmt = $conexion->prepare("SELECT password FROM usuarios WHERE nombre = ?");
        $stmt->bind_param("s", $_SESSION['usuario']);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            if (password_verify($password_actual, $user['password'])) {
                // Hash de la nueva contraseña
                $nueva_password_hash = password_hash($nueva_password, PASSWORD_DEFAULT);
                
                // Actualizar en base de datos
                $update = $conexion->prepare("UPDATE usuarios SET password = ?, updated_at = NOW() WHERE nombre = ?");
                $update->bind_param("ss", $nueva_password_hash, $_SESSION['usuario']);
                
                if ($update->execute()) {
                    $mensaje = "Contraseña actualizada exitosamente.";
                    
                    // Registrar el cambio
                    $log = $conexion->prepare("
                        INSERT INTO password_changes 
                        (user_id, changed_at, ip_address) 
                        VALUES (?, NOW(), ?)
                    ");
                    $log->bind_param("is", $_SESSION['user_id'], $_SERVER['REMOTE_ADDR']);
                    $log->execute();
                    $log->close();
                } else {
                    $error = "Error al actualizar la contraseña: " . $conexion->error;
                }
                $update->close();
            } else {
                $error = "La contraseña actual es incorrecta.";
            }
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cambiar Contraseña - Consultorio Dolores</title>
    <style>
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
            max-width: 500px;
            margin: 150px auto 50px auto;
            padding: 20px;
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
            font-size: 2.2em;
        }

        .form-container {
            padding: 40px;
            width: 100%;
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 4px 30px rgba(0, 0, 0, 0.1);
            border-radius: 12px;
        }

        .form-group {
            margin-bottom: 25px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #f0f0f0;
            font-size: 14px;
        }

        input {
            width: 100%;
            padding: 15px;
            font-size: 16px;
            background: rgba(255, 255, 255, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.3);
            border-radius: 8px;
            color: #f0f0f0;
        }

        input:focus {
            background: rgba(255, 255, 255, 0.3);
            border: 1px solid rgba(255, 255, 255, 0.5);
            outline: none;
        }

        .submit-button {
            padding: 15px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            width: 100%;
            background: rgba(255, 255, 255, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.3);
            color: #f0f0f0;
            transition: all 0.3s;
        }

        .submit-button:hover {
            background: #007bff;
            color: white;
            border-color: #007bff;
        }

        .success-message, .error-message {
            padding: 15px;
            border-radius: 12px;
            margin-bottom: 25px;
            color: #ffffff;
            backdrop-filter: blur(5px);
        }

        .success-message {
            background: rgba(40, 167, 69, 0.3);
            border: 1px solid rgba(40, 167, 69, 0.5);
        }

        .error-message {
            background: rgba(220, 53, 69, 0.3);
            border: 1px solid rgba(220, 53, 69, 0.5);
        }

        .requirements {
            background: rgba(255, 255, 255, 0.1);
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            color: #f0f0f0;
            font-size: 14px;
        }

        .requirements h4 {
            margin-bottom: 10px;
            color: #007bff;
        }

        .requirement {
            margin: 5px 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .requirement.valid {
            color: #28a745;
        }

        .requirement.invalid {
            color: #dc3545;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-hospital"></i> Consultorio Dolores</h1>
        <p>Cambiar Contraseña - Dr. Gerardo</p>
    </div>

    <div class="container">
        <?php if ($mensaje): ?>
            <div class="success-message">
                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($mensaje); ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="error-message">
                <i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <div class="form-container">
            <div class="requirements">
                <h4><i class="fas fa-shield-alt"></i> Requisitos de Seguridad</h4>
                <div class="requirement invalid" id="req-length">• Mínimo 8 caracteres</div>
                <div class="requirement invalid" id="req-lower">• Una letra minúscula</div>
                <div class="requirement invalid" id="req-upper">• Una letra mayúscula</div>
                <div class="requirement invalid" id="req-number">• Un número</div>
                <div class="requirement invalid" id="req-special">• Un carácter especial</div>
            </div>

            <form method="POST" action="" id="passwordForm">
                <div class="form-group">
                    <label for="password_actual">Contraseña Actual:</label>
                    <input type="password" id="password_actual" name="password_actual" required>
                </div>

                <div class="form-group">
                    <label for="nueva_password">Nueva Contraseña:</label>
                    <input type="password" id="nueva_password" name="nueva_password" required>
                </div>

                <div class="form-group">
                    <label for="confirmar_password">Confirmar Nueva Contraseña:</label>
                    <input type="password" id="confirmar_password" name="confirmar_password" required>
                    <small id="password-match" style="color: #dc3545; display: block; margin-top: 5px;"></small>
                </div>

                <button type="submit" class="submit-button">
                    <i class="fas fa-key"></i> Cambiar Contraseña
                </button>
            </form>
        </div>
    </div>

    <script>
        const nuevaPassword = document.getElementById('nueva_password');
        const confirmPassword = document.getElementById('confirmar_password');
        
        function validatePassword() {
            const value = nuevaPassword.value;
            
            // Validar requisitos
            const hasLength = value.length >= 8;
            const hasLower = /[a-z]/.test(value);
            const hasUpper = /[A-Z]/.test(value);
            const hasNumber = /\d/.test(value);
            const hasSpecial = /[^a-zA-Z0-9]/.test(value);
            
            // Actualizar interfaz
            updateRequirement('length', hasLength);
            updateRequirement('lower', hasLower);
            updateRequirement('upper', hasUpper);
            updateRequirement('number', hasNumber);
            updateRequirement('special', hasSpecial);
            
            // Validar coincidencia
            const matchText = document.getElementById('password-match');
            if (confirmPassword.value !== "") {
                if (nuevaPassword.value !== confirmPassword.value) {
                    matchText.innerHTML = "❌ Las contraseñas no coinciden";
                    matchText.style.color = '#dc3545';
                } else {
                    matchText.innerHTML = "✅ Las contraseñas coinciden";
                    matchText.style.color = '#28a745';
                }
            }
        }
        
        function updateRequirement(type, isValid) {
            const element = document.getElementById(`req-${type}`);
            if (isValid) {
                element.classList.remove('invalid');
                element.classList.add('valid');
                element.innerHTML = element.innerHTML.replace('•', '✓');
            } else {
                element.classList.remove('valid');
                element.classList.add('invalid');
                element.innerHTML = element.innerHTML.replace('✓', '•');
            }
        }
        
        nuevaPassword.addEventListener('input', validatePassword);
        confirmPassword.addEventListener('input', validatePassword);
        
        // Validación del formulario
        document.getElementById('passwordForm').addEventListener('submit', function(e) {
            const passwordActual = document.getElementById('password_actual').value.trim();
            const nuevaPassword = document.getElementById('nueva_password').value.trim();
            const confirmPassword = document.getElementById('confirmar_password').value.trim();
            
            if (!passwordActual || !nuevaPassword || !confirmPassword) {
                e.preventDefault();
                alert('Por favor, complete todos los campos');
                return false;
            }
            
            if (nuevaPassword !== confirmPassword) {
                e.preventDefault();
                alert('Las nuevas contraseñas no coinciden');
                return false;
            }
            
            // Validar requisitos
            if (nuevaPassword.length < 8) {
                e.preventDefault();
                alert('La contraseña debe tener al menos 8 caracteres');
                return false;
            }
            
            if (!/[a-z]/.test(nuevaPassword)) {
                e.preventDefault();
                alert('La contraseña debe contener al menos una letra minúscula');
                return false;
            }
            
            if (!/[A-Z]/.test(nuevaPassword)) {
                e.preventDefault();
                alert('La contraseña debe contener al menos una letra mayúscula');
                return false;
            }
            
            if (!/\d/.test(nuevaPassword)) {
                e.preventDefault();
                alert('La contraseña debe contener al menos un número');
                return false;
            }
            
            if (!/[^a-zA-Z0-9]/.test(nuevaPassword)) {
                e.preventDefault();
                alert('La contraseña debe contener al menos un carácter especial');
                return false;
            }
            
            return true;
        });
    </script>
</body>
</html>
<?php $conexion->close(); ?>