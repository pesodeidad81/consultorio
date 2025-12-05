<?php
// Conexion.php - CONEXIÓN ÚNICA Y SEGURA

class ConexionDB {
    private static $instancia = null;
    private $conexion;
    
    // Configuración de la base de datos
    private $host = "localhost";
    private $usuario = "root";
    private $contrasena = "";
    private $base_datos = "consultorio_dolores"; // <-- NOMBRE DE DB CONFIGURADO
    
    private function __construct() {
        // Crear conexión
        $this->conexion = new mysqli(
            $this->host, 
            $this->usuario, 
            $this->contrasena, 
            $this->base_datos
        );
        
        // Verificar conexión
        if ($this->conexion->connect_error) {
            die("Error de conexión: " . $this->conexion->connect_error);
        }
        
        // Configurar charset
        $this->conexion->set_charset("utf8mb4");
        
        // Configurar timezone si es necesario
        $this->conexion->query("SET time_zone = '-06:00'");
    }
    
    public static function obtenerInstancia() {
        if (self::$instancia === null) {
            self::$instancia = new ConexionDB();
        }
        return self::$instancia;
    }
    
    public function obtenerConexion() {
        return $this->conexion;
    }
    
    public function cerrarConexion() {
        if ($this->conexion) {
            $this->conexion->close();
        }
    }
    
    // Método para consultas preparadas
    public function preparar($sql) {
        return $this->conexion->prepare($sql);
    }
    
    // Método para ejecutar consultas
    public function ejecutar($sql) {
        return $this->conexion->query($sql);
    }
    
    // Obtener último ID insertado
    public function obtenerUltimoId() {
        return $this->conexion->insert_id;
    }
}

// Crear instancia global
try {
    $db = ConexionDB::obtenerInstancia();
    $conexion = $db->obtenerConexion();
    
    // Para debug (opcional)
    if (isset($_GET['debug_db']) && $_GET['debug_db'] == '1') {
        echo "<div style='background: #4CAF50; color: white; padding: 10px; margin: 10px; border-radius: 5px;'>
                ✅ Conexión a DB establecida: " . $conexion->host_info . "
              </div>";
    }
    
} catch (Exception $e) {
    die("Error crítico en la base de datos: " . $e->getMessage());
}

// Función auxiliar para cerrar conexión al final del script
register_shutdown_function(function() {
    if (isset($db)) {
        $db->cerrarConexion();
    }
});
?>