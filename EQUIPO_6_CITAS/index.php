<?php
session_start();
if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit;
}

if ($_SESSION['rol'] === 'doctor') {
    header("Location: citas.php");
    exit;
}

include 'Conexion.php';

// Obtener ID del paciente
$id_paciente = null;

// **CORRECCIÓN CLAVE:** Buscar el paciente usando su ID de la tabla 'usuarios'
// El ID de usuario se guarda como 'usuario_id' en la tabla 'pacientes'.
$stmt_paciente = $conexion->prepare("SELECT id FROM pacientes WHERE usuario_id = ?");
$stmt_paciente->bind_param("i", $_SESSION['user_id']); // Usamos $_SESSION['user_id']
$stmt_paciente->execute();
$result_paciente = $stmt_paciente->get_result();

if ($result_paciente->num_rows > 0) {
    $paciente = $result_paciente->fetch_assoc();
    $id_paciente = $paciente['id'];
    // Aseguramos que profile_id esté actualizado para mis_citas.php
    $_SESSION['profile_id'] = $id_paciente; 
} else {
    // Mensaje de error más específico
    die("Error crítico: No se encontró un perfil de paciente para el usuario logueado. Verifique que el usuario exista en la tabla 'pacientes' y esté asociado correctamente.");
}
$stmt_paciente->close();

