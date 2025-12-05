<?php
class Auth {
    private $conexion;
    private $user = null;
    
    public function __construct($conexion) {
        $this->conexion = $conexion;
        $this->startSecureSession();
    }
    
    private function startSecureSession() {
        // Corrección de Warning: Solo establece parámetros si la sesión no está activa
        if (session_status() === PHP_SESSION_NONE) {
            
            session_set_cookie_params([
                'lifetime' => 86400,
                'path' => '/',
                'domain' => '',
                'secure' => isset($_SERVER['HTTPS']),
                'httponly' => true,
                'samesite' => 'Strict'
            ]);
            
            session_start();
            
            if (!isset($_SESSION['CREATED'])) {
                $_SESSION['CREATED'] = time();
            }
        }
        
        // Regenerar ID de sesión periódicamente
        if (isset($_SESSION['CREATED']) && (time() - $_SESSION['CREATED'] > 1800)) {
            session_regenerate_id(true); 
            $_SESSION['CREATED'] = time();
        }
    }
    
    public function login($username, $password) {
        // CORRECCIÓN 1: Usuario especial Dr. Gerardo (Admin) - Contraseña alineada
        if ($username === 'dr.gerardo' && $password === 'Dr.Gerardo2024!') {
            $_SESSION['user_id'] = 0;
            $_SESSION['usuario'] = 'Dr. Gerardo';
            $_SESSION['rol'] = 'admin'; // Rol 'admin' para superusuario
            $_SESSION['is_superadmin'] = true;
            $_SESSION['profile_id'] = 1; 
            $_SESSION['login_time'] = time();
            return true;
        }
        
        // Login normal (Busca el hash en la DB y obtiene el profile_id)
        $stmt = $this->conexion->prepare("SELECT u.id, u.nombre, u.password, u.rol, 
                                                CASE u.rol 
                                                    WHEN 'paciente' THEN p.id 
                                                    WHEN 'doctor' THEN d.id 
                                                    ELSE NULL 
                                                END as profile_id
                                         FROM usuarios u
                                         LEFT JOIN pacientes p ON u.id = p.usuario_id AND u.rol = 'paciente' 
                                         LEFT JOIN doctores d ON u.id = d.usuario_id AND u.rol = 'doctor' 
                                         WHERE u.nombre = ? AND u.activo = 1");
        
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $resultado = $stmt->get_result();
        
        if ($resultado->num_rows === 1) {
            $usuario = $resultado->fetch_assoc();
            
            if (password_verify($password, $usuario['password'])) {
                // ✅ LOGIN EXITOSO
                $_SESSION['user_id'] = $usuario['id'];
                $_SESSION['usuario'] = $usuario['nombre'];
                $_SESSION['rol'] = $usuario['rol'];
                $_SESSION['profile_id'] = $usuario['profile_id']; 
                $_SESSION['login_time'] = time();
                
                // Actualizar último login
                $update = $this->conexion->prepare("UPDATE usuarios SET last_login = NOW() WHERE id = ?");
                $update->bind_param("i", $usuario['id']);
                $update->execute();
                
                return true;
            }
        }
        
        return false;
    }
    
    public function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }
    
    public function isAdmin() {
        return isset($_SESSION['rol']) && ($_SESSION['rol'] === 'admin' || isset($_SESSION['is_superadmin']));
    }
    
    public function isDoctor() {
        return isset($_SESSION['rol']) && $_SESSION['rol'] === 'doctor';
    }
    
    public function isPatient() {
        return isset($_SESSION['rol']) && $_SESSION['rol'] === 'paciente';
    }
    
    public function getUser() {
        if (!$this->user && $this->isLoggedIn()) {
            if (isset($_SESSION['is_superadmin'])) {
                $this->user = [
                    'id' => 0,
                    'nombre' => 'Dr. Gerardo',
                    'rol' => 'admin',
                    'is_superadmin' => true
                ];
            } else {
                $stmt = $this->conexion->prepare("SELECT * FROM usuarios WHERE id = ?");
                $stmt->bind_param("i", $_SESSION['user_id']);
                $stmt->execute();
                $this->user = $stmt->get_result()->fetch_assoc();
            }
        }
        return $this->user;
    }
    
    public function logout() {
        $_SESSION = [];
        
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params['path'], $params['domain'],
                $params['secure'], $params['httponly']
            );
        }
        
        session_destroy();
    }
    
    public function checkSessionTimeout($timeout = 1800) {
        if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time'] > $timeout)) {
            $this->logout();
            header("Location: login.php?timeout=1");
            exit;
        }
        
        // Actualizar tiempo de actividad
        $_SESSION['login_time'] = time();
    }
}
?>