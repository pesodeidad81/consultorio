<?php
session_start();
require_once 'Conexion.php';
require_once 'Auth.php';

$auth = new Auth($conexion);

if (!$auth->isLoggedIn() || !$auth->isPatient()) {
    header("Location: login.php");
    exit;
}

$auth->checkSessionTimeout();

$paciente_id = $_SESSION['profile_id'];
$cita_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$mensaje = '';
$error = '';

// Verificar que la cita pertenece al paciente y es editable
$stmt = $conexion->prepare("
    SELECT c.* FROM citas c
    WHERE c.id = ? AND c.id_paciente = ? 
    AND c.Estatus IN ('Pendiente', 'Activa')
    AND c.fecha > DATE_ADD(NOW(), INTERVAL 2 HOUR) -- Solo editable 2 horas antes
");
$stmt->bind_param("ii", $cita_id, $paciente_id);
$stmt->execute();
$cita = $stmt->get_result()->fetch_assoc();

if (!$cita) {
    header("Location: mis_citas.php?error=cita_no_encontrada");
    exit;
}

// Procesar edición
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fecha = $_POST['fecha'];
    $hora = $_POST['hora'];
    $descripcion = trim($_POST['descripcion']);
    $motivo_cambio = trim($_POST['motivo_cambio']);
    
    // Validaciones
    if (empty($motivo_cambio)) {
        $error = "Debe especificar el motivo del cambio";
    } else {
        // Iniciar transacción
        $conexion->begin_transaction();
        
        try {
            // 1. Actualizar cita con estatus de "Solicitud de Cambio"
            $update = $conexion->prepare("
                UPDATE citas 
                SET fecha = ?, hora = ?, descripcion = ?, Estatus = 'Solicitud de Cambio'
                WHERE id = ?
            ");
            $update->bind_param("sssi", $fecha, $hora, $descripcion, $cita_id);
            
            if (!$update->execute()) {
                throw new Exception("Error al actualizar cita: " . $update->error);
            }
            
            // 2. Registrar en logs
            $log = $conexion->prepare("
                INSERT INTO cita_logs 
                (cita_id, usuario_id, accion, detalles, ip_address)
                VALUES (?, ?, ?, ?, ?)
            ");
            $accion = 'SOLICITUD_CAMBIO';
            $detalles = json_encode([
                'motivo' => $motivo_cambio,
                'cambios' => [
                    'fecha_anterior' => $cita['fecha'],
                    'fecha_nueva' => $fecha,
                    'hora_anterior' => $cita['hora'],
                    'hora_nueva' => $hora,
                    'descripcion_anterior' => $cita['descripcion'],
                    'descripcion_nueva' => $descripcion
                ]
            ]);
            $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
            
            $log->bind_param("iisss", $cita_id, $_SESSION['user_id'], $accion, $detalles, $ip);
            $log->execute();
            
            // 3. Confirmar transacción (Se eliminó el código de notificaciones faltante)
            $conexion->commit();
            
            $mensaje = "success|Solicitud de cambio enviada. El doctor debe aprobarla.";
            header("Location: mis_citas.php?mensaje=" . urlencode($mensaje));
            exit;
            
        } catch (Exception $e) {
            $conexion->rollback();
            $error = "Error al procesar la solicitud: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Editar Consulta - Consultorio Dolores</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f8f9fa;
            color: #333;
        }
        .container { max-width: 800px; margin: 40px auto; padding: 20px; }
        .header { 
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
        }
        .form-container {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .form-group { margin-bottom: 20px; }
        label { 
            display: block; 
            margin-bottom: 8px; 
            color: #2c3e50;
            font-weight: 600;
        }
        input, textarea, select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 16px;
        }
        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            transition: all 0.3s;
        }
        .btn-primary {
            background: #3498db;
            color: white;
        }
        .btn-secondary {
            background: #95a5a6;
            color: white;
        }
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .info-box {
            background: #e8f4fc;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #3498db;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-edit"></i> Editar Consulta</h1>
            <p>Cita #<?php echo $cita_id; ?> - <?php echo date('d/m/Y', strtotime($cita['fecha'])); ?> a las <?php echo date('H:i', strtotime($cita['hora'])); ?></p>
        </div>

        <?php if ($error): ?>
            <div style="background: #e74c3c; color: white; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <div class="info-box">
            <p><i class="fas fa-info-circle"></i> <strong>Importante:</strong> Los cambios deben ser aprobados por el doctor antes de aplicarse.</p>
            <p>La cita debe modificarse con al menos 2 horas de anticipación.</p>
        </div>

        <div class="form-container">
            <form method="POST" action="">
                <div class="form-group">
                    <label><i class="fas fa-calendar"></i> Fecha Actual:</label>
                    <input type="text" value="<?php echo date('d/m/Y', strtotime($cita['fecha'])); ?>" disabled>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-calendar"></i> Nueva Fecha:</label>
                    <input type="date" name="fecha" value="<?php echo $cita['fecha']; ?>" 
                           min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" required>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-clock"></i> Nueva Hora:</label>
                    <input type="time" name="hora" value="<?php echo $cita['hora']; ?>" 
                           min="08:00" max="18:00" required>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-stethoscope"></i> Descripción Actual:</label>
                    <textarea disabled><?php echo htmlspecialchars($cita['descripcion']); ?></textarea>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-stethoscope"></i> Nueva Descripción:</label>
                    <textarea name="descripcion" rows="4" required><?php echo htmlspecialchars($cita['descripcion']); ?></textarea>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-comment"></i> Motivo del Cambio:</label>
                    <textarea name="motivo_cambio" rows="3" placeholder="Explique por qué necesita modificar la cita..." required></textarea>
                    <small style="color: #666;">Esta información será revisada por el doctor.</small>
                </div>

                <div style="display: flex; gap: 15px; margin-top: 30px;">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-paper-plane"></i> Enviar Solicitud de Cambio
                    </button>
                    <a href="mis_citas.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Cancelar
                    </a>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Validar que la fecha no sea fin de semana
        document.querySelector('input[name="fecha"]').addEventListener('change', function() {
            const selectedDate = new Date(this.value);
            const dayOfWeek = selectedDate.getDay();
            
            if (dayOfWeek === 0 || dayOfWeek === 6) {
                alert('No se pueden agendar citas los fines de semana. Por favor, seleccione un día entre lunes y viernes.');
                this.value = '';
            }
        });
        
        // Validar que sea al menos 2 horas antes
        document.querySelector('form').addEventListener('submit', function(e) {
            const fechaInput = document.querySelector('input[name="fecha"]').value;
            const horaInput = document.querySelector('input[name="hora"]').value;
            
            const citaDateTime = new Date(fechaInput + 'T' + horaInput + ':00');
            const now = new Date();
            const diffHours = (citaDateTime - now) / (1000 * 60 * 60);
            
            if (diffHours < 2) {
                e.preventDefault();
                alert('La cita debe modificarse con al menos 2 horas de anticipación.');
                return false;
            }
            
            return true;
        });
    </script>
</body>
</html>
<?php $conexion->close(); ?>