$mensaje = "";
$errors = []; // Inicializar el array de errores

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $fecha = $_POST['fecha'];
    $hora = $_POST['hora'];
    $descripcion = trim($_POST['descripcion']);

    // Validaciones
    
    // Validar que no sea fin de semana
    $diaSemana = date('w', strtotime($fecha));
    if ($diaSemana == 0 || $diaSemana == 6) {
        $errors[] = "No se pueden agendar citas los fines de semana.";
    }
    
    // Validar horario laboral
    $horaNum = (int)str_replace(':', '', $hora);
    if ($horaNum < 800 || $horaNum > 1800) {
        $errors[] = "El horario debe ser entre 8:00 AM y 6:00 PM.";
    }
    
    // Validar anticipación mínima (1 día)
    $fechaActual = new DateTime();
    $fechaCita = new DateTime($fecha);
    if ($fechaCita <= $fechaActual) {
        $errors[] = "Las citas deben agendarse con al menos 1 día de anticipación.";
    }

    if (empty($errors)) {
        // Verificar disponibilidad
        $stmt_verificar = $conexion->prepare("SELECT id FROM citas WHERE fecha = ? AND hora = ?");
        $stmt_verificar->bind_param("ss", $fecha, $hora);
        $stmt_verificar->execute();
        $resultado = $stmt_verificar->get_result();

        if ($resultado->num_rows > 0) {
            $errors[] = "Ya existe una cita programada para esa fecha y hora.";
        }
        $stmt_verificar->close();
    }
    
    if (empty($errors)) {
        // Insertar cita
        $sql = "INSERT INTO citas (fecha, hora, descripcion, Estatus, id_paciente) VALUES (?, ?, ?, ?, ?)";
        $stmt_insert = $conexion->prepare($sql);
        $estatus = 'Pendiente';
        // Usamos la ID del paciente obtenida al inicio
        $stmt_insert->bind_param("ssssi", $fecha, $hora, $descripcion, $estatus, $id_paciente); 

        if ($stmt_insert->execute()) {
            $mensaje = "<div class='success-message'>¡Cita agendada exitosamente! Se ha enviado una solicitud al doctor.</div>";
        } else {
            $mensaje = "<div class='error-message'>Error al agendar la cita: " . $stmt_insert->error . "</div>";
        }
        $stmt_insert->close();
    } else {
        $mensaje = "<div class='error-message'>" . implode("<br>", $errors) . "</div>";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agendar Cita - Consultorio Dolores</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Estilos CSS (similares al diseño anterior) */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f8f9fa;
            color: #333;
        }
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        .header { 
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .header h1 { font-size: 2.5em; margin-bottom: 10px; }
        .header p { font-size: 1.2em; opacity: 0.9; }
        .nav-menu { margin-top: 20px; display: flex; gap: 15px; }
        .nav-button {
            padding: 10px 20px;
            background: rgba(255,255,255,0.2);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        .nav-button:hover {
            background: rgba(255,255,255,0.3);
            transform: translateY(-2px);
        }
        .form-container {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        .form-container h2 {
            color: #2c3e50;
            margin-bottom: 25px;
            font-size: 1.8em;
        }
        .form-group { margin-bottom: 20px; }
        label { 
            display: block; 
            margin-bottom: 8px; 
            color: #2c3e50;
            font-weight: 600;
        }
        input[type="text"], input[type="date"], input[type="time"], textarea, select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 16px;
            transition: all 0.3s ease;
        }
        input:focus, textarea:focus, select:focus {
            outline: none;
            border-color: #3498db;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }
        textarea { resize: vertical; min-height: 100px; }
        .submit-button {
            padding: 15px 30px;
            background: linear-gradient(135deg, #27ae60, #219653);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .submit-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(39, 174, 96, 0.4);
        }
        .error-message {
            background: #e74c3c;
            color: white;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
        }
        .success-message {
            background: #27ae60;
            color: white;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
        }
        .user-info {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-hospital"></i> Consultorio Dolores</h1>
            <p>Bienvenido, <?php echo htmlspecialchars($_SESSION['usuario']); ?></p>
            <div class="nav-menu">
                <a href="index.php" class="nav-button"><i class="fas fa-calendar-plus"></i> Agendar Cita</a>
                <a href="mis_citas.php" class="nav-button"><i class="fas fa-list"></i> Mis Citas</a>
                <a href="logout.php" class="nav-button" style="background:rgba(231, 76, 60, 0.8);">
                    <i class="fas fa-sign-out-alt"></i> Cerrar Sesión
                </a>
            </div>
        </div>

        <?php echo $mensaje; ?>

        <div class="user-info">
            <h3><i class="fas fa-info-circle"></i> Información Importante</h3>
            <p>• Las citas deben agendarse con al menos 1 día de anticipación</p>
            <p>• Horario de atención: Lunes a Viernes de 8:00 AM a 6:00 PM</p>
            <p>• No se agendan citas los fines de semana</p>
        </div>

        <div class="form-container">
            <h2><i class="fas fa-calendar-plus"></i> Agendar Nueva Cita</h2>
            <form method="POST" action="">
                <div class="form-group">
                    <label for="fecha"><i class="fas fa-calendar"></i> Fecha:</label>
                    <input type="date" id="fecha" name="fecha" min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" required>
                </div>

                <div class="form-group">
                    <label for="hora"><i class="fas fa-clock"></i> Hora:</label>
                    <input type="time" id="hora" name="hora" min="08:00" max="18:00" required>
                </div>

                <div class="form-group">
                    <label for="descripcion"><i class="fas fa-stethoscope"></i> Motivo de la consulta:</label>
                    <textarea id="descripcion" name="descripcion" placeholder="Describa brevemente el motivo de su consulta..." required></textarea>
                </div>

                <button type="submit" class="submit-button">
                    <i class="fas fa-paper-plane"></i> Solicitar Cita
                </button>
            </form>
        </div>
    </div>

    <script>
        // Establecer fecha mínima (mañana)
        document.getElementById('fecha').min = new Date(Date.now() + 86400000).toISOString().split('T')[0];
        
        // Validar que no sea fin de semana
        document.getElementById('fecha').addEventListener('change', function() {
            const selectedDate = new Date(this.value);
            const dayOfWeek = selectedDate.getDay();
            
            if (dayOfWeek === 0 || dayOfWeek === 6) {
                alert('No se pueden agendar citas los fines de semana. Por favor, seleccione un día entre lunes y viernes.');
                this.value = '';
            }
        });
    </script>
</body>
</html>
<?php $conexion->close(); ?>