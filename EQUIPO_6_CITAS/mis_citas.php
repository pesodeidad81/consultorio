<?php
session_start();
require_once 'Conexion.php';
require_once 'Auth.php';

$auth = new Auth($conexion);

// 1. Verificación de Autenticación y Rol
if (!$auth->isLoggedIn() || !$auth->isPatient()) {
    // Redirigir si no está logueado o no es paciente
    header("Location: login.php?acceso=denegado");
    exit;
}

$auth->checkSessionTimeout();

// Obtener ID del paciente para filtrar sus citas
$paciente_id = $_SESSION['profile_id'];

// 2. Manejo de Mensajes del Sistema (Éxito/Error)
$mensaje = '';
$error = '';

if (isset($_GET['mensaje'])) {
    list($tipo, $msg) = explode('|', urldecode($_GET['mensaje']), 2);
    if ($tipo === 'success') {
        $mensaje = htmlspecialchars($msg);
    } else {
        $error = htmlspecialchars($msg);
    }
} elseif (isset($_GET['error']) && $_GET['error'] === 'cita_no_encontrada') {
    $error = "La cita solicitada no existe o no es editable en este momento.";
}

// 3. Lógica para Cancelar Cita (Acción del Paciente)
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['cancelar_id'])) {
    $id_cita = intval($_POST['cancelar_id']);
    
    // Verificar que la cita pertenezca al paciente y sea 'Pendiente' o 'Activa'
    $stmt = $conexion->prepare("
        SELECT id, Estatus 
        FROM citas 
        WHERE id = ? AND id_paciente = ? 
        AND Estatus IN ('Pendiente', 'Activa', 'Solicitud de Cambio')
    ");
    $stmt->bind_param("ii", $id_cita, $paciente_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        // Actualizar el estatus a 'Cancelada'
        $update = $conexion->prepare("UPDATE citas SET Estatus = 'Cancelada', updated_at = NOW() WHERE id = ?");
        $update->bind_param("i", $id_cita);
        
        if ($update->execute()) {
            $mensaje = "success|Cita cancelada exitosamente.";
            header("Location: mis_citas.php?mensaje=" . urlencode($mensaje));
            exit;
        } else {
            $error = "Error al cancelar la cita: " . $update->error;
        }
    } else {
        $error = "No se puede cancelar esta cita o no existe.";
    }
}


// 4. Obtener Citas del Paciente
// FIX: Se corrigió la sintaxis SQL: se eliminó el 'JOIN' duplicado
$sql = "SELECT c.*, d.nombre_completo as doctor_nombre 
        FROM citas c 
        LEFT JOIN doctores d ON c.id_doctor = d.id
        WHERE c.id_paciente = ?
        ORDER BY c.fecha DESC, c.hora DESC";

$stmt = $conexion->prepare($sql);
$stmt->bind_param("i", $paciente_id);
$stmt->execute();
$resultado = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Citas - Consultorio Dolores</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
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
        .table-container {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            overflow-x: auto;
        }
        .citas-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        .citas-table th, .citas-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #e0e0e0;
        }
        .citas-table th {
            background: #34495e;
            color: white;
            font-weight: 600;
        }
        .citas-table tr:hover { background: #f8f9fa; }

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
        .badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            color: white;
            display: inline-block;
        }
        .estatus-pendiente { background: #f39c12; }
        .estatus-activa { background: #3498db; }
        .estatus-completada { background: #27ae60; }
        .estatus-cancelada { background: #e74c3c; }
        .estatus-rechazada { background: #c0392b; }
        .estatus-solicitud-de-cambio { background: #9b59b6; }
        
        .action-buttons {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        .btn-edit, .btn-cancel {
            padding: 8px 15px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }
        .btn-edit { background: #2980b9; color: white; }
        .btn-cancel { background: #e74c3c; color: white; }
        .btn-edit:hover { background: #3498db; transform: translateY(-1px); }
        .btn-cancel:hover { background: #c0392b; transform: translateY(-1px); }

        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            align-items: center;
            justify-content: center;
        }
        .modal-content {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            max-width: 400px;
            width: 90%;
        }
        .modal-buttons {
            display: flex;
            gap: 15px;
            margin-top: 20px;
            justify-content: flex-end;
        }
        .btn-aceptar, .btn-secondary {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
        }
        .btn-aceptar { background: #e74c3c; color: white; }
        .btn-secondary { background: #95a5a6; color: white; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-hospital"></i> Consultorio Dolores</h1>
            <p>Mis Citas Programadas - <?php echo htmlspecialchars($_SESSION['usuario']); ?></p>
            <div class="nav-menu">
                <a href="index.php" class="nav-button"><i class="fas fa-calendar-plus"></i> Agendar Nueva Cita</a>
                <a href="mis_citas.php" class="nav-button" style="background:rgba(255,255,255,0.3);"><i class="fas fa-list"></i> Mis Citas</a>
                <a href="logout.php" class="nav-button" style="background:rgba(231, 76, 60, 0.8);">
                    <i class="fas fa-sign-out-alt"></i> Cerrar Sesión
                </a>
            </div>
        </div>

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

        <div class="table-container">
            <h2><i class="fas fa-list-alt"></i> Historial y Próximas Citas</h2>
            <?php if ($resultado->num_rows > 0): ?>
                <table class="citas-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Doctor</th>
                            <th>Fecha</th>
                            <th>Hora</th>
                            <th>Descripción</th>
                            <th>Estatus</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($cita = $resultado->fetch_assoc()): 
                            $estatus_clase = strtolower(str_replace(' ', '-', $cita['Estatus']));
                            $can_edit = in_array($cita['Estatus'], ['Pendiente', 'Activa']) && 
                                        (strtotime($cita['fecha'] . ' ' . $cita['hora']) - time() > 7200); // > 2 horas
                            $can_cancel = in_array($cita['Estatus'], ['Pendiente', 'Activa', 'Solicitud de Cambio']);
                        ?>
                        <tr>
                            <td>#<?php echo $cita['id']; ?></td>
                            <td><?php echo htmlspecialchars($cita['doctor_nombre'] ?? 'Por asignar'); ?></td>
                            <td><?php echo date('d/m/Y', strtotime($cita['fecha'])); ?></td>
                            <td><?php echo date('H:i', strtotime($cita['hora'])); ?></td>
                            <td><?php echo htmlspecialchars(substr($cita['descripcion'], 0, 50)) . '...'; ?></td>
                            <td>
                                <span class="badge estatus-<?php echo $estatus_clase; ?>">
                                    <?php echo $cita['Estatus']; ?>
                                </span>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <?php if ($can_edit): ?>
                                        <a href="editar_consulta.php?id=<?php echo $cita['id']; ?>" class="btn-edit">
                                            <i class="fas fa-edit"></i> Editar
                                        </a>
                                    <?php else: ?>
                                        <button class="btn-edit" disabled style="opacity: 0.6; cursor: not-allowed;" title="Edición no disponible">
                                            <i class="fas fa-ban"></i> Editar
                                        </button>
                                    <?php endif; ?>

                                    <?php if ($can_cancel): ?>
                                        <button class="btn-cancel" onclick="confirmarCancelacion(<?php echo $cita['id']; ?>)">
                                            <i class="fas fa-times"></i> Cancelar
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div style="text-align: center; padding: 40px; color: #7f8c8d;">
                    <i class="fas fa-calendar-times" style="font-size: 3em; margin-bottom: 20px;"></i>
                    <h3>No tienes citas programadas</h3>
                    <p>Puedes agendar una nueva cita haciendo clic en el botón 'Agendar Nueva Cita'.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div id="cancelModal" class="modal">
        <div class="modal-content">
            <h3><i class="fas fa-exclamation-triangle"></i> Confirmar Cancelación</h3>
            <p>¿Estás seguro que deseas **cancelar** esta cita? Esta acción es irreversible.</p>
            <div class="modal-buttons">
                <form id="cancelForm" method="POST" action="mis_citas.php">
                    <input type="hidden" name="cancelar_id" id="cancelar_id">
                    <button type="submit" class="btn-aceptar"><i class="fas fa-check"></i> Sí, Cancelar</button>
                </form>
                <button type="button" class="btn-secondary" onclick="cerrarModalCancelacion()">
                    <i class="fas fa-times"></i> No, Regresar
                </button>
            </div>
        </div>
    </div>

    <script>
        function confirmarCancelacion(id) {
            document.getElementById('cancelar_id').value = id;
            document.getElementById('cancelModal').style.display = 'flex';
        }

        function cerrarModalCancelacion() {
            document.getElementById('cancelModal').style.display = 'none';
        }
        
        window.onclick = function(event) {
            const modalCancel = document.getElementById('cancelModal');
            if (event.target === modalCancel) {
                modalCancel.style.display = 'none';
            }
        }
    </script>
</body>
</html>
<?php 
// Es importante cerrar la conexión al final del script
$conexion->close(); 
?>