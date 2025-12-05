<?php
session_start();
// CORRECCIÓN 2: Permitir acceso si el rol es 'doctor' O 'admin'
if (!isset($_SESSION['usuario']) || ($_SESSION['rol'] !== 'doctor' && $_SESSION['rol'] !== 'admin')) {
    header("Location: login.php");
    exit;
}

include 'Conexion.php';

// Función para mensajes
function setMensaje($msg, $tipo = 'success') {
    $_SESSION['mensaje'] = $msg;
    $_SESSION['mensaje_tipo'] = $tipo;
}

// Aprobar solicitud de cambio
if (isset($_POST['aprobar_cambio'])) {
    $id = intval($_POST['id_cita']);
    $update = $conexion->prepare("UPDATE citas SET Estatus = 'Activa' WHERE id = ?");
    $update->bind_param("i", $id);
    if ($update->execute()) {
        setMensaje($update->affected_rows > 0 ? "Solicitud aprobada correctamente." : "No se aplicaron cambios.");
    } else {
        setMensaje("Error al aprobar: " . $update->error, 'error');
    }
    $update->close();
    header("Location: citas.php");
    exit;
}

// Rechazar solicitud de cambio
if (isset($_POST['rechazar_cambio'])) {
    $id = intval($_POST['id_cita']);
    $update = $conexion->prepare("UPDATE citas SET Estatus = 'Rechazada' WHERE id = ?");
    $update->bind_param("i", $id);
    if ($update->execute()) {
        setMensaje($update->affected_rows > 0 ? "Solicitud rechazada correctamente." : "No se aplicaron cambios.");
    } else {
        setMensaje("Error al rechazar: " . $update->error, 'error');
    }
    $update->close();
    header("Location: citas.php");
    exit;
}

// Cambiar estatus
if (isset($_POST['id_cita']) && isset($_POST['nuevo_estatus'])) {
    $id = intval($_POST['id_cita']);
    $nuevoEstatus = $_POST['nuevo_estatus'];
    $update = $conexion->prepare("UPDATE citas SET Estatus = ? WHERE id = ?");
    $update->bind_param("si", $nuevoEstatus, $id);
    if ($update->execute()) {
        setMensaje($update->affected_rows > 0 ? "Estatus actualizado a '$nuevoEstatus'." : "No se aplicaron cambios.");
    } else {
        setMensaje("Error al cambiar estatus: " . $update->error, 'error');
    }
    $update->close();
    header("Location: citas.php");
    exit;
}

// Eliminar cita
if (isset($_POST['eliminar_id'])) {
    $idEliminar = intval($_POST['eliminar_id']);
    $delete = $conexion->prepare("DELETE FROM citas WHERE id = ?");
    $delete->bind_param("i", $idEliminar);
    if ($delete->execute()) {
        setMensaje($delete->affected_rows > 0 ? "Cita eliminada permanentemente." : "No se pudo eliminar la cita.");
    } else {
        setMensaje("Error al eliminar: " . $delete->error, 'error');
    }
    $delete->close();
    header("Location: citas.php");
    exit;
}

// Editar cita
if (isset($_POST['editar_id'])) {
    $id = intval($_POST['editar_id']);
    $fecha = $_POST['fecha'];
    $hora = $_POST['hora'];
    $descripcion = $_POST['descripcion'];

    $update = $conexion->prepare("UPDATE citas SET fecha=?, hora=?, descripcion=? WHERE id=?");
    $update->bind_param("sssi", $fecha, $hora, $descripcion, $id);
    
    if ($update->execute()) {
        setMensaje($update->affected_rows > 0 ? "Cita editada correctamente." : "No se aplicaron cambios.");
    } else {
        setMensaje("Error al editar la cita: " . $update->error, 'error');
    }
    $update->close();
    header("Location: citas.php");
    exit;
}

// Obtener citas
// Nota: La tabla pacientes en este query usa p.nombre porque así fue definida originalmente en la DB
// y no necesita la corrección de usuario_id vs id_usuario, pues usa c.id_paciente = p.id
$sql = "SELECT c.*, p.nombre_completo as nombre_paciente 
        FROM citas c 
        LEFT JOIN pacientes p ON c.id_paciente = p.id 
        ORDER BY 
            CASE 
                WHEN c.Estatus = 'Solicitud de Cambio' THEN 1
                WHEN c.Estatus = 'Pendiente' THEN 2
                ELSE 3
            END,
        c.fecha DESC, c.hora DESC";
