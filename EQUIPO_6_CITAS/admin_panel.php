<?php
require_once 'Auth.php';
require_once 'Conexion.php';

$auth = new Auth($conexion);

if (!$auth->isLoggedIn() || !$auth->isAdmin()) {
    header("Location: login.php");
    exit;
}

$auth->checkSessionTimeout();

// Obtener estadísticas
$stats = [];
$query = $conexion->query("
    SELECT 
        (SELECT COUNT(*) FROM usuarios) as total_usuarios,
        (SELECT COUNT(*) FROM pacientes) as total_pacientes,
        (SELECT COUNT(*) FROM doctores) as total_doctores,
        (SELECT COUNT(*) FROM citas WHERE fecha >= CURDATE()) as citas_hoy,
        (SELECT COUNT(*) FROM citas WHERE Estatus = 'Pendiente') as citas_pendientes,
        (SELECT COUNT(*) FROM citas WHERE Estatus = 'Activa') as citas_activas
");
$stats = $query->fetch_assoc();

// Obtener últimas citas
$citas_query = $conexion->query("
    SELECT c.*, p.nombre as paciente_nombre, d.nombre as doctor_nombre
    FROM citas c
    LEFT JOIN pacientes p ON c.id_paciente = p.id
    LEFT JOIN doctores d ON c.id_doctor = d.id
    ORDER BY c.created_at DESC
    LIMIT 10
");
$ultimas_citas = $citas_query->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Panel de Administración - Consultorio Dolores</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f7fa;
        }
        .sidebar {
            width: 250px;
            background: #2c3e50;
            color: white;
            height: 100vh;
            position: fixed;
            padding: 20px;
        }
        .sidebar h2 {
            margin-bottom: 30px;
            color: #ecf0f1;
            border-bottom: 2px solid #3498db;
            padding-bottom: 10px;
        }
        .nav-menu { list-style: none; }
        .nav-item {
            margin: 10px 0;
        }
        .nav-link {
            color: #bdc3c7;
            text-decoration: none;
            padding: 12px 15px;
            display: block;
            border-radius: 5px;
            transition: all 0.3s;
        }
        .nav-link:hover, .nav-link.active {
            background: #34495e;
            color: #3498db;
        }
        .nav-link i { margin-right: 10px; width: 20px; }
        .main-content {
            margin-left: 250px;
            padding: 20px;
        }
        .header {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
            gap: 20px;
        }
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }
        .stat-users .stat-icon { background: #e3f2fd; color: #1976d2; }
        .stat-citas .stat-icon { background: #e8f5e9; color: #388e3c; }
        .stat-pendientes .stat-icon { background: #fff3e0; color: #f57c00; }
        .stat-doctores .stat-icon { background: #f3e5f5; color: #7b1fa2; }
        .stat-info h3 { font-size: 2em; margin-bottom: 5px; }
        .stat-info p { color: #666; }
        .table-container {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        th {
            background: #f8f9fa;
            color: #333;
            font-weight: 600;
        }
        tr:hover { background: #f8f9fa; }
        .badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .badge-pendiente { background: #fff3cd; color: #856404; }
        .badge-activa { background: #d1ecf1; color: #0c5460; }
        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #3498db;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <h2><i class="fas fa-hospital"></i> Admin Panel</h2>
        <ul class="nav-menu">
            <li class="nav-item">
                <a href="admin_panel.php" class="nav-link active">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a href="admin_usuarios.php" class="nav-link">
                    <i class="fas fa-users"></i> Usuarios
                </a>
            </li>
            <li class="nav-item">
                <a href="admin_citas.php" class="nav-link">
                    <i class="fas fa-calendar-alt"></i> Citas
                </a>
            </li>
            <li class="nav-item">
                <a href="admin_doctores.php" class="nav-link">
                    <i class="fas fa-user-md"></i> Doctores
                </a>
            </li>
            <li class="nav-item">
                <a href="admin_reportes.php" class="nav-link">
                    <i class="fas fa-chart-bar"></i> Reportes
                </a>
            </li>
            <li class="nav-item">
                <a href="logout.php" class="nav-link" style="color: #e74c3c;">
                    <i class="fas fa-sign-out-alt"></i> Cerrar Sesión
                </a>
            </li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Header -->
        <div class="header">
            <h1>Bienvenido, <?php echo $_SESSION['usuario']; ?></h1>
            <div class="user-info">
                <div class="user-avatar">
                    <?php echo substr($_SESSION['usuario'], 0, 1); ?>
                </div>
                <div>
                    <strong><?php echo $_SESSION['usuario']; ?></strong>
                    <div style="font-size: 12px; color: #666;">Administrador</div>
                </div>
            </div>
        </div>

        <!-- Estadísticas -->
        <div class="stats-grid">
            <div class="stat-card stat-users">
                <div class="stat-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['total_usuarios']; ?></h3>
                    <p>Usuarios Totales</p>
                </div>
            </div>
            <div class="stat-card stat-citas">
                <div class="stat-icon">
                    <i class="fas fa-calendar-check"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['citas_hoy']; ?></h3>
                    <p>Citas Hoy</p>
                </div>
            </div>
            <div class="stat-card stat-pendientes">
                <div class="stat-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['citas_pendientes']; ?></h3>
                    <p>Citas Pendientes</p>
                </div>
            </div>
            <div class="stat-card stat-doctores">
                <div class="stat-icon">
                    <i class="fas fa-user-md"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['total_doctores']; ?></h3>
                    <p>Doctores</p>
                </div>
            </div>
        </div>

        <!-- Últimas Citas -->
        <div class="table-container">
            <h2><i class="fas fa-history"></i> Últimas Citas</h2>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Paciente</th>
                        <th>Doctor</th>
                        <th>Fecha</th>
                        <th>Hora</th>
                        <th>Estatus</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($ultimas_citas as $cita): ?>
                    <tr>
                        <td>#<?php echo $cita['id']; ?></td>
                        <td><?php echo htmlspecialchars($cita['paciente_nombre'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($cita['doctor_nombre'] ?? 'Por asignar'); ?></td>
                        <td><?php echo date('d/m/Y', strtotime($cita['fecha'])); ?></td>
                        <td><?php echo date('H:i', strtotime($cita['hora'])); ?></td>
                        <td>
                            <span class="badge badge-<?php echo strtolower($cita['Estatus']); ?>">
                                <?php echo $cita['Estatus']; ?>
                            </span>
                        </td>
                        <td>
                            <button onclick="verDetalle(<?php echo $cita['id']; ?>)" 
                                    style="background: #3498db; color: white; border: none; padding: 5px 10px; border-radius: 4px; cursor: pointer;">
                                <i class="fas fa-eye"></i>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        function verDetalle(id) {
            window.open('admin_cita_detalle.php?id=' + id, '_blank');
        }
    </script>
</body>
</html>
<?php $conexion->close(); ?>