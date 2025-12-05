<?php
// Archivo para crear el usuario Dr. Gerardo con contraseña segura
// Ejecutar una sola vez en el navegador y luego eliminar

require_once 'Conexion.php';

echo "<h2>Creando usuario Dr. Gerardo...</h2>";

// Contraseña segura: Dr.Gerardo2024!
$password = 'Dr.Gerardo2024!';
$password_hash = password_hash($password, PASSWORD_DEFAULT);

// Verificar si ya existe
$check = $conexion->prepare("SELECT id FROM doctores WHERE nombre = 'dr.gerardo'");
$check->execute();
$result = $check->get_result();

if ($result->num_rows > 0) {
    echo "<p style='color: orange;'>⚠️ El usuario dr.gerardo ya existe. Actualizando contraseña...</p>";
    
    // Actualizar contraseña
    $update = $conexion->prepare("UPDATE doctores SET password = ? WHERE nombre = 'dr.gerardo'");
    $update->bind_param("s", $password_hash);
    
    if ($update->execute()) {
        echo "<p style='color: green;'>✅ Contraseña actualizada exitosamente.</p>";
    } else {
        echo "<p style='color: red;'>❌ Error al actualizar: " . $conexion->error . "</p>";
    }
    $update->close();
    
} else {
    echo "<p>Creando nuevo usuario dr.gerardo...</p>";
    
    // Insertar nuevo doctor
    $insert = $conexion->prepare("
        INSERT INTO doctores (nombre, password, rol, especialidad, consultorio) 
        VALUES (?, ?, 'doctor', 'Medicina General', 'Consultorio Principal')
    ");
    $insert->bind_param("ss", 'dr.gerardo', $password_hash);
    
    if ($insert->execute()) {
        echo "<p style='color: green;'>✅ Usuario creado exitosamente.</p>";
    } else {
        echo "<p style='color: red;'>❌ Error al crear: " . $conexion->error . "</p>";
    }
    $insert->close();
}

// Mostrar información
echo "<hr>";
echo "<h3>Información de acceso:</h3>";
echo "<p><strong>Usuario:</strong> dr.gerardo</p>";
echo "<p><strong>Contraseña:</strong> $password</p>";
echo "<p><strong>Hash:</strong> $password_hash</p>";
echo "<p><strong>Criterios cumplidos:</strong></p>";
echo "<ul>";
echo "<li>✅ 14 caracteres (más de 8)</li>";
echo "<li>✅ Letras minúsculas: r, e, a, d, o</li>";
echo "<li>✅ Letras mayúsculas: D, G</li>";
echo "<li>✅ Números: 2, 0, 2, 4</li>";
echo "<li>✅ Caracteres especiales: ., !</li>";
echo "</ul>";

echo "<hr>";
echo "<p style='color: red; font-weight: bold;'>⚠️ IMPORTANTE: Elimina este archivo después de ejecutarlo.</p>";

$check->close();
$conexion->close();
?>