$resultado = $conexion->query($sql);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Gestión de Citas - Consultorio Dolores</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f8f9fa;
            color: #333;
        }
        .container { max-width: 1400px; margin: 0 auto; padding: 20px; }
        .header { 
            background: linear-gradient(135deg, #e74c3c, #c0392b);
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
        .table-container h2 {
            color: #2c3e50;
            margin-bottom: 25px;
            font-size: 1.8em;
        }
        .citas-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        .citas-table th,
        .citas-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #e0e0e0;
        }
        .citas-table th {
            background: #34495e;
            color: white;
            font-weight: 600;
        }
        .citas-table tr:hover {
            background: #f8f9fa;
        }
        .action-buttons {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        .edit-button, .delete-button, .submit-button {
            padding: 8px 15px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }
        .edit-button {
            background: #3498db;
            color: white;
        }
        .delete-button {
            background: #e74c3c;
            color: white;
        }
        .submit-button {
            background: #27ae60;
            color: white;
        }
        .edit-button:hover { background: #2980b9; transform: translateY(-1px); }
        .delete-button:hover { background: #c0392b; transform: translateY(-1px); }
        .submit-button:hover { background: #219653; transform: translateY(-1px); }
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
            max-width: 500px;
            width: 90%;
        }
        .modal-buttons {
            display: flex;
            gap: 15px;
            margin-top: 20px;
            justify-content: flex-end;
        }
        .btn-aceptar, .btn-cancelar {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
        }
        .btn-aceptar { background: #27ae60; color: white; }
        .btn-cancelar { background: #95a5a6; color: white; }
        .estatus-pendiente { background: #f39c12; }
        .estatus-activa { background: #3498db; }
        .estatus-completada { background: #27ae60; }
        .estatus-rechazada { background: #e74c3c; }
        .estatus-solicitud-de-cambio { background: #9b59b6; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-hospital"></i> Consultorio Dolores</h1>
            <p>Panel del Doctor - Dr. <?php echo htmlspecialchars($_SESSION['usuario']); ?></p>
            <div class="nav-menu">
                <a href="citas.php" class="nav-button"><i class="fas fa-list"></i> Ver Citas</a>
                <a href="logout.php" class="nav-button" style="background:rgba(255,255,255,0.3);">
                    <i class="fas fa-sign-out-alt"></i> Cerrar Sesión
                </a>
            </div>
        </div>

        <?php 
        if (isset($_SESSION['mensaje'])) {
            $mensaje = $_SESSION['mensaje'];
            $mensaje_tipo = $_SESSION['mensaje_tipo'] ?? 'success';
            echo "<div class='{$mensaje_tipo}-message'><i class='fas fa-info-circle'></i> $mensaje</div>";
            unset($_SESSION['mensaje']);
            unset($_SESSION['mensaje_tipo']);
        }
        ?>

        <div class="table-container">
            <h2><i class="fas fa-calendar-alt"></i> Gestión de Citas</h2>
            <?php if ($resultado->num_rows > 0): ?>
                <table class="citas-table">
                    <thead>
                        <tr>
                            <th>Paciente</th>
                            <th>Fecha</th>
                            <th>Hora</th>
                            <th>Descripción</th>
                            <th>Estatus</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($cita = $resultado->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($cita['nombre_paciente'] ?? 'Paciente no encontrado') ?></td>
                            <td><?= date('d/m/Y', strtotime($cita['fecha'])) ?></td>
                            <td><?= date('H:i', strtotime($cita['hora'])) ?></td>
                            <td><?= htmlspecialchars($cita['descripcion']) ?></td>
                            <td>
                                <?php if ($cita['Estatus'] === 'Solicitud de Cambio'): ?>
                                    <div style="display: flex; flex-direction: column; gap: 5px;">
                                        <form method="POST" action="citas.php" style="margin:0;">
                                            <input type="hidden" name="id_cita" value="<?= $cita['id'] ?>">
                                            <input type="hidden" name="aprobar_cambio" value="1">
                                            <button type="submit" class="submit-button" style="width:100%; padding:6px; font-size:12px;">
                                                <i class="fas fa-check"></i> Aprobar
                                            </button>
                                        </form>
                                        <form method="POST" action="citas.php" style="margin:0;">
                                            <input type="hidden" name="id_cita" value="<?= $cita['id'] ?>">
                                            <input type="hidden" name="rechazar_cambio" value="1">
                                            <button type="submit" class="delete-button" style="width:100%; padding:6px; font-size:12px;">
                                                <i class="fas fa-times"></i> Rechazar
                                            </button>
                                        </form>
                                    </div>
                                <?php else: ?>
                                    <form method="POST" action="citas.php" style="display:inline-block;">
                                        <input type="hidden" name="id_cita" value="<?= $cita['id'] ?>">
                                        <?php 
                                        $next_status = 'Activa';
                                        $current_status = strtolower(trim($cita['Estatus']));
                                        if ($current_status === 'activa') $next_status = 'Completada';
                                        if ($current_status === 'completada') $next_status = 'Completada';
                                        if ($current_status === 'pendiente') $next_status = 'Activa';
                                        ?>
                                        <input type="hidden" name="nuevo_estatus" value="<?= $next_status ?>">
                                        <button type="submit" class="submit-button estatus-<?= $current_status ?>" 
                                                style="width:auto;padding:6px 15px;font-size:14px;">
                                            <?= $cita['Estatus'] ?>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <?php if ($cita['Estatus'] !== 'Solicitud de Cambio'): ?>
                                        <button class="edit-button" onclick="abrirEditar(<?= $cita['id'] ?>, '<?= $cita['fecha'] ?>', '<?= $cita['hora'] ?>', `<?= htmlspecialchars($cita['descripcion'], ENT_QUOTES) ?>`)">
                                            <i class="fas fa-edit"></i> Editar
                                        </button>
                                    <?php endif; ?>
                                    <button class="delete-button" onclick="confirmarEliminar(<?= $cita['id'] ?>)">
                                        <i class="fas fa-trash"></i> Eliminar
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div style="text-align: center; padding: 40px; color: #7f8c8d;">
                    <i class="fas fa-calendar-times" style="font-size: 3em; margin-bottom: 20px;"></i>
                    <h3>No hay citas registradas</h3>
                    <p>Cuando los pacientes agenden citas, aparecerán aquí.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div id="confirmModal" class="modal">
        <div class="modal-content">
            <h3><i class="fas fa-exclamation-triangle"></i> Confirmar Eliminación</h3>
            <p>¿Estás seguro que deseas eliminar esta cita permanentemente?</p>
            <div class="modal-buttons">
                <form id="deleteForm" method="POST" action="citas.php">
                    <input type="hidden" name="eliminar_id" id="eliminar_id">
                    <button type="submit" class="btn-aceptar"><i class="fas fa-check"></i> Aceptar</button>
                </form>
                <button type="button" class="btn-cancelar" onclick="cerrarModalEliminar()">
                    <i class="fas fa-times"></i> Cancelar
                </button>
            </div>
        </div>
    </div>

    <script>
        function confirmarEliminar(id) {
            document.getElementById('eliminar_id').value = id;
            document.getElementById('confirmModal').style.display = 'flex';
        }

        function cerrarModalEliminar() {
            document.getElementById('confirmModal').style.display = 'none';
        }
        
        function abrirEditar(id, fecha, hora, descripcion) {
            const modal = document.createElement('div');
            modal.className = 'modal';
            modal.style.display = 'flex';
            modal.innerHTML = `
                <div class="modal-content">
                    <h3><i class="fas fa-edit"></i> Editar Cita</h3>
                    <form method="POST" action="citas.php">
                        <input type="hidden" name="editar_id" value="${id}">
                        <div style="margin-bottom: 15px;">
                            <label>Fecha:</label>
                            <input type="date" name="fecha" value="${fecha}" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                        </div>
                        <div style="margin-bottom: 15px;">
                            <label>Hora:</label>
                            <input type="time" name="hora" value="${hora}" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                        </div>
                        <div style="margin-bottom: 15px;">
                            <label>Descripción:</label>
                            <textarea name="descripcion" required style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; height: 100px;">${descripcion}</textarea>
                        </div>
                        <div class="modal-buttons">
                            <button type="submit" class="btn-aceptar"><i class="fas fa-save"></i> Guardar</button>
                            <button type="button" class="btn-cancelar" onclick="this.closest('.modal').remove()">
                                <i class="fas fa-times"></i> Cancelar
                            </button>
                        </div>
                    </form>
                </div>
            `;
            document.body.appendChild(modal);
        }

        // Cerrar modales al hacer clic fuera
        window.onclick = function(event) {
            const modalEliminar = document.getElementById('confirmModal');
            if (event.target === modalEliminar) {
                modalEliminar.style.display = 'none';
            }
            
            const modales = document.querySelectorAll('.modal');
            modales.forEach(modal => {
                if (event.target === modal) {
                    modal.remove();
                }
            });
        }
    </script>
</body>
</html>
<?php $conexion->close(); ?>