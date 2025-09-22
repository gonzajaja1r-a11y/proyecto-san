<?php
// includes/auth.php

// este lo necesitamos si o si
require_once __DIR__ . '/../config/database.php';

class Auth {
    private $db;

    public function __construct() {
        // apenas arranca, se conecta a la base de datos
        $this->db = new Database();
    }

    // --- metodos del votante (modificados para email) ---

    public function loginVotante($email, $password) {
        try {
            // buscamos al chabon por el email
            $stmt = $this->db->prepare("SELECT * FROM usuarios WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            // si existe y la pass coincide con el hash, joya
            if ($user && password_verify($password, $user['password'])) {
                // creamos la sesion con sus datos
                $_SESSION['usuario_id'] = $user['id'];
                $_SESSION['usuario_nombre'] = $user['nombre'];
                $_SESSION['ha_votado'] = (bool)$user['ha_votado'];
                $_SESSION['is_admin'] = false;
                return true;
            }
            return false;
        } catch (Exception $e) {
            error_log("Error en loginVotante: " . $e->getMessage());
            return false;
        }
    }

    public function registerVotante($nombre, $apellido, $email, $password) {
        if (!$this->validateEmail($email)) {
            return false; // el mail esta mal escrito
        }
        
        // encriptamos la pass para no guardarla en texto plano
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        try {
            // mandamos el usuario nuevo a la base de datos
            $stmt = $this->db->prepare("INSERT INTO usuarios (nombre, apellido, email, password, fecha_registro) VALUES (?, ?, ?, ?, NOW())");
            return $stmt->execute([$nombre, $apellido, $email, $hashed_password]);
        } catch (Exception $e) {
            // si el codigo de error es 23000, es porque el mail ya existe
            if ($e->getCode() == '23000') {
                error_log("Intento de registro con email duplicado: $email");
            } else {
                error_log("Error en registerVotante: " . $e->getMessage());
            }
            return false;
        }
    }

    // --- metodos de admin (estos no cambian) ---

    public function loginAdmin($username, $password) {
        try {
            $stmt = $this->db->prepare("SELECT id, usuario, nombre, password FROM administradores WHERE usuario = ?");
            $stmt->execute([$username]);
            $admin = $stmt->fetch();

            if ($admin && password_verify($password, $admin['password'])) {
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_username'] = $admin['usuario'];
                $_SESSION['admin_nombre'] = $admin['nombre'];
                $_SESSION['is_admin'] = true;
                return true;
            }
            return false;
        } catch (Exception $e) {
            error_log("Error en loginAdmin: " . $e->getMessage());
            return false;
        }
    }

    public function isAdmin() {
        return isset($_SESSION['admin_id']) && $_SESSION['is_admin'] === true;
    }

    // --- metodos utiles ---

    public function isLoggedIn() {
        return isset($_SESSION['usuario_id']) && !empty($_SESSION['usuario_id']);
    }
    
    public function logout() {
        session_destroy();
        header('Location: index.php'); // lo mandamos al inicio
        exit();
    }
    
    public function validateEmail($email) {
        // la forma mas simple y correcta de validar un mail en php
        return filter_var($email, FILTER_VALIDATE_EMAIL);
    }
    
    public function sanitizeInput($input) {
        // una limpiecita basica para los datos que vienen de un form
        return htmlspecialchars(strip_tags(trim($input)));
    }